.. _lex-operations-reports:

Reports, notifications and monitoring
=====================================

Inspect the command summary and root-level synchronization audit records in ``tx_lexentraidentity_be_sync_run``. The status is success, warning or failed; details include mode, counts, warnings, errors and affected identifiers. Audit counters can describe proposed changes rather than persisted changes. A warning can indicate a blocked disable phase even when the CLI exits successfully.

Track time of last complete successful audit/apply, unusual population changes, collisions, skipped users, threshold warnings, Graph errors and unexpected admin changes. Configure TYPO3 log forwarding and the notification recipient list. Mail errors and audit persistence failures are logged; monitor the application log if a run record is missing.

Restrict access to run details and mail reports; retain according to organizational policy. The extension does not provide a full compliance dashboard or promise automated retention. See :ref:`lex-security-privacy`.

..  include:: /_Includes/Premium/sessions.rst.txt
