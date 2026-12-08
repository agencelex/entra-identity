.. _sudo-strategy:

Sudo strategy extension point
=============================

Community owns the native Sudo verification, the session origin, the OIDC client,
mandatory claims validation, challenge/proof persistence and the final decision.
A strategy may require additional authentication evidence; it cannot mint a proof
or override the common authorization-code parameters.

Implement ``Lex\Entra\Identity\Security\SudoMode\Strategy\SudoModeStrategyInterface``
and override its Symfony service alias in an extension depending on Community.
The default implementation is ``ReauthenticationStrategy``. The public contract
contains ``identifier()``, ``authorizationParameters()`` and ``accepts()``.
The last method is called only after cryptographic and common claims validation.
Return false if the additional policy is not met. Do not return true for missing
or ambiguous claims. Give the policy a new stable identifier when changing its
security requirements. Challenges and proofs issued under a different identifier
are refused. Mandatory request parameters use the common values even if the
strategy supplies conflicting parameters.

A non-default strategy alias forces Microsoft verification for recognized Entra
sessions even when the Community strategy is set to native, as long as the
backend/login integration is enabled. Local/recovery and unrecognized origins,
switched users and the core's permitted Install Tool password remain native.
The actual Premium DI precedence and the desired enforcement on existing Sudo
grants must be qualified when Premium implements its strategy. Native grants
issued before a policy change remain governed by TYPO3's lifetime rules; this
version does not revoke them. Require a new backend login on policy rollout.
Community does not implement Conditional Access Authentication Context or any
Premium policy in this release.
