.. _lex-sudomode-strategy:

Strategy extension point
========================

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

A non-default strategy alias forces Microsoft verification for recognized Entra sessions while the backend/login integration is enabled, even if the Community strategy setting is native. Local/recovery and unrecognized session origins follow the core and configured origin policy; switched users and permitted Install Tool verification retain native behavior. Existing TYPO3 grants remain governed by native lifetime rules; require a fresh login when rolling out policy changes. See :ref:`lex-reference-extensionpoints`.

..  include:: /_Includes/Premium/sudo.rst.txt
