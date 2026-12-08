<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Security\SudoMode\Strategy;

/** Extension point: additional requirements only; the common OIDC checks are mandatory. */
interface SudoModeStrategyInterface
{
    /** Stable policy identifier, changed whenever its security requirements change. */
    public function identifier(): string;

    /** @return array<string, string> Additional authorization parameters (e.g. claims). */
    public function authorizationParameters(): array;

    /** @param array<string, mixed> $claims Cryptographically validated ID token claims. */
    public function accepts(array $claims, int $challengeCreatedAt, int $now): bool;
}
