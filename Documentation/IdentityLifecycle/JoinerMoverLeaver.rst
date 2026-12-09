.. _lex-identitylifecycle-joinermoverleaver:

Joiner–mover–leaver scenarios
=============================

**Joiner:** assign a pilot employee to a mapped role; audit; enable scheduled creation and apply, or use approved JIT provisioning. Verify their local permissions and initial sign-in.

**Mover:** change application roles, then synchronize. Verify that obsolete managed permissions are removed and new ones granted; local groups outside the mapping remain. Review administrator changes independently.

**Leaver:** remove the assignment or relevant role, audit, and run the approved missing-account disable phase. If the Entra account is disabled, review the separate update path. Record the observed time of detection and local change. Do not infer that a session was revoked simply because the account was updated.

**Return:** restore the authorized role and active identity; verify the eligible integration-disabled account is reactivated without losing its original UID.

..  include:: /_Includes/Premium/sessions.rst.txt
