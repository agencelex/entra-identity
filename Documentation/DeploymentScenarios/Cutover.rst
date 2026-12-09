.. _lex-deploymentscenarios-cutover:

One-time cutover of unlinked accounts
=====================================

..  warning::
    This procedure can disable unlinked local accounts. It is migration-only, not a recurring schedule.

Before cutover, back up the database and review a current account inventory. Link accounts that must remain managed; identify protected UID(s) or username(s), test recovery, and confirm the complete Entra population. The cutover targets unlinked accounts absent from the assignment set by username/email; matching local accounts are retained for explicit linking.

Enable ``backend.directorySync.disableUnlinkedUsers``. Run an audit with ``--disable-unlinked`` (without ``--apply``), inspect the planned changes and review safeguards. The disabled counter includes projected changes from the unlinked phase, even for an audit; no account is written without ``--apply``. The configuration guard requires at least one protected UID or username. Confirm that the identifiers refer to real recovery accounts and test their native sign-in independently before authorizing cutover. Only after approval:

..  code-block:: bash

    vendor/bin/typo3 lex-entra-identity:sync-backend-users --apply --disable-unlinked

If a threshold blocks the phase, investigate the population before considering a deliberate change. Restore thresholds and set ``disableUnlinkedUsers=0`` immediately afterwards. Never leave this flag in a recurring job. Review account status and recovery; restore from the approved backup if rollback requires restoring local data.
