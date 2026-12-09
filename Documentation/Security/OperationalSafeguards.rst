.. _lex-security-operationalsafeguards:

Operational safeguards
======================

The directory command requires a complete assignment snapshot. Pagination and incomplete records must be handled before relying on missing users. If the snapshot is empty and empty sets are not explicitly allowed, the job reports an error and modifies no local accounts. If individual user synchronization fails, later destructive phases are skipped; earlier successful writes are not necessarily rolled back. A warning for a refused role or collision is not the same as a fatal snapshot error. A complete snapshot may still contain users whose data or roles require review.

Missing-assignment and invalid-role candidates are combined into one managed-user phase. Its count ceiling and percentage of the managed population must both pass. The unlinked-account phase has its own count ceiling and percentage of the complete local backend user population (managed plus unlinked). Review the proposed population before applying. Explicitly disabled Entra accounts on the normal linked-user update path are outside those phase limits. Protected accounts are not disabled by synchronization and their existing admin status and groups are preserved by the role synchronization path.

Audit mode changes no backend user accounts or profile photos, but can write audit records and send mail. Concurrent directory commands use TYPO3 locking. Check the lock provider in a clustered deployment. Account changes are applied individually; a run is not a single transaction across all users. Monitor both command status and the run record, and keep tested backups.

Photo ingestion uses byte and dimension limits, MIME/header checks and GD re-encoding. The maximum raw size is 5 MiB, maximum dimension 2048 pixels and pixel limit 2048 × 2048. Only JPEG and PNG are accepted; re-encoding strips metadata and appended data. Invalid input is rejected and the current local photo is retained. **Photo availability:** a null result is interpreted as photo absence and can remove the local avatar. Scheduled application synchronization treats HTTP 404 as absence and reports other thrown errors. Delegated retrieval also returns null for caught transport or identity-provider errors, so a temporary retrieval failure can remove a local avatar. If local photo retention is an operational requirement, include these cases in deployment validation. Review storage access controls separately.

..  list-table::
    :header-rows: 1

    * - Event
      - Expected control / residual risk
    * - Graph incomplete or unavailable
      - Do not interpret an incomplete snapshot as a withdrawal; inspect errors and the last good run.
    * - Empty assignments
      - Blocked by default; enabling empty sets requires explicit review.
    * - Unexpected mass withdrawal
      - Count and percentage ceilings for applicable missing/invalid/unlinked phases.
    * - Account explicitly disabled
      - Separate update path, not bounded by missing-user ceilings.
    * - Identity collision
      - No automatic linking by email/username; investigate the conflict.
    * - Concurrent directory run
      - Lock prevents a second active synchronization using the configured locking backend.
    * - Recovery user
      - Protected against directory disabling and role synchronization privilege removal; test native access separately.


..  include:: /_Includes/Premium/sessions.rst.txt
