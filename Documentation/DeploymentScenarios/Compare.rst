.. _lex-deploymentscenarios-compare:

Compare deployment configurations
=================================

..  list-table::
    :header-rows: 1

    * - Setting (backend.* unless noted)
      - Observe
      - Progressive
      - Automated lifecycle
    * - enable / enableLogin
      - 1 / 1
      - 1 / 1
      - 1 / 1
    * - disableDefaultLogin
      - 0
      - 0
      - 0 until verified recovery
    * - createUserOnLogin
      - 0
      - 0
      - 0 (or JIT)
    * - updateUserOnLogin
      - 0 initially
      - 1
      - 1
    * - directorySync.enable
      - 1 for audit
      - 1
      - 1
    * - directorySync.createMissingUsers
      - 0
      - 0, then 1
      - 1
    * - directorySync.updateUsers
      - 1 (audit)
      - 1
      - 1
    * - directorySync.disableMissingUsers
      - 0
      - 0
      - 1 after approval
    * - directorySync.disableUnlinkedUsers
      - 0
      - 0
      - 0
    * - directorySync.reactivateManagedUsers
      - 1
      - 1
      - 1
    * - directorySync.allowEmptyAssignmentSet
      - 0
      - 0
      - 0
    * - directorySync.includeGuestUsers
      - 0
      - 0 unless approved
      - 0 unless approved
    * - directorySync.enforceAdminRole
      - 0
      - 0 until mapped
      - 1 after review
    * - Command flags
      - none
      - --apply
      - --apply --disable-missing


For an audit of the proposed managed-user disable phase, set disableMissingUsers=1 and pass --disable-missing without --apply; otherwise candidates are reported as warnings rather than projected disables. Observe means the directory command does not write accounts; explicit linking and interactive actions can still change accounts. During any apply with updates enabled, the separately handled explicitly disabled Entra identity may be disabled without the missing-user flag. Review this in every stage. Set recovery identifiers and review thresholds before permitting writes. JIT and cutover are separate procedures.

..  include:: /_Includes/Premium/sessions.rst.txt
