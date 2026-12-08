.. _settings-reference:

========
Settings
========

Extension settings live under the extension key ``lex_entra_identity``. The OAuth client (client id, client secret, tenant, delegated scopes) lives in TYPO3 system configuration, described in :ref:`overview-entra-app`.

Booleans below are ``1`` or ``0``. Defaults are the values shipped in ``ext_conf_template.txt``. A site that has never saved the form still gets these defaults from the code when a key is missing.

Changing a setting takes effect after the TYPO3 caches that hold extension configuration are flushed. A directory run already in progress finishes with the values it started with.

.. _settings-backend:

Backend sign-in
===============

.. list-table::
   :header-rows: 1
   :widths: 28 10 62

   * - Setting
     - Default
     - What IT is deciding
   * - ``backend.enable``
     - 1
     - Master switch for the whole backend integration. ``0`` turns Microsoft sign-in off, stops the directory job even when the switches below stay at ``1``. A configuration saved before this key existed is treated as on. The three operating presets keep it at ``1``.
   * - ``backend.enableLogin``
     - 1
     - Register Microsoft sign-in: the login button, the automatic redirect, the logout cooldown. Requires ``backend.enable``. With the master switch on and this one off, the directory job can still run, and the Entra identity field stays on the backend user.
   * - ``backend.disableDefaultLogin``
     - 1
     - Remove the username-and-password provider. Leave this at ``0`` for the whole migration. Turn it on only in :ref:`preset-strict`, after a tested recovery path exists. See :ref:`presets-break-glass`.
   * - ``backend.createUserOnLogin``
     - 0
     - Allow the interactive sign-in to create a local user. The recommended presets leave this off and let the directory job create accounts, because the job sees the whole assignment set and the disable ceilings. From 2.0.0 a valid application role is required before any create.
   * - ``backend.updateUserOnLogin``
     - 1
     - Refresh the linked user after a successful sign-in and when they use **Resynchronize**. Turn off only on a site that wants the directory job to be the only writer.
   * - ``backend.hideUnlinkButtonToNonAdmins``
     - 1
     - Hide **Unlink** from users who are not TYPO3 administrators. Administrators still see it.
   * - ``backend.logoutCooldownInSeconds``
     - 180
     - How long after logout the login page stays on TYPO3 before an automatic redirect to Microsoft. The minimum applied at logout is 10 seconds. Used with :ref:`presets-break-glass`.

Sudo Mode
=========

``backend.sudoMode.strategy`` defaults to ``reauthentication``. Select
``native`` to require TYPO3's native password verification instead. Local and
recovery sessions always keep native verification.
``backend.sudoMode.missingOriginPolicy`` (``native`` by default, or ``refuse``)
decides what happens when a linked account has no recorded Microsoft session
origin; native verification is then used with a logged warning, or refused.
See :ref:`sudo-mode` for
Entra setup, security boundaries and the extension strategy contract.

.. _settings-directory:

Directory synchronization
=========================

All of these keys sit under ``backend.directorySync``. They were introduced in 1.0.0. Version 2.0.0 removed ``defaultGroupUids`` and started treating "no valid application role" as the same class of withdrawal as "no longer assigned".

.. list-table::
   :header-rows: 1
   :widths: 32 12 56

   * - Setting
     - Default
     - What IT is deciding
   * - ``enable``
     - 0
     - Allow the directory command to call Microsoft Graph. ``backend.enable`` must also be ``1``.
   * - ``createMissingUsers``
     - 0
     - Create a local backend user for an assigned Entra user who has no local account yet.
   * - ``updateUsers``
     - 1
     - Update users who are already linked.
   * - ``disableMissingUsers``
     - 0
     - Allow disabling linked users who left the assignment set, and, from 2.0.0, linked users who no longer have a valid role. The sync command also needs ``--disable-missing``.
   * - ``disableUnlinkedUsers``
     - 0
     - Migration-only. Allow disabling local users that were never linked and that are absent from Entra. Also requires ``--disable-unlinked`` and a configured break-glass account.
   * - ``reactivateManagedUsers``
     - 1
     - Re-enable a user that this extension disabled, once they are assigned and enabled in Entra again. Users disabled by hand in TYPO3, with an empty reason, are left disabled.
   * - ``allowEmptyAssignmentSet``
     - 0
     - Permit a run that saw zero assigned users to continue into disable phases. Leave off. An empty Graph answer must not empty the backend.
   * - ``includeGuestUsers``
     - 0
     - Include Entra guest users who are assigned to the application. Leave off unless the organization has decided that guests may edit this TYPO3 site.
   * - ``adminAppRole``
     - ``typo3.admin``
     - Role value that grants the TYPO3 administrator flag.
   * - ``enforceAdminRole``
     - 1
     - Clear the administrator flag when that role is absent. Set to ``0`` during early migration if current TYPO3 administrators do not hold the role yet. A linked break-glass account is still updated when this is on.
   * - ``appRolePrefix``
     - ``typo3.``
     - Only roles beginning with this prefix are read. The same prefix must be used when the roles are created in Entra.
   * - ``defaultUserLanguage``
     - ``default``
     - Backend language of a user the extension creates.
   * - ``maximumDisablePercentage``
     - 25
     - Ceiling, in percent, for one disable phase. Above it, that phase disables nobody. Range 0 to 100.
   * - ``maximumDisableCount``
     - 50
     - Ceiling, in accounts, for one disable phase. Both ceilings must pass.
   * - ``protectedUserUids``
     - empty
     - Comma-separated backend user uids that this job must not disable. Use for the break-glass account.
   * - ``protectedUsernames``
     - empty
     - Comma-separated usernames with the same protection. Any username that starts with ``_cli_`` is protected as well, so command-line accounts stay available.
   * - ``notificationRecipients``
     - empty
     - Comma-separated mail addresses that receive the run report.
   * - ``notifyBackendAdministrators``
     - 1
     - Also mail every enabled TYPO3 administrator.
   * - ``notifyOnEveryRun``
     - 0
     - Mail even when the run disabled nobody and reported no issue. The command flag ``--notify`` does the same for one run.

Removed in 2.0.0: ``defaultGroupUids``. In 1.0.0 this comma-separated list of backend group uids was applied when no mapped role matched.

.. _settings-commands:

Commands IT actually runs
=========================

Directory job, since 1.0.0:

.. code-block:: bash

   # Audit. Writes a report, does not change accounts.
   typo3 lex-entra-identity:sync-backend-users

   # Apply creates and updates. Still does not disable.
   typo3 lex-entra-identity:sync-backend-users --apply

   # Disable linked users who left Entra. The setting must allow it too.
   typo3 lex-entra-identity:sync-backend-users --apply --disable-missing

   # One-time migration tool. Setting, flag, and a break-glass account.
   typo3 lex-entra-identity:sync-backend-users --apply --disable-unlinked

