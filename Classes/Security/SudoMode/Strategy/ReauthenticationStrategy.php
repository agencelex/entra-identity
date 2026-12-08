<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Security\SudoMode\Strategy;

final class ReauthenticationStrategy implements SudoModeStrategyInterface
{
    public function identifier(): string
    {
        return 'reauthentication-v1';
    }

    public function authorizationParameters(): array
    {
        return [];
    }

    public function accepts(array $claims, int $challengeCreatedAt, int $now): bool
    {
        // Common validation already requires fresh auth_time and prompt=login.
        return true;
    }
}
