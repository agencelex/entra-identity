<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Domain\Model;

/**
 * Immutable Microsoft Entra account key. Microsoft identifies an account by the
 * tenant id (tid) and the object id (oid) together.
 */
final readonly class EntraIdentity
{
    public function __construct(
        public string $tenantId,
        public string $objectId,
    ) {}

    public static function tryFrom(?string $tenantId, ?string $objectId): ?self
    {
        $tenantId = strtolower(trim((string)$tenantId));
        $objectId = strtolower(trim((string)$objectId));
        if (!self::isUuid($tenantId) || !self::isUuid($objectId)) {
            return null;
        }

        return new self($tenantId, $objectId);
    }

    public function isSame(self $other): bool
    {
        return $this->tenantId === $other->tenantId && $this->objectId === $other->objectId;
    }

    public static function isUuid(string $value): bool
    {
        return (bool)preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            strtolower(trim($value))
        );
    }
}
