.. _lex-gettingstarted-installation:

Installation
============

For a TYPO3 Composer project, install the package from the configured Composer repository (Packagist for public releases):

..  code-block:: bash

    composer require agencelex/entra-identity:^2.0
    vendor/bin/typo3 extension:setup
    vendor/bin/typo3 cache:flush

Use Composer to install the extension and resolve its OAuth, JWT and other PHP dependencies automatically. The TER archive does not bundle these libraries; a non-Composer installation requires separate dependency management and validation. The steps in this guide apply to Composer-based TYPO3 projects.

For a local development package, configure a Composer path repository pointing to the extracted package before requiring it. For an existing TYPO3 installation, follow :ref:`lex-deploymentscenarios-index` to introduce Entra-managed identities progressively while preserving existing backend accounts. The initial Community release uses its own extension key and database schema; migration from earlier private packages is outside this installation procedure.

Confirm the extension configuration and database schema. Explicitly set ``backend.disableDefaultLogin`` to ``0`` before testing sign-in. Continue with :ref:`lex-microsoftentrasetup-index`.
