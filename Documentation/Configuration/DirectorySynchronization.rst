.. _lex-configuration-directorysynchronization:

Directory synchronization
=========================

Enable ``backend.directorySync.enable`` only after the application permissions are granted. Enable account creation, updates and reactivation deliberately. Leave ``allowEmptyAssignmentSet`` and ``disableUnlinkedUsers`` off for normal operation. Restrict guests unless explicitly in scope. Protect recovery accounts, define notification recipients and review the disable thresholds.

Use :ref:`lex-operations-synchronization` to run an audit and inspect warnings. Do not treat an audit as approval to apply; review user matches, role maps and disabled-account outcomes. The setting ``disableMissingUsers`` alone does not request the missing-user disable phase: the command also needs ``--disable-missing`` with ``--apply``. Explicitly disabled Entra identities have a separate update path; review the warning in the operations guide.

..  include:: /_Includes/Premium/sessions.rst.txt
