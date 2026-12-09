.. _lex-deploymentscenarios-automatedlifecycle:

Automated account lifecycle
===========================

Enable directory sync, creation, updates and reactivation according to policy; use the comparison table for exact settings. Keep empty assignments and unlinked disabling off. Review guest inclusion, admin enforcement and thresholds. Run a complete audit and obtain approval for account changes. Apply first in QA. For the missing-user disable phase enable ``disableMissingUsers`` and run ``--apply --disable-missing``. Schedule only the approved command and monitor its audit status. Verify a leaver, a returning identity and protected recovery user. Keep native login unless a tested out-of-band recovery plan permits removing it.

..  include:: /_Includes/Premium/sessions.rst.txt
