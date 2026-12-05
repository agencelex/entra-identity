<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\TYPO3;

use Lex\Entra\Identity\Extension;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\Exception\ExistingTargetFolderException;
use TYPO3\CMS\Core\Resource\Exception\InsufficientFolderAccessPermissionsException;
use TYPO3\CMS\Core\Resource\Exception\InsufficientFolderWritePermissionsException;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\FileReference;
use TYPO3\CMS\Core\Resource\FileRepository;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\MathUtility;

class UserProfileImageSyncService extends AbstractTypo3Service
{
    public function __construct()
    {}

    /**
     * @param string|null $base64ImageData
     * @param array<string,mixed> $userRecord
     * @param string $userTableName
     * @param string $tableFieldName
     * @return void
     */
    public function sync(?string $base64ImageData, array &$userRecord, string $userTableName, string $tableFieldName): void
    {
        $userUid = max(0, (int)($userRecord['uid'] ?? 0));
        if(!$userUid) {
            // uid 0 is not valid for a user
            return;
        }

        $userPid = max(0, (int)($userRecord['pid'] ?? 0)); // pid 0 is correct since it's the root page

        $combinedIdentifier = $this->extensionConfiguration['imageStorageBackendIdentifier'] ?? '1:/user_upload/' . Extension::KEY;
        $combinedIdentifier = rtrim($combinedIdentifier, '/') . '/'; // Ensure it ends with /
        $fileName = 'avatar-' .$userTableName . '-user-' . GeneralUtility::md5int((string)$userUid) . '.jpg';

        // We separate the storage UID from the path (e.g., "1" and "/user_upload/auth/")
        [$storageUid, $folderPath] = explode(':', $combinedIdentifier, 2);
        if(!MathUtility::canBeInterpretedAsInteger($storageUid)) {
            return;
        }

        $currentBeUser = $GLOBALS['BE_USER'] ?? null;

        try {
            // Replace the current backend user (if any) with a system user, so the script has full permission to create/update/manipulate.
            // The original user is always restored in the 'finally' block below.
            $GLOBALS['BE_USER'] = $this->createSystemBackendUser();

            if ($base64ImageData) {
                $this->createOrReplaceProfilePhoto($base64ImageData, $userUid, $userPid, $userTableName, $tableFieldName, (int)$storageUid, $folderPath, $fileName);
            } else {
                $this->deleteProfilePhoto($userUid, $userTableName, $tableFieldName);
            }
        } catch (\Throwable $e) {
            $this->logger->error('Could not synchronize profile photo for ' . $userTableName . ' "' . $userUid . '"', ['code' => $e->getCode(), 'message' => $e->getMessage()]);
        } finally {
            $GLOBALS['BE_USER'] = $currentBeUser;
        }
    }

    /**
     * Creates an admin backend user with a (non-persisted) anonymous session, required by DataHandler and its hooks
     * (e.g., getModuleData()/pushModuleData() dereference the user session).
     * In CLI context, the real "_cli_" user is used so that logs and history reference an existing user.
     */
    protected function createSystemBackendUser(): BackendUserAuthentication
    {
        if (Environment::isCli()) {
            try {
                $cliBeUser = GeneralUtility::makeInstance(CommandLineUserAuthentication::class);
                $cliBeUser->initializeUserSessionManager();
                $cliBeUser->authenticate();
                $cliBeUser->workspace = 0;
                return $cliBeUser;
            } catch (\Throwable $e) {
                $this->logger->warning('Could not authenticate the "_cli_" backend user, falling back to a transient system user', ['code' => $e->getCode(), 'message' => $e->getMessage()]);
            }
        }

        $systemBeUser = GeneralUtility::makeInstance(BackendUserAuthentication::class);
        $systemBeUser->initializeUserSessionManager();
        $systemBeUser->user = [
            'uid' => 0, // System user
            'username' => '_cli_',
            'admin' => 1,
        ];
        $systemBeUser->uc = [];
        $systemBeUser->workspace = 0; // Enforce Live workspace otherwise TYPO3 won't know where to write

        return $systemBeUser;
    }

    /**
     * @throws ExistingTargetFolderException
     * @throws InsufficientFolderAccessPermissionsException
     * @throws InsufficientFolderWritePermissionsException
     */
    protected function createOrReplaceProfilePhoto(string $base64ImageData, int $userUid, int $userPid, string $userTableName, string $tableFieldName, int $storageUid, string $folderPath, string $fileName): void
    {
        $cmd = [];

        // 1. Initialize storage and folder
        $folder = $this->getFolderCreateIfAbsent($storageUid, $folderPath);

        $currentProfilePhotoFileReference = $this->getCurrentProfilePhoto($userUid, $userTableName, $tableFieldName);
        if ($currentProfilePhotoFileReference && ($currentProfilePhotoFileReference->getReferenceProperties()['deleted'] ?? 0) === 0) {
            // A profile photo already exists, compare to see if an update is necessary

            $currentFile = $currentProfilePhotoFileReference->getOriginalFile();

            if($currentFile->getSize() === strlen($base64ImageData) && $currentFile->getSha1() === sha1($base64ImageData)) {
                // Nothing to do since both files are identical
                return;
            }

            // Update necessary, preparation of the deletion of the old reference via DataHandler
            $cmd['sys_file_reference'][$currentProfilePhotoFileReference->getUid()]['delete'] = 1;
        }

        // 2. Creation of the temporary file and import into the storage
        $tempFilePath = GeneralUtility::tempnam(Extension::KEY . '_avatar_');
        file_put_contents($tempFilePath, $base64ImageData);
        $newOriginalFile = $folder->addFile($tempFilePath, $fileName,DuplicationBehavior::REPLACE);
        @unlink($tempFilePath); // Immediate cleanup

        // 3.  Create a reference in sys_file_reference
        $newProfilePhotoFileReferenceUid = 'NEW' . GeneralUtility::md5int(uniqid((string)rand(), true));
        $this->persistProfilePhoto($userUid, $userPid, $userTableName, $tableFieldName, $newProfilePhotoFileReferenceUid, $newOriginalFile, $cmd);
    }

    /**
     * No image data from Entra (e.g., 404): delete the local profile photo if one exists
     */
    protected function deleteProfilePhoto(int $userUid, string $userTableName, string $tableFieldName): void
    {
        $currentProfilePhotoFileReference = $this->getCurrentProfilePhoto($userUid, $userTableName, $tableFieldName);
        if ($currentProfilePhotoFileReference && ($currentProfilePhotoFileReference->getReferenceProperties()['deleted'] ?? 0) === 0) {
            $cmd = ['sys_file_reference' => [$currentProfilePhotoFileReference->getUid() => ['delete' => 1]]];
            $data = [$userTableName => [$userUid => [$tableFieldName => 0]]];

            /** @var DataHandler $dataHandler */
            $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
            $dataHandler->bypassAccessCheckForRecords = true;
            $dataHandler->start($data, $cmd);
            $dataHandler->process_datamap();
            $dataHandler->process_cmdmap();
            $dataHandler->clear_cacheCmd($userTableName . '_' . $userUid);

            if (!empty($dataHandler->errorLog)) {
                $this->logger->error('Could not delete profile photo for ' . $userTableName . ' "' . $userUid . '"', ['dataHandlerError' => $dataHandler->errorLog]);
            }
        }
    }

    /**
     * @throws ExistingTargetFolderException
     * @throws InsufficientFolderAccessPermissionsException
     * @throws InsufficientFolderWritePermissionsException
     */
    protected function getFolderCreateIfAbsent(int $storageUid, string $path): Folder
    {
        $resourceFactory = GeneralUtility::makeInstance(StorageRepository::class);
        $storage = $resourceFactory->findByUid($storageUid);
        //$storage->setEvaluatePermissions(false);

        if (!$storage->hasFolder($path)) {
            // createFolder recursively creates parent folders if necessary in most drivers
            $folder = $storage->createFolder($path);
        } else {
            $folder = $storage->getFolder($path);
        }

        return $folder;
    }

    protected function getCurrentProfilePhoto(int $userUid, string $userTableName, string $tableFieldName): ?FileReference
    {
        $fileRepository = GeneralUtility::makeInstance(FileRepository::class);
        $existingFileReferences = $fileRepository->findByRelation($userTableName, $tableFieldName, $userUid);

        return !empty($existingFileReferences) ? $existingFileReferences[0] : null;
    }

    protected function persistProfilePhoto(int $userUid, int $userPid, string $userTableName, string $tableFieldName, int|string $fileReferenceUid, File $fileObject, array $cmd = []): void
    {
        // Liaison with the user via DataHandler. Create a reference in sys_file_reference linked to the table field
        $data = [
            'sys_file_reference' => [
                $fileReferenceUid => [
                    'table_local' => 'sys_file',
                    'uid_local' => $fileObject->getUid(),
                    'tablenames' => $userTableName,
                    'uid_foreign' => $userUid,
                    'fieldname' => $tableFieldName,
                    'pid' => $userPid,
                ],
            ],
            $userTableName => [
                $userUid => [
                    $tableFieldName => 1, // Force to 1 to indicate that there is a reference
                ],
            ],
        ];


        /** @var DataHandler $dataHandler */
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->bypassAccessCheckForRecords = true; // Ignore table/field access checks
        $dataHandler->start($data, $cmd);
        $dataHandler->process_datamap();
        if(!empty($cmd)) {
            $dataHandler->process_cmdmap(); // Indispensable for executing the delete commands contained in $cmd
        }

        $dataHandler->clear_cacheCmd($userTableName . '_' . $userUid);

        // Error Checking
        if (!empty($dataHandler->errorLog)) {
            $this->logger->error('Could not create file reference for '. $userTableName .' "' . $userUid . '"', ['dataHandlerError' => $dataHandler->errorLog]);
        }
    }
}