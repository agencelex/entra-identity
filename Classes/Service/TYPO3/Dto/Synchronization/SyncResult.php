<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\TYPO3\Dto\Synchronization;

final class SyncResult
{
    public int $startedAt;
    public int $finishedAt = 0;
    public string $status = 'running';
    public int $remoteUsers = 0;
    public int $managedLocalUsers = 0;
    public int $created = 0;
    public int $updated = 0;
    public int $linked = 0;
    public int $disabled = 0;
    public int $reactivated = 0;
    public int $skipped = 0;
    public bool $disableStageBlocked = false;
    /** @var array<string, int> Extension-owned counters. */
    public array $extensionMetrics = [];

    /** @var list<array<string, mixed>> */
    public array $confirmedUnauthorizedUsers = [];

    /** @var string[] */
    public array $warnings = [];
    /** @var string[] */
    public array $errors = [];
    /** @var string[] */
    public array $disabledUsers = [];
    /** @var string[] */
    public array $createdUsers = [];
    /** @var string[] */
    public array $skippedUsers = [];

    public function __construct(public readonly bool $dryRun)
    {
        $this->startedAt = time();
    }

    public function finish(): void
    {
        $this->finishedAt = time();
        if ($this->errors !== []) {
            $this->status = 'failed';
        } elseif ($this->disableStageBlocked || $this->warnings !== []) {
            $this->status = 'warning';
        } else {
            $this->status = 'success';
        }
    }

    public function hasIssues(): bool
    {
        return $this->errors !== [] || $this->warnings !== [] || $this->disableStageBlocked;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'startedAt' => $this->startedAt,
            'finishedAt' => $this->finishedAt,
            'status' => $this->status,
            'dryRun' => $this->dryRun,
            'remoteUsers' => $this->remoteUsers,
            'managedLocalUsers' => $this->managedLocalUsers,
            'created' => $this->created,
            'updated' => $this->updated,
            'linked' => $this->linked,
            'disabled' => $this->disabled,
            'reactivated' => $this->reactivated,
            'skipped' => $this->skipped,
            'disableStageBlocked' => $this->disableStageBlocked,
            ...$this->extensionMetrics,
            'warnings' => $this->warnings,
            'errors' => $this->errors,
            'disabledUsers' => $this->disabledUsers,
            'createdUsers' => $this->createdUsers,
            'skippedUsers' => $this->skippedUsers,
        ];
    }
}
