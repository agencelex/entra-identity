.. _lex-sudomode-userexperience:

Verify sensitive operations
===========================

When TYPO3 opens its Sudo dialog in the backend, choose **Verify with Microsoft**.
Complete the identity verification in the popup. On success the native form
submits a short-lived opaque proof, and TYPO3 itself issues its access grant and
replays the requested action. TYPO3 controls the lifetime and scope of that grant.
Allow popups for the backend if the browser blocks the window. While waiting,
use **Cancel verification** to abandon the attempt and enable a retry. If
the window appears closed or inaccessible, TYPO3 displays a message: continue
in the Microsoft window if it is still open; otherwise cancel and try again.
An abandoned client-side wait does not immediately delete the server challenge.
The waiting phase times out after five minutes. If Microsoft is unavailable
or proof validation fails, no Microsoft grant is issued for that attempt.
If the session expires, the identity is unlinked or its recognized roles have
changed since sign-in, sign in again. Native Install Tool verification remains
available only as permitted by TYPO3.

..  include:: /_Includes/Premium/sudo.rst.txt
