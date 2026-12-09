.. _lex-reference-cli:

CLI reference
=============

Command: ``lex-entra-identity:sync-backend-users``. Invoke using the TYPO3 CLI in a Composer installation. The extension must have backend integration and directory sync enabled. Interactive sign-in is not required.

..  code-block:: bash

    vendor/bin/typo3 lex-entra-identity:sync-backend-users [options]

..  list-table::
    :header-rows: 1

    * - Option
      - Default
      - Effect
    * - (no flag)
      - Audit
      - No account/photo changes. Audit row and possible notifications.
    * - ``--apply``
      - Off
      - Apply enabled account operations, including explicit disabled-user handling.
    * - ``--disable-missing``
      - Off
      - Preview missing/invalid-role disables in audit when setting allows; apply writes them.
    * - ``--disable-unlinked``
      - Off
      - Migration-only; setting and configured protected identifiers required. Audit projects disables; apply writes them.
    * - ``--notify``
      - Off
      - Force report email subject to mail configuration and recipients.
    * - ``--help``
      - Symfony CLI
      - Display actual command syntax.


The CLI returns success (0) when the result has no errors and failure (1) when errors are present. Warnings, blocked disable phases and notification/persistence warnings can still return success. Inspect the reported status, mode, counts, warnings and errors. In audit, counts can describe intended changes. This command is not Premium's dedicated authorization reconciliation command.

See :ref:`lex-operations-synchronization` and :ref:`lex-deploymentscenarios-cutover` before using write flags.
