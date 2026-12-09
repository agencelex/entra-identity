.. _lex-configuration-notifications:

Synchronization notifications
=============================

Configure TYPO3's mail transport and a valid ``MAIL.defaultMailFromAddress``. Set ``backend.directorySync.notificationRecipients`` to a comma-separated list of approved operational email addresses. The default also notifies enabled backend administrators. Turn that option off if recipients must be restricted, and define an explicit operations address.

Normally the command sends mail when it detects issues or disabled accounts. Set ``notifyOnEveryRun`` or pass ``--notify`` for a report on every run. Audit mode can also send mail; use a test recipient list in QA. Synchronization email subjects and report bodies use French in this release. Reports may include usernames, identifiers, counts and errors: handle them as operational personal data. Mail delivery errors are logged and may produce a warning rather than a failed CLI exit status. Always monitor the stored run status and application logs as well.
