.. _lex-userguide-linking:

Link, resynchronize or unlink an account
========================================

If your organization asks you to retain an existing TYPO3 user, first sign in to that account through the available method. Open **User settings > Microsoft Entra** and choose **Connect with Microsoft Entra**. Confirm the correct organizational account in the Microsoft window. The linked identity and sync status appear in the user settings when the operation succeeds.

Use **Resynchronize / Change account** as provided by your configuration. Check the selected account and follow IT guidance; never try to link another person's identity. If a collision or role error is shown, contact your administrator instead of creating a duplicate user.

**Unlink my Microsoft Entra account** is normally hidden for non-admin users. Unlinking removes the identity association, not the TYPO3 user. It may affect your ability to sign in; do not unlink unless your administrator has confirmed the remaining access method. See :ref:`lex-identitylifecycle-identitylinking`.
