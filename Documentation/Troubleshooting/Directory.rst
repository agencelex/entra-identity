.. _lex-troubleshooting-directory:

Directory and profile synchronization issues
============================================

**Interactive sign-in works, but the directory job fails:** verify master/directory switches, application (not delegated) permissions, admin consent, tenant and secret in CLI environment. Confirm app role definitions and service principal assignments.

**No users or incomplete Graph response:** check assignment scope, group direct membership, Graph access and required selected user properties. Keep empty-set protection enabled (allowEmptyAssignmentSet=0); do not enable empty sets to make an error disappear.

**Expected user skipped:** inspect report for invalid role, disabled identity, guest exclusion, collision or creation/update setting. Directly assigned groups are expanded, nested groups are not. Resolve existing account links before creating new accounts.

**Disable phase blocked:** review errors, actual population, both limits and requested flags. Do not simply increase limits. Explicitly disabled Entra accounts can be handled in the update path even without a missing-user flag.

**No photo:** check Microsoft photo availability, delegated/app permission, valid image type and limits, FAL storage and logs. A null photo result can remove the local avatar; a delegated transport/provider failure can also yield null. See :ref:`lex-security-operationalsafeguards`.

**No mail:** verify recipients, valid sender, transport and issue/notify conditions. Inspect the audit row even if the CLI exits with code 0.

**Another run active:** check the scheduler and locking provider; do not start overlapping writes. See :ref:`lex-operations-reports`.
