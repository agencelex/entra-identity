.. _lex-sudomode-securityarchitecture:

Sudo security architecture
==========================

The isolated authorization-code flow uses PKCE S256, random state and nonce,
server-side RSA signature verification against the tenant JWKS, issuer, audience,
tenant, object, expiry and authentication-time checks. The ID token must contain integer ``iat``, ``auth_time``, ``exp`` and ``nbf`` claims.
``auth_time`` must be no earlier than 60 seconds before challenge creation and
no later than 60 seconds after the current server time. ``iat`` alone is not
accepted as evidence of authentication freshness. Microsoft Entra can backdate
``iat`` by 300 seconds; the implementation therefore allows a 360-second
bound for ``iat`` before challenge creation and for ``auth_time`` after ``iat``.
It still rejects expired or not-yet-valid tokens, future ``iat`` beyond 60
seconds and ``exp`` not later than ``iat``. This is not a 360-second token
expiry grace period. The flow uses ``prompt=login`` and does not send
``max_age=0``.
The challenge expires after 300 seconds and the proof after 60 seconds. The proof
is bound to the current TYPO3 session ID, user, linked identity, native claim and
active policy. Shared database storage uses an atomic conditional DELETE; an
expired or already consumed challenge/proof cannot be redeemed. Expired rows are
purged when a new challenge or proof is written. A database administrator may
also purge expired rows in ``tx_lexentraidentity_sudo_challenge``. The table
contains SHA-256 hashes of the opaque challenge/proof identifiers and session
bindings, and short-lived PKCE verifiers but no ID, access or refresh tokens.

The popup relays the authorization code and state to the original opener using
the callback origin as the target origin. The receiving JavaScript checks the
origin, window source, message type and matching state before continuing.
The authenticated backend exchanges the code server-side. No tokens are
returned to the browser. The public callback is a relay only and cannot issue a
Sudo proof. The finish step also checks that the recognized roles and
admin-role status match the recorded sign-in authorization and that the linked identity and
native claim are still valid. The verify step checks the session, identity,
claim and policy before accepting a one-time proof. A valid proof does not
provision, synchronize or switch users. This flow does not reset the recorded
initial sign-in authorization. The strategy cannot bypass
common validation. Microsoft reauthentication does not guarantee a new MFA
challenge; organizational policies determine the authentication method.

The adapter integrates with the native Sudo web component and TYPO3’s internal
AccessStorage API. Include this integration in browser and TYPO3 patch-level
acceptance tests. Use the normal main backend frame; standalone Sudo pages not loaded through
that frame may not have the adapter. Origins that cannot be recorded in the same
request as the successful login (e.g. additional TYPO3-native MFA completed in a
subsequent request) are handled by ``missingOriginPolicy`` for linked,
non-protected accounts: native password verification or refusal. Browser popup and opener policies can affect the verification flow. If the
window appears closed or inaccessible, the interface prompts the user to
review the Microsoft window rather than treating that signal as confirmation
of cancellation.
Users can cancel and retry; this cancels the client-side wait, not the stored
server challenge immediately. The challenge remains bounded by its expiry,
session binding and native claim checks. There is no automatic password
fallback for a recognized Microsoft session on popup failure.

See :ref:`lex-security-validation` for deployment verification.

..  include:: /_Includes/Premium/sudo.rst.txt
