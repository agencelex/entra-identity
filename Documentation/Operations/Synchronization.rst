.. _lex-operations-synchronization:

Run and schedule synchronization
================================

Enable the master and directory switches and validate application permissions. From the TYPO3 project root run:

..  code-block:: bash

    vendor/bin/typo3 lex-entra-identity:sync-backend-users --help
    vendor/bin/typo3 lex-entra-identity:sync-backend-users

The second command runs in audit mode. It predicts account changes without writing accounts or photos; it does write an audit record and may send email. Review errors, warnings and the account population. After approval:

..  code-block:: bash

    vendor/bin/typo3 lex-entra-identity:sync-backend-users --apply

..  warning::
    Apply is not non-destructive. An eligible linked account explicitly disabled in Entra can be disabled by the update path even without --disable-missing. This path is outside the missing-user mass-disable ceilings. Previously integration-disabled accounts may be reactivated.

To preview the missing/unauthorized account disable phase, enable ``backend.directorySync.disableMissingUsers`` and run the command with ``--disable-missing`` but without ``--apply``. Review the projected count and warnings. To apply that phase, use both ``--apply --disable-missing``. Unlinked disabling is a separate one-time migration step.

Use the project's CLI scheduler (cron, systemd timer or TYPO3 Scheduler's available console-command integration) to run the approved command under the same application environment and secrets as the web process. The archive provides a console command, not a dedicated scheduler task. Example cadence only, not a product default:

..  code-block:: cron

    15 2 * * * cd /srv/typo3 && vendor/bin/typo3 lex-entra-identity:sync-backend-users >> /var/log/typo3-entra-sync.log 2>&1

Adapt paths, log rotation, PHP executable and service identity. Initially schedule audit only. A lock prevents concurrent directory runs; verify lock backend semantics on multi-node installations. Monitor the last successful complete run, not just scheduler execution. See :ref:`lex-reference-cli`.

..  include:: /_Includes/Premium/sessions.rst.txt
