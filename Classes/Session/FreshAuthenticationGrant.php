<?php declare(strict_types=1);
namespace Lex\Entra\Identity\Session;

use Psr\Http\Message\ServerRequestInterface;

/** Issued only after successful delegated identity and AppRole checks. */
final readonly class FreshAuthenticationGrant
{
    public const string KEY = 'lex_entra_identity_fresh_access_grant';
    public function __construct(public array $claims, public ServerRequestInterface $request) {}
}
