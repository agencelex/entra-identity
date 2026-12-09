.. _lex-troubleshooting-signin:

Sign-in, roles and Microsoft errors
===================================

**Microsoft rejects the redirect (AADSTS50011):** capture only the decoded redirect_uri and compare with the Web registration. Check custom backend path, external HTTPS scheme and proxy host configuration.

**Invalid or expired secret (AADSTS7000215 / AADSTS7000222):** check the client ID, secret Value rather than Secret ID, expiry and secret injection in web and CLI. Rotate securely if needed.

**Microsoft login succeeds but TYPO3 denies access:** check the tenant, enterprise application assignment, recognized role Value and prefix, active role mapping, special admin role, local account status and explicit identity link. Default Access alone is insufficient. Confirm that creation-on-login is enabled only when intended.

**An existing account cannot be linked:** inspect the identity conflict and account ownership. Do not match or overwrite the record by email. Verify the linking callback and the current authenticated local session.

**Repeated automatic redirect:** use the standard backend bypass URL while local login remains available; check cooldown and OAuth error fallback. Ensure the native provider has not been removed. See :ref:`lex-configuration-backendauthentication` and :ref:`lex-microsoftentrasetup-redirecturis`.
