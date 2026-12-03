<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\TYPO3\Dto\MicrosoftEntra;

use DateTimeImmutable;
use Exception;
use TheNetworg\OAuth2\Client\Token\AccessToken;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final readonly class DirectoryUser extends AbstractAzureUser
{
    /**
     * @param string[] $roles
     * @param int|null $signInSessionsValidFrom Unix time of Graph signInSessionsValidFromDateTime. Null when Entra has no cutoff.
     * @param bool $signInSessionsValidFromKnown False when the Graph payload omitted the key or its value was not an instant. Callers must not treat that as "no cutoff".
     */
    public function __construct(
        AccessToken $accessToken,
        string $id,
        string $tenantId,
        string $displayName,
        string $givenName,
        string $surname,
        string $mail,
        string $userPrincipalName,
        array $roles,

        public bool $accountEnabled,
        public ?string $preferredLanguage,
        public string $userType,
        public ?int $signInSessionsValidFrom = null,
        public bool $signInSessionsValidFromKnown = true,
    ) {
        parent::__construct(
            $accessToken,
            $id,
            $tenantId,
            $displayName,
            $givenName,
            $surname,
            $userPrincipalName,
            $mail,
            $roles
        );
    }

    /**
     * Build a directory user from one Graph user resource.
     * accountEnabled is false when the key is absent. The sign-in cutoff is not:
     * a missing or unreadable signInSessionsValidFromDateTime stays unknown.
     *
     * @param string[] $roles
     * @param array<string, mixed> $record
     */
    public static function fromGraph(AccessToken $accessToken, array $record, array $roles, string $tenantId = ''): static
    {
        $id = strtolower(trim((string)($record['id'] ?? '')));
        $upn = strtolower(trim((string)($record['userPrincipalName'] ?? '')));
        $normalizedMail = strtolower(trim((string)($record['mail'] ?? '')));
        $displayName = trim((string)($record['displayName'] ?? ''));
        $givenName = trim((string)($record['givenName'] ?? ''));
        $surname = trim((string)($record['surname'] ?? ''));
        $cleanDisplayName = !empty($displayName) ? $displayName : trim(join(' ', [$givenName, $surname]));
        [$signInSessionsValidFrom, $signInSessionsValidFromKnown] = self::readSignInSessionsValidFrom($record);

        return new static(
            accessToken: $accessToken,
            id: $id,
            tenantId: $tenantId,
            displayName: $cleanDisplayName,
            givenName: $givenName,
            surname: $surname,
            mail: GeneralUtility::validEmail($normalizedMail) ? $normalizedMail : (GeneralUtility::validEmail($upn) ? $upn : ''),
            userPrincipalName: $upn,
            roles: array_values(array_unique(array_filter($roles, 'is_string'))),

            accountEnabled: (bool)($record['accountEnabled'] ?? false),
            preferredLanguage: isset($record['preferredLanguage']) ? trim((string)$record['preferredLanguage']) : null,
            userType: trim((string)($record['userType'] ?? 'Member')),
            signInSessionsValidFrom: $signInSessionsValidFrom,
            signInSessionsValidFromKnown: $signInSessionsValidFromKnown,
        );
    }

    /**
     * Read Graph signInSessionsValidFromDateTime.
     *
     * JSON null is a known "Entra has not invalidated refresh tokens" answer.
     * A missing key, an empty string, a value without a timezone, or a value that
     * is not an instant is unknown. Callers must not extend or revoke a session
     * from an unknown answer. Fractional seconds longer than microseconds are
     * truncated so PHP can parse the Graph DateTimeOffset.
     *
     * @param array<string, mixed> $record
     * @return array{0: int|null, 1: bool} cutoff unix time, then whether that answer is known
     */
    public static function readSignInSessionsValidFrom(array $record): array
    {
        if (!array_key_exists('signInSessionsValidFromDateTime', $record)) {
            return [null, false];
        }
        $raw = $record['signInSessionsValidFromDateTime'];
        if ($raw === null) {
            return [null, true];
        }
        if (!is_string($raw) || !self::hasExplicitTimezone($raw)) {
            return [null, false];
        }

        $normalized = preg_replace('/\.(\d{6})\d+(?=(?:Z|[+-]\d{2}:?\d{2})$)/', '.$1', trim($raw)) ?? trim($raw);
        try {
            $parsed = new DateTimeImmutable($normalized);
        } catch (Exception) {
            return [null, false];
        }
        $timestamp = $parsed->getTimestamp();
        if ($timestamp <= 0) {
            return [null, false];
        }

        return [$timestamp, true];
    }

    /**
     * A Graph DateTimeOffset without Z or a numeric offset would be read in the
     * server timezone and could be compared with an Entra instant.
     */
    private static function hasExplicitTimezone(string $value): bool
    {
        return preg_match('/(?:Z|[+-]\d{2}:?\d{2})$/', trim($value)) === 1;
    }
}
