.. _lex-gettingstarted-installation:

Installation
============

For a TYPO3 Composer project, install the package from the configured Composer repository (Packagist for public releases):

..  code-block:: bash

    composer require agencelex/entra-identity:^2.0
    vendor/bin/typo3 extension:setup
    vendor/bin/typo3 cache:flush

For a TER-based installation, install the extension using the TYPO3 extension workflow and ensure its PHP dependencies are available. Composer is the recommended and documented installation path; do not assume a standalone ZIP includes vendor dependencies.

For a local development package, configure a Composer path repository pointing to the extracted package before requiring it. This release uses fresh extension keys and schema; no upgrade wizard from the historical package is provided. Migrating an existing TYPO3 backend population is covered in :ref:`lex-deploymentscenarios-index`.

Check extension configuration and the database schema. Explicitly set ``backend.disableDefaultLogin`` to ``0`` before testing sign-in. Continue with :ref:`lex-microsoftentrasetup-index`.
