<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Tests\Unit\Service\TYPO3;

use Lex\Entra\Identity\Service\TYPO3\Dto\ProfileImage\SanitizedProfileImage;
use Lex\Entra\Identity\Service\TYPO3\ProfileImageSanitizer;
use Lex\Entra\Identity\Service\TYPO3\UserProfileImageSyncService;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use ReflectionMethod;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Core\ApplicationContext;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\FileReference;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Core\Resource\ResourceStorage;

#[AllowMockObjectsWithoutExpectations]
#[RequiresPhpExtension('gd')]
final class UserProfileImageSyncServiceTest extends TestCase
{
    private const string FOLDER_IDENTIFIER = '/user_upload/lex_entra_identity/';

    private string $varPath;

    private mixed $backupBeUser;

    protected function setUp(): void
    {
        $this->backupBeUser = $GLOBALS['BE_USER'] ?? null;
        $this->varPath = sys_get_temp_dir() . '/lex_entra_identity_tests_' . bin2hex(random_bytes(4));
        mkdir($this->varPath . '/transient', 0700, true);
        Environment::initialize(
            new ApplicationContext('Testing'),
            true,
            true,
            $this->varPath,
            $this->varPath,
            $this->varPath,
            $this->varPath,
            $this->varPath . '/index.php',
            'UNIX',
        );
    }

    protected function tearDown(): void
    {
        $GLOBALS['BE_USER'] = $this->backupBeUser;
        foreach (glob($this->varPath . '/transient/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->varPath . '/transient');
        @rmdir($this->varPath);
    }

    // ---------------------------------------------------------------------------------------------------------------
    // File name
    // ---------------------------------------------------------------------------------------------------------------

    public function testGeneratedFileNamesAreRandomAndCarryNoUserInformation(): void
    {
        $subject = new UserProfileImageSyncService(new ProfileImageSanitizer());

        $names = [];
        for ($i = 0; $i < 500; $i++) {
            $name = $subject->generateFileName('jpg');
            self::assertMatchesRegularExpression('/^avatar-[0-9a-f]{32}\.jpg$/', $name);
            self::assertStringNotContainsString('be_users', $name);
            $names[] = $name;
        }

        self::assertCount(500, array_unique($names));
    }

    public function testGeneratedFileNameUsesTheValidatedExtension(): void
    {
        $subject = new UserProfileImageSyncService(new ProfileImageSanitizer());

        self::assertStringEndsWith('.png', $subject->generateFileName('png'));
    }

    // ---------------------------------------------------------------------------------------------------------------
    // sync()
    // ---------------------------------------------------------------------------------------------------------------

    public function testInvalidImageIsRejectedAndTheCurrentPhotoIsKept(): void
    {
        $subject = $this->syncSubject();
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('warning')->with($this->stringContains('Rejected profile photo'));
        $subject->setLogger($logger);

        $subject->expects($this->never())->method('createSystemBackendUser');
        $subject->expects($this->never())->method('createOrReplaceProfilePhoto');
        $subject->expects($this->never())->method('deleteProfilePhoto');

        $record = ['uid' => 7, 'pid' => 0];
        $subject->sync('<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>', $record, 'be_users', 'avatar');
    }

    public function testEmptyPayloadDoesNotDeleteTheCurrentPhoto(): void
    {
        $subject = $this->syncSubject();
        $subject->expects($this->never())->method('createOrReplaceProfilePhoto');
        $subject->expects($this->never())->method('deleteProfilePhoto');

        $record = ['uid' => 7, 'pid' => 0];
        $subject->sync('', $record, 'be_users', 'avatar');
    }

    public function testOnlyTheSanitizedImageReachesTheStorage(): void
    {
        $raw = $this->jpeg(32, 32) . '<?php system($_GET["c"]); ?>';

        $subject = $this->syncSubject();
        $subject->expects($this->once())
            ->method('createOrReplaceProfilePhoto')
            ->with(
                $this->callback(static fn(SanitizedProfileImage $image): bool => $image->extension === 'jpg'
                    && !str_contains($image->data, '<?php')),
                7,
                3,
                'be_users',
                'avatar',
                1,
                '/user_upload/lex_entra_identity/',
            );
        $subject->expects($this->never())->method('deleteProfilePhoto');

        $record = ['uid' => 7, 'pid' => 3];
        $subject->sync($raw, $record, 'be_users', 'avatar');
    }

    public function testNoPhotoInEntraDeletesTheLocalPhoto(): void
    {
        $subject = $this->syncSubject();
        $subject->expects($this->never())->method('createOrReplaceProfilePhoto');
        $subject->expects($this->once())->method('deleteProfilePhoto')
            ->with(7, 'be_users', 'avatar', 1, '/user_upload/lex_entra_identity/');

        $record = ['uid' => 7, 'pid' => 0];
        $subject->sync(null, $record, 'be_users', 'avatar');
    }

    public function testInvalidUserUidIsIgnored(): void
    {
        $subject = $this->syncSubject();
        $subject->expects($this->never())->method('createOrReplaceProfilePhoto');
        $subject->expects($this->never())->method('deleteProfilePhoto');

        $record = ['uid' => 0];
        $subject->sync($this->jpeg(8, 8), $record, 'be_users', 'avatar');
    }

    public function testOriginalBackendUserIsRestoredEvenWhenStorageFails(): void
    {
        $originalBeUser = $this->createStub(BackendUserAuthentication::class);
        $GLOBALS['BE_USER'] = $originalBeUser;

        $subject = $this->syncSubject();
        $subject->method('createOrReplaceProfilePhoto')->willThrowException(new \RuntimeException('Storage offline'));

        $record = ['uid' => 7, 'pid' => 0];
        $subject->sync($this->jpeg(8, 8), $record, 'be_users', 'avatar');

        self::assertSame($originalBeUser, $GLOBALS['BE_USER']);
    }

    // ---------------------------------------------------------------------------------------------------------------
    // createOrReplaceProfilePhoto()
    // ---------------------------------------------------------------------------------------------------------------

    public function testUnchangedPhotoIsNotRewritten(): void
    {
        $image = $this->sanitizedJpeg();
        $currentFile = $this->file(10, self::FOLDER_IDENTIFIER . 'avatar-' . str_repeat('a', 32) . '.jpg', $this->storage(1));
        $currentFile->method('getSize')->willReturn(strlen($image->data));
        $currentFile->method('getSha1')->willReturn(sha1($image->data));

        $folder = $this->folder();
        $folder->expects($this->never())->method('addFile');

        $subject = $this->storageSubject($folder, $this->reference(100, $currentFile));
        $subject->expects($this->never())->method('persistProfilePhoto');

        $this->callCreateOrReplace($subject, $image);
    }

    public function testChangedPhotoIsStoredUnderANewRandomNameAndThePreviousFileIsDeleted(): void
    {
        $image = $this->sanitizedJpeg();

        $previousStorage = $this->storage(1);
        $currentFile = $this->file(10, self::FOLDER_IDENTIFIER . 'avatar-be_users-user-12345678.jpg', $previousStorage);
        $currentFile->method('getSize')->willReturn(1);
        $currentFile->method('getSha1')->willReturn('outdated');
        $previousStorage->expects($this->once())->method('deleteFile')->with($currentFile)->willReturn(true);

        $newFile = $this->file(11, self::FOLDER_IDENTIFIER . 'avatar-new.jpg', $this->storage(1));

        $writtenTempFile = null;
        $folder = $this->folder();
        $folder->expects($this->once())
            ->method('addFile')
            ->with(
                $this->callback(function (string $path) use ($image, &$writtenTempFile): bool {
                    $writtenTempFile = $path;
                    return file_get_contents($path) === $image->data
                        && (fileperms($path) & 0o077) === 0;
                }),
                $this->matchesRegularExpression('/^avatar-[0-9a-f]{32}\.jpg$/'),
                DuplicationBehavior::CANCEL,
            )
            ->willReturn($newFile);

        $subject = $this->storageSubject($folder, $this->reference(100, $currentFile));
        $subject->expects($this->once())
            ->method('persistProfilePhoto')
            ->with(7, 0, 'be_users', 'avatar', $this->stringStartsWith('NEW'), $newFile, ['sys_file_reference' => [100 => ['delete' => 1]]])
            ->willReturn(true);
        $subject->method('isFileStillReferenced')->willReturn(false);

        $this->callCreateOrReplace($subject, $image);

        self::assertIsString($writtenTempFile);
        self::assertFileDoesNotExist($writtenTempFile, 'Temporary file must be removed');
    }

    public function testNewFileIsRolledBackAndPreviousFileKeptWhenPersistingFails(): void
    {
        $image = $this->sanitizedJpeg();

        $previousStorage = $this->storage(1);
        $currentFile = $this->file(10, self::FOLDER_IDENTIFIER . 'avatar-old.jpg', $previousStorage);
        $currentFile->method('getSize')->willReturn(1);
        $currentFile->method('getSha1')->willReturn('outdated');

        $newStorage = $this->storage(1);
        $newFile = $this->file(11, self::FOLDER_IDENTIFIER . 'avatar-new.jpg', $newStorage);

        $folder = $this->folder();
        $folder->method('addFile')->willReturn($newFile);

        $subject = $this->storageSubject($folder, $this->reference(100, $currentFile));
        $subject->method('persistProfilePhoto')->willReturn(false);
        $subject->method('isFileStillReferenced')->willReturn(false);

        $newStorage->expects($this->once())->method('deleteFile')->with($newFile);
        $previousStorage->expects($this->never())->method('deleteFile');

        $this->callCreateOrReplace($subject, $image);
    }

    public function testTemporaryFileIsRemovedWhenTheImportFails(): void
    {
        $folder = $this->folder();
        $folder->method('addFile')->willThrowException(new \RuntimeException('Disk full'));

        $subject = $this->storageSubject($folder, null);

        try {
            $this->callCreateOrReplace($subject, $this->sanitizedJpeg());
            self::fail('Exception expected');
        } catch (\RuntimeException $e) {
            self::assertSame('Disk full', $e->getMessage());
        }

        self::assertSame([], glob($this->varPath . '/transient/*') ?: []);
    }

    // ---------------------------------------------------------------------------------------------------------------
    // Ownership of files before physical deletion
    // ---------------------------------------------------------------------------------------------------------------

    /**
     * @return iterable<string, array{int, string, bool}>
     */
    public static function ownershipCases(): iterable
    {
        yield 'avatar in the configured folder' => [1, self::FOLDER_IDENTIFIER . 'avatar-0123456789abcdef0123456789abcdef.jpg', true];
        yield 'legacy avatar in the configured folder' => [1, self::FOLDER_IDENTIFIER . 'avatar-be_users-user-12345678.jpg', true];
        yield 'other storage' => [2, self::FOLDER_IDENTIFIER . 'avatar-x.jpg', false];
        yield 'sub folder' => [1, self::FOLDER_IDENTIFIER . 'sub/avatar-x.jpg', false];
        yield 'parent folder' => [1, '/user_upload/avatar-x.jpg', false];
        yield 'not an avatar' => [1, self::FOLDER_IDENTIFIER . 'contract.pdf', false];
        yield 'path traversal' => [1, self::FOLDER_IDENTIFIER . '../../avatar-x.jpg', false];
    }

    #[DataProvider('ownershipCases')]
    public function testOnlyAvatarFilesOfTheConfiguredFolderAreOwned(int $storageUid, string $identifier, bool $expected): void
    {
        $subject = new UserProfileImageSyncService(new ProfileImageSanitizer());
        $method = new ReflectionMethod($subject, 'isFileOwned');

        self::assertSame($expected, $method->invoke($subject, $this->file(10, $identifier, $this->storage($storageUid)), 1, 'user_upload/lex_entra_identity'));
    }

    public function testFileStillReferencedElsewhereIsNotDeleted(): void
    {
        $storage = $this->storage(1);
        $storage->expects($this->never())->method('deleteFile');
        $file = $this->file(10, self::FOLDER_IDENTIFIER . 'avatar-x.jpg', $storage);

        $subject = $this->getMockBuilder(UserProfileImageSyncService::class)
            ->setConstructorArgs([new ProfileImageSanitizer()])
            ->onlyMethods(['isFileStillReferenced'])
            ->getMock();
        $subject->method('isFileStillReferenced')->with(10)->willReturn(true);

        (new ReflectionMethod($subject, 'deleteFileIfOwned'))->invoke($subject, $file, 1, self::FOLDER_IDENTIFIER);
    }

    // ---------------------------------------------------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------------------------------------------------

    private function syncSubject(): UserProfileImageSyncService&MockObject
    {
        $subject = $this->getMockBuilder(UserProfileImageSyncService::class)
            ->setConstructorArgs([new ProfileImageSanitizer()])
            ->onlyMethods(['createSystemBackendUser', 'createOrReplaceProfilePhoto', 'deleteProfilePhoto'])
            ->getMock();
        $subject->method('createSystemBackendUser')->willReturn($this->createStub(BackendUserAuthentication::class));
        $subject->setLogger($this->createStub(LoggerInterface::class));

        return $subject;
    }

    private function storageSubject(Folder $folder, ?FileReference $currentReference): UserProfileImageSyncService&MockObject
    {
        $subject = $this->getMockBuilder(UserProfileImageSyncService::class)
            ->setConstructorArgs([new ProfileImageSanitizer()])
            ->onlyMethods(['getFolderCreateIfAbsent', 'getCurrentProfilePhoto', 'persistProfilePhoto', 'isFileStillReferenced'])
            ->getMock();
        $subject->method('getFolderCreateIfAbsent')->willReturn($folder);
        $subject->method('getCurrentProfilePhoto')->willReturn($currentReference);
        $subject->setLogger($this->createStub(LoggerInterface::class));

        return $subject;
    }

    private function callCreateOrReplace(UserProfileImageSyncService $subject, SanitizedProfileImage $image): void
    {
        (new ReflectionMethod($subject, 'createOrReplaceProfilePhoto'))
            ->invoke($subject, $image, 7, 0, 'be_users', 'avatar', 1, self::FOLDER_IDENTIFIER);
    }

    private function folder(): Folder&MockObject
    {
        $folder = $this->createMock(Folder::class);
        $folder->method('getIdentifier')->willReturn(self::FOLDER_IDENTIFIER);
        return $folder;
    }

    private function storage(int $uid): ResourceStorage&MockObject
    {
        $storage = $this->createMock(ResourceStorage::class);
        $storage->method('getUid')->willReturn($uid);
        return $storage;
    }

    private function file(int $uid, string $identifier, ResourceStorage $storage): File&MockObject
    {
        $file = $this->createMock(File::class);
        $file->method('getUid')->willReturn($uid);
        $file->method('getIdentifier')->willReturn($identifier);
        $file->method('getStorage')->willReturn($storage);
        return $file;
    }

    private function reference(int $uid, File $file): FileReference&MockObject
    {
        $reference = $this->createMock(FileReference::class);
        $reference->method('getUid')->willReturn($uid);
        $reference->method('getReferenceProperties')->willReturn(['deleted' => 0]);
        $reference->method('getOriginalFile')->willReturn($file);
        return $reference;
    }

    private function sanitizedJpeg(): SanitizedProfileImage
    {
        return (new ProfileImageSanitizer())->sanitize($this->jpeg(16, 16));
    }

    private function jpeg(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, (int)imagecolorallocate($image, 120, 50, 200));
        ob_start();
        imagejpeg($image, null, 85);
        return (string)ob_get_clean();
    }
}
