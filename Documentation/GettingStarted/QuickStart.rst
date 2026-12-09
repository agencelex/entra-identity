.. _lex-gettingstarted-quickstart:

Quick start
===========

#. Install the extension and update the database schema.
#. Keep ``backend.disableDefaultLogin=0``, ``backend.createUserOnLogin=0`` and ``backend.directorySync.enable=0``. Set ``backend.enable=1`` and ``backend.enableLogin=1`` when the app credentials are available.
#. Create the app registration and collect the identifiers. Follow the callback discovery process, add roles and assign a pilot editor and administrator. See :ref:`lex-microsoftentrasetup-index`.
#. Configure credentials and a root-level role mapping. Verify the group permissions locally first. See :ref:`lex-configuration-index`.
#. Sign in locally using the bypass URL; open user settings and explicitly link your pilot account. Sign out, then sign in with Microsoft in a fresh browser session.
#. Verify permitted and denied users, mapped groups, recovery login and Sudo Mode. Keep a separate recovery session available while testing.
#. If directory synchronization is required, grant the application permissions and enable the directory job. Run it without flags first; review the report before applying changes.

Do not skip the full Entra setup guide: a wrong client secret, redirect URI, role value or permission type can prevent the integration from working.

..  include:: /_Includes/Premium/upgrade.rst.txt
