# LEX Identity & Access

Beyond SSO. Connect. Provision. Synchronize.

**2.0.0 — unqualified candidate.** TYPO3 13.4 / 14.3, PHP ^8.3, backend only. GPL-2.0-or-later.

## Installation

In an external TYPO3 Composer project, register the extracted package using a Composer path repository and require `agencelex/entra-identity:2.0.0`. Premium requires Community. Run `vendor/bin/typo3 extension:setup` and `vendor/bin/typo3 cache:flush`. No historical extension migration is provided.

## Configuration

Configure a tenant-specific Microsoft Entra application, redirect URI, client credentials, AppRoles and group mapping in TYPO3 extension configuration. Inject secrets through deployment configuration. Delegated sign-in uses openid, profile, email and User.Read. Directory synchronization requires application Graph permissions for reading assigned users and service principals; review Settings and the actual Graph endpoints before granting consent. Run `vendor/bin/typo3 lex-entra-identity:sync-backend-users --help` to inspect audit/apply options. Test local recovery accounts before disabling default login.

## Qualification

See Documentation/Index.rst and the external qualification report. The lightweight PHPUnit Functional suite uses mocks, not a booted TYPO3 instance. Run `composer test:php:unit`, `composer test:php:functional`, `composer analyse` after resolving dependencies.

## Sudo Mode security

The original unconditional Sudo bypass is not registered in this candidate. Native TYPO3 verification remains mandatory. Entra-created accounts with an unknown local password may be unable to perform protected operations. A session-bound Entra step-up flow requires separate implementation and qualification; do not deploy this candidate until the administrative workflow is validated.
