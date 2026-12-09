.. _lex-security-recovery:

Break-glass and recovery accounts
=================================

Use a dedicated, tested native TYPO3 administrator account rather than relying on an ordinary Entra-managed account. Put its UID in ``backend.directorySync.protectedUserUids`` or its username in ``protectedUsernames``. Verify password and native Sudo access while the native login provider is still enabled. Keep the recovery credential in the approved secure store and review access to it.

The protected-account predicate also recognizes usernames beginning ``_cli_``. Those are not a substitute for a human emergency administrator. Protection prevents synchronization-driven account disabling and preserves existing admin and group privileges in role synchronization; it does not restore an unavailable native provider. Do not grant protection to regular editors to bypass role requirements.

If you remove the native provider, a new local password login is not available merely by adding ``bypass-sso=1``. Maintain authorized out-of-band configuration and cache-flush access. Test the complete recovery procedure in QA, including Microsoft unavailability and secret expiry. See :ref:`lex-operations-recovery`.
