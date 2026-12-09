.. _lex-sudomode-securityarchitecture:

Sudo security architecture
==========================

The isolated authorization-code flow uses PKCE S256, random state and nonce,
server-side RSA signature verification against the tenant JWKS, issuer, audience,
tenant, object, expiry and authentication-time checks. An authentication time
within the configured internal 60-second clock tolerance of the challenge start
is required; ``iat`` alone is not accepted as authentication freshness.
The challenge expires after 300 seconds and the proof after 60 seconds. The proof
is bound to the current TYPO3 session ID, user, linked identity, native claim and
active policy. Shared database storage uses an atomic conditional DELETE; an
expired or already consumed challenge/proof cannot be redeemed. Expired rows are
purged when a new challenge or proof is written. A database administrator may
also purge expired rows in ``tx_lexentraidentity_sudo_challenge``. The table
contains short-lived PKCE verifiers but no ID, access or refresh tokens.

The popup sends only the authorization code and state to its original same-origin
opener. The authenticated backend exchanges the code server-side. No tokens are
returned to the browser. The public callback is a relay only and cannot issue a
Sudo proof. A valid proof does not provision, synchronize or switch users, nor
refresh a Premium session's absolute lifetime. The strategy cannot bypass
common validation. Microsoft reauthentication does not guarantee a new MFA
challenge; organizational policies determine the authentication method.

The adapter is coupled to the native Sudo web component and the core's internal
AccessStorage API. Test it with the actual browser and TYPO3 patch releases in
use. Use the normal main backend frame; standalone Sudo pages not loaded through
that frame may not have the adapter. Origins that cannot be recorded in the same
request as the successful login (e.g. additional TYPO3-native MFA completed in a
subsequent request) keep native Sudo, not Microsoft Sudo. The browser's popup
and opener policies can prevent completion; no insecure fallback is provided.

See :ref:`lex-security-validation` for deployment verification.

..  include:: /_Includes/Premium/sudo.rst.txt
