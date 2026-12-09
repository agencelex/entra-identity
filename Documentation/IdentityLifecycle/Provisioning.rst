.. _lex-identitylifecycle-provisioning:

User provisioning
=================

Choose either just-in-time provisioning during successful Microsoft sign-in (``backend.createUserOnLogin``) or scheduled provisioning (``backend.directorySync.createMissingUsers``). Both are disabled by default. An ordinary new user requires a valid role; the directory path also requires an enabled assigned Entra account and no conflicting local match.

Scheduled provisioning lets administrators audit the population before creating accounts. The directory job uses the Entra user principal name for new usernames and the configured default TYPO3 language. New local passwords are generated as random password hashes; Microsoft passwords are not copied. Existing local usernames are not replaced during normal profile updates.

If an existing account matches an Entra username/email, explicitly link it rather than creating another local record. Keep the local login form available until all required users have been linked. See :ref:`lex-deploymentscenarios-index`.
