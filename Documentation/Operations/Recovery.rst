.. _lex-operations-recovery:

Backup, recovery and removal
============================

Before applying changes, back up TYPO3's database (including backend users, role maps, identity links and audit tables), FAL storage and protected deployment configuration. Secure backups because they contain personal and authentication-related data. Verify the restoration procedure in QA.

If Microsoft sign-in fails, use the native provider via the bypass route if it remains enabled. If disabled, use authorized out-of-band system configuration access to restore ``backend.disableDefaultLogin=0`` or disable the Microsoft login integration, flush caches and test native login. Do not rely exclusively on an existing browser session.

Pause synchronization before rollback. Restore the approved database/file backup or review changes individually; an account rollback is not equivalent to a session rollback. Before removing Community, remove dependent Premium if present, verify native accounts and permissions, stop scheduled commands and preserve required audit records. Composer removal and schema cleanup may remove extension data: do not delete tables or fields before retention and recovery decisions. Revoke unused app credentials and consent through the Entra administrator.
