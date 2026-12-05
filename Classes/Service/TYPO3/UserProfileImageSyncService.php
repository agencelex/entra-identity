<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\TYPO3;

use Lex\Entra\Identity\Error\InvalidProfileImageException;
use Lex\Entra\Identity\Extension;
use Lex\Entra\Identity\Service\TYPO3\Dto\ProfileImage\SanitizedProfileImage;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\Exception\ExistingTargetFileNameException;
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
use TYPO3\CMS\Core\Utility\StringUtility;

class UserProfileImageSyncService extends AbstractTypo3Service
{
    public const string FILE_NAME_PREFIX = 'avatar-';

    public function __construct(
        protected readonly ProfileImageSanitizer $profileImageSanitizer,
    ) {}

    /**
     * @param string|null $imageData Raw image bytes as returned by Microsoft Graph "/photo/$value"; null means "no photo" (e.g., 404)
     * @param array<string,mixed> $userRecord
     * @param string $userTableName
     * @param string $tableFieldName
     * @return void
     */
    public function sync(?string $imageData, array &$userRecord, string $userTableName, string $tableFieldName): void
    {
        $userUid = max(0, (int)($userRecord['uid'] ?? 0));
        if(!$userUid) {
            // uid 0 is not valid for a user
            return;
        }

        $userPid = max(0, (int)($userRecord['pid'] ?? 0)); // pid 0 is correct since it's the root page

        $combinedIdentifier = $this->extensionConfiguration['imageStorageBackendIdentifier'] ?? '1:/user_upload/' . Extension::KEY;
        $combinedIdentifier = rtrim($combinedIdentifier, '/') . '/'; // Ensure it ends with /

        // We separate the storage UID from the path (e.g., "1" and "/user_upload/auth/")
        [$storageUid, $folderPath] = explode(':', $combinedIdentifier, 2) + [1 => ''];
        if(!MathUtility::canBeInterpretedAsInteger($storageUid)) {
            return;
        }

        // Validate the untrusted payload before anything touches the storage.
        // An invalid payload is not "no photo": the current local photo is kept as is.
        $sanitizedImage = null;
        if ($imageData !== null) {
            try {
                $sanitizedImage = $this->profileImageSanitizer->sanitize($imageData);
            } catch (InvalidProfileImageException $e) {
                $this->logger?->warning('Rejected profile photo received from Microsoft Entra for ' . $userTableName . ' "' . $userUid . '"', ['code' => $e->getCode(), 'message' => $e->getMessage()]);
                return;
            }
        }

        $currentBeUser = $GLOBALS['BE_USER'] ?? null;

        try {
            // Replace the current backend user (if any) with a system user, so the script has full permission to create/update/manipulate.
            // The original user is always restored in the 'finally' block below.
            $GLOBALS['BE_USER'] = $this->createSystemBackendUser();

            if ($sanitizedImage !== null) {
                $this->createOrReplaceProfilePhoto($sanitizedImage, $userUid, $userPid, $userTableName, $tableFieldName, (int)$storageUid, $folderPath);
            } else {
                $this->deleteProfilePhoto($userUid, $userTableName, $tableFieldName, (int)$storageUid, $folderPath);
            }
        } catch (\Throwable $e) {
            $this->logger?->error('Could not synchronize profile photo for ' . $userTableName . ' "' . $userUid . '"', ['code' => $e->getCode(), 'message' => $e->getMessage()]);
        } finally {
            $GLOBALS['BE_USER'] = $currentBeUser;
        }
    }

    /**
     * Unguessable file name (128 bits of randomness), carrying no information about the user.
     * A new name is generated for every new photo, so a previously leaked URL stops working.
     */
    public function generateFileName(string $extension): string
    {
        return self::FILE_NAME_PREFIX . bin2hex(random_bytes(16)) . '.' . $extension;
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
                $this->logger?->warning('Could not authenticate the "_cli_" backend user, falling back to a transient system user', ['code' => $e->getCode(), 'message' => $e->getMessage()]);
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
     * @throws InsufficientFolderWritePermissionsException|ExistingTargetFileNameException
     */
    protected function createOrReplaceProfilePhoto(SanitizedProfileImage $image, int $userUid, int $userPid, string $userTableName, string $tableFieldName, int $storageUid, string $folderPath): void
    {
        $cmd = [];
        $previousFile = null;

        // 1. Initialize storage and folder
        $folder = $this->getFolderCreateIfAbsent($storageUid, $folderPath);

        $currentProfilePhotoFileReference = $this->getCurrentProfilePhoto($userUid, $userTableName, $tableFieldName);
        if ($currentProfilePhotoFileReference && ($currentProfilePhotoFileReference->getReferenceProperties()['deleted'] ?? 0) === 0) {
            // A profile photo already exists, compare to see if an update is necessary.
            // The re-encoding is deterministic, so an unchanged Entra photo produces the same bytes.
            $currentFile = $currentProfilePhotoFileReference->getOriginalFile();

            if ($currentFile->getSize() === strlen($image->data) && $currentFile->getSha1() === sha1($image->data)) {
                // Nothing to do since both files are identical
                return;
            }

            // Update necessary, preparation of the deletion of the old reference via DataHandler
            $cmd['sys_file_reference'][$currentProfilePhotoFileReference->getUid()]['delete'] = 1;
            $previousFile = $currentFile;
        }

        // 2. Creation of the temporary file (readable by the owner only) and import into the storage
        $tempFilePath = GeneralUtility::tempnam(Extension::KEY . '_avatar_');
        try {
            @chmod($tempFilePath, 0600);
            if (file_put_contents($tempFilePath, $image->data) !== strlen($image->data)) {
                throw new \RuntimeException('Could not write the temporary profile photo file', 1764921101);
            }
            $newOriginalFile = $folder->addFile($tempFilePath, $this->generateFileName($image->extension), DuplicationBehavior::CANCEL);
        } finally {
            @unlink($tempFilePath); // Immediate cleanup, even on failure
        }

        // 3. Create a reference in sys_file_reference
        $newProfilePhotoFileReferenceUid = StringUtility::getUniqueId('NEW');
        $persisted = $this->persistProfilePhoto($userUid, $userPid, $userTableName, $tableFieldName, $newProfilePhotoFileReferenceUid, $newOriginalFile, $cmd);

        if (!$persisted) {
            // Roll back: do not leave an orphan (publicly reachable) file behind
            $this->deleteFileIfOwned($newOriginalFile, $storageUid, $folder->getIdentifier());
            return;
        }

        // 4. The previous photo has a different (random) name: remove the physical file, not only its reference
        if ($previousFile !== null) {
            $this->deleteFileIfOwned($previousFile, $storageUid, $folder->getIdentifier());
        }
    }

    /**
     * No image data from Entra (e.g., 404): delete the local profile photo if one exists
     */
    protected function deleteProfilePhoto(int $userUid, string $userTableName, string $tableFieldName, int $storageUid, string $folderPath): void
    {
        $currentProfilePhotoFileReference = $this->getCurrentProfilePhoto($userUid, $userTableName, $tableFieldName);
        if ($currentProfilePhotoFileReference && ($currentProfilePhotoFileReference->getReferenceProperties()['deleted'] ?? 0) === 0) {
            $currentFile = $currentProfilePhotoFileReference->getOriginalFile();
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
                $this->logger?->error('Could not delete profile photo for ' . $userTableName . ' "' . $userUid . '"', ['dataHandlerError' => $dataHandler->errorLog]);
                return;
            }

            $this->deleteFileIfOwned($currentFile, $storageUid, $this->normalizeFolderIdentifier($folderPath));
        }
    }

    /**
     * Deletes a physical file only if it is a profile photo managed by this extension:
     * directly located in the configured avatar folder, named like an avatar and no longer referenced anywhere.
     */
    protected function deleteFileIfOwned(File $file, int $storageUid, string $folderIdentifier): void
    {
        if (!$this->isFileOwned($file, $storageUid, $folderIdentifier) || $this->isFileStillReferenced($file->getUid())) {
            return;
        }

        try {
            $file->getStorage()->deleteFile($file);
        } catch (\Throwable $e) {
            $this->logger?->warning('Could not delete the previous profile photo file "' . $file->getCombinedIdentifier() . '"', ['code' => $e->getCode(), 'message' => $e->getMessage()]);
        }
    }

    protected function isFileOwned(File $file, int $storageUid, string $folderIdentifier): bool
    {
        if ($file->getStorage()->getUid() !== $storageUid) {
            return false;
        }

        $identifier = $file->getIdentifier();
        if (str_contains($identifier, '..')) {
            return false;
        }

        $parentIdentifier = rtrim(dirname($identifier), '/') . '/';
        return $parentIdentifier === $this->normalizeFolderIdentifier($folderIdentifier)
            && str_starts_with(basename($identifier), self::FILE_NAME_PREFIX);
    }

    protected function isFileStillReferenced(int $fileUid): bool
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('sys_file_reference');
        $count = $queryBuilder
            ->count('uid')
            ->from('sys_file_reference')
            ->where($queryBuilder->expr()->eq('uid_local', $queryBuilder->createNamedParameter($fileUid, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchOne();

        return (int)$count > 0;
    }

    protected function normalizeFolderIdentifier(string $folderPath): string
    {
        $trimmed = trim($folderPath, '/');
        return $trimmed === '' ? '/' : '/' . $trimmed . '/';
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
        if ($storage === null) {
            throw new \RuntimeException('Storage "' . $storageUid . '" configured for profile photos does not exist', 1764921102);
        }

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

    /**
     * @return bool true when DataHandler reported no error
     */
    protected function persistProfilePhoto(int $userUid, int $userPid, string $userTableName, string $tableFieldName, int|string $fileReferenceUid, File $fileObject, array $cmd = []): bool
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
            $this->logger?->error('Could not create file reference for '. $userTableName .' "' . $userUid . '"', ['dataHandlerError' => $dataHandler->errorLog]);
            return false;
        }

        return true;
    }
}
