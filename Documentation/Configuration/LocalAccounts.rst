.. _lex-configuration-localaccounts:

Local accounts and recovery
===========================

A local TYPO3 account remains necessary for backend permissions. Linking is explicit, and an email/username collision must be resolved rather than automatically attached. Use a dedicated, preferably unlinked, tested local administrator for recovery. Protect its UID and/or username with the directory settings. Usernames beginning ``_cli_`` are also protected.

The Community role synchronization implementation preserves existing administrator privilege and groups of protected users when applying mappings. These protections do not make an account immune to manual TYPO3 changes, native restrictions, account deletion or an unavailable Microsoft identity. Protected linked accounts may still be updated or gain privileges; avoid using them as everyday users.

Keep native login enabled until a documented out-of-band configuration/cache-flush recovery path has been rehearsed. See :ref:`lex-security-recovery` and :ref:`lex-deploymentscenarios-cutover`.
