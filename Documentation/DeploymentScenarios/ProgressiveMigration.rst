.. _lex-deploymentscenarios-progressivemigration:

Progressive migration
=====================

Keep local login enabled. Ask existing editors to sign in locally and explicitly link their Microsoft account; use the local bypass if necessary. Do not auto-match users by email. Keep both missing/unlinked disable settings off. Set on-login updates and scheduled updates only after verifying mapped roles. Leave admin enforcement off until ordinary administrators have the correct role; use dedicated protected recovery accounts.

Audit before enabling creation of new accounts. Apply in QA, reviewing explicit Entra-disabled accounts as well as role updates. Schedule the approved audit or apply on an operational cadence; do not use the unlinked disable flag. Rehearse recovery and monitor results before progressing. This migrates an existing TYPO3 account population, not a legacy extension schema.

..  include:: /_Includes/Premium/sessions.rst.txt
