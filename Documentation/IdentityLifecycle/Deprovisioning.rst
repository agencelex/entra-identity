.. _lex-identitylifecycle-deprovisioning:

Account deactivation and reactivation
=====================================

The directory job disables accounts rather than deleting backend user records. It can reactivate accounts previously disabled by the integration when the assigned identity is active and eligible again and reactivation is enabled. A manually disabled user with no integration disable reason is not automatically re-enabled.

..  list-table::
    :header-rows: 1

    * - Event
      - Community behavior
    * - Entra account explicitly disabled
      - On the eligible linked-user update path, apply can set the account disabled even without --disable-missing. Not counted in the missing-user phase ceilings.
    * - Assignment removed or no valid role
      - Requires a complete applicable run, enabled disableMissingUsers setting, --apply and --disable-missing, and phase safeguards.
    * - Unlinked local user absent
      - Migration-only; setting, --apply, --disable-unlinked and configured protected account required, subject to thresholds.
    * - Eligible identity returns
      - Reactivation when previously disabled by the integration and update/reactivation conditions pass.
    * - Protected account
      - Directory and role synchronization safeguards prevent disabling and loss of existing managed privileges.


These are account lifecycle actions, not a guaranteed time bound for invalidating active sessions. Inspect the audit and native TYPO3 session behavior. See :ref:`lex-security-sessionlimitations`.

..  include:: /_Includes/Premium/sessions.rst.txt
