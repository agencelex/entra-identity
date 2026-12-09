.. _lex-sudomode-userexperience:

Verify sensitive operations
===========================

When TYPO3 opens its Sudo dialog in the backend, choose **Verify with Microsoft**.
Complete the identity verification in the popup. On success the native form
submits a short-lived opaque proof, and TYPO3 itself issues its access grant and
replays the requested action. TYPO3 controls the lifetime and scope of that grant.
Allow popups for the backend if the browser blocks the window. If Microsoft is
unavailable, the user cancels or a proof fails, no Microsoft grant is issued.
If the session expires, the identity is unlinked or its recognized roles have
changed since sign-in, sign in again. Native Install Tool verification remains
available only as permitted by TYPO3.

..  include:: /_Includes/Premium/sudo.rst.txt
