.. _lex-configuration-connection:

Connection settings
===================

The extension reads the OAuth client configuration from TYPO3's extension configuration. In a Composer-based project, use ``config/system/additional.php`` to inject environment-specific credentials after the normal system configuration has loaded. Keep the existing extension configuration and merge only the necessary keys.

..  code-block:: php

    // In config/system/additional.php (inside the existing PHP file).
    $options = &$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']
        ['lex_entra_identity']['backend']['oauth2ClientProvider']['options'];
    $options['clientId'] = (string)getenv('LEX_ENTRA_CLIENT_ID');
    $options['clientSecret'] = (string)getenv('LEX_ENTRA_CLIENT_SECRET');
    $options['tenant'] = (string)getenv('LEX_ENTRA_TENANT_ID');
    $options['scopes'] = ['openid', 'profile', 'email', 'User.Read'];
    $options['urlAPI'] = 'https://graph.microsoft.com/v1.0/';
    $options['defaultEndPointVersion'] = '2.0';
    unset($options);
    $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']
        ['lex_entra_identity']['backend']['disableDefaultLogin'] = 0;

Set these example environment variable names in your deployment system for both the web process and CLI user. They are a recommended convention, not variables read automatically by the extension. Confirm that IDs are valid lower-case UUIDs and that all credentials and scopes are non-empty. Never echo the secret while checking it. Leave provider defaults unchanged unless a reviewed integration requires customization. Set ``backend.disableDefaultLogin`` explicitly to ``0`` in the extension configuration for initial deployment.

The extension form contains behavior settings; the secret belongs in protected deployment configuration. Reload caches and start a new session when changing authentication settings. See :ref:`lex-microsoftentrasetup-configurationvalues`.
