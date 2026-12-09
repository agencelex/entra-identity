.. _lex-faq-authentication:

Authentication
==============

Why is a Microsoft-authenticated user refused?
----------------------------------------------

A recognized role and eligible local account or provisioning path are also required.

Can I keep my old TYPO3 UID?
----------------------------

Yes, explicitly link the existing account rather than creating a duplicate.

Will it link by email automatically?
------------------------------------

No. Email and username are not identity-binding keys.

Does logout sign me out of Microsoft 365?
-----------------------------------------

Do not assume global Microsoft logout; TYPO3 and Microsoft sessions differ.

Can I keep local login?
-----------------------

Yes, set disableDefaultLogin=0 explicitly; retain a tested recovery account.

Does bypass-sso=1 bypass authentication?
----------------------------------------

No. It suppresses automatic redirection, not authentication or a removed local provider.
