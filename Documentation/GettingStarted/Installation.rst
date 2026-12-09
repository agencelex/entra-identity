.. _lex-gettingstarted-installation:

Installation
============

For a TYPO3 Composer project, install the package from the configured Composer repository (Packagist for public releases):

..  code-block:: bash

    composer require agencelex/entra-identity:^2.0
    vendor/bin/typo3 extension:setup
    vendor/bin/typo3 cache:flush

Composer is the recommended and documented installation path. TER availability does not imply a standalone legacy installation is qualified: the archive does not bundle its Composer dependencies. Do not assume that enabling it in Extension Manager alone makes the OAuth, JWT and other libraries available.

For a local development package, configure a Composer path repository pointing to the extracted package before requiring it. This release uses fresh extension keys and schema; no upgrade wizard from the historical package is provided. Migrating an existing TYPO3 backend population is covered in :ref:`lex-deploymentscenarios-index`.

Check extension configuration and the database schema. Explicitly set ``backend.disableDefaultLogin`` to ``0`` before testing sign-in. Continue with :ref:`lex-microsoftentrasetup-index`.
