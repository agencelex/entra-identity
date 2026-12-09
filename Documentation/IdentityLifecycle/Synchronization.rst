.. _lex-identitylifecycle-synchronization:

Profile and permission synchronization
======================================

On eligible account updates, the extension can refresh display name, email, profile picture, last-seen roles and managed TYPO3 groups. The admin flag follows the configured admin role and enforcement setting, subject to protected-account safeguards. Unmanaged groups stay under TYPO3 control. An existing username is retained; the default language setting applies to new accounts.

The directory job reads direct app assignments and direct members of assigned groups. It does not recursively expand nested groups. Directory guest inclusion is controlled by ``includeGuestUsers``. Review what identity populations can sign in separately through enterprise application and Conditional Access policies.

Photos are processed through the sanitizer before storage. JPEG and PNG are accepted, with byte, dimension and pixel limits; valid images are re-encoded. Invalid image content is rejected. See :ref:`lex-security-privacy` for storage and data handling.

Run a read-only audit of account/photo changes before any bulk apply. An audit still writes a report and may send notifications.

..  include:: /_Includes/Premium/sessions.rst.txt
