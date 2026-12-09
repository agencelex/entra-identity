.. _lex-deploymentscenarios-observe:

Observe and audit
=================

Configure the application, credentials and role map. Keep native login, JIT and both missing/unlinked disable settings off; keep on-login updates off initially. Enable directory sync only for an audit. Run the command with no flags and review the complete assignment set, expected groups, account collisions, guest policy and warnings. Explicit linking changes the identity association, so do it only for approved pilot users. Do not enable writes until results are accepted. See :ref:`lex-operations-synchronization` and :ref:`lex-deploymentscenarios-compare`.
