.. _lex-reference-settings:

Configuration reference
=======================

Settings are stored under ``$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['lex_entra_identity']``. The following defaults are from ``ext_conf_template.txt``; explicit stored settings are preferred. The backend and directory setting fallbacks match the template defaults below except ``backend.disableDefaultLogin`` (true in code). Missing provider class falls back to the Azure base class; the provider options are passed through and scopes are required, not supplied by the settings accessor. Treat booleans as 0/1 and flush caches after changes.

Backend authentication
----------------------

..  list-table::
    :header-rows: 1

    * - Setting
      - Template default
      - Type
      - Behavior
    * - ``backend.enable``
      - ``1``
      - Boolean
      - Master switch; disabling stops interactive integration and directory synchronization.
    * - ``backend.enableLogin``
      - ``1``
      - Boolean
      - Register Microsoft backend sign-in and automatic redirection; independent of directory sync when the master switch is on.
    * - ``backend.disableDefaultLogin``
      - ``0``
      - Boolean
      - Remove native username/password provider when enabled. Code fallback when absent is true: explicitly set 0 initially. Bypass URL does not restore provider.
    * - ``backend.createUserOnLogin``
      - ``0``
      - Boolean
      - Allow role-eligible new user creation on login; no email-based auto-link.
    * - ``backend.updateUserOnLogin``
      - ``1``
      - Boolean
      - Refresh linked account data on login, with applicable authorization checks.
    * - ``backend.hideUnlinkButtonToNonAdmins``
      - ``true``
      - Boolean
      - Hide unlink for non-admin users and deny their unlink AJAX request when enabled.
    * - ``backend.logoutCooldownInSeconds``
      - ``180``
      - Integer seconds
      - Suppress automatic redirect after logout; minimum applied at logout is 10 seconds.


Sudo Mode
---------

..  list-table::
    :header-rows: 1

    * - Setting
      - Template default
      - Type
      - Behavior
    * - ``backend.sudoMode.strategy``
      - ``reauthentication``
      - Enum
      - reauthentication or native; native means TYPO3 verification, not bypass.
    * - ``backend.sudoMode.missingOriginPolicy``
      - ``native``
      - Enum
      - native logs warning and allows core verification for applicable linked account with missing origin; refuse denies. Unknown value treated as refuse.


Directory synchronization
-------------------------

..  list-table::
    :header-rows: 1

    * - Setting
      - Template default
      - Type
      - Behavior
    * - ``backend.directorySync.enable``
      - ``0``
      - Boolean
      - Enable the directory job when master backend integration is on.
    * - ``backend.directorySync.createMissingUsers``
      - ``0``
      - Boolean
      - Allow creation of assigned, active, role-eligible users without a local conflict.
    * - ``backend.directorySync.updateUsers``
      - ``1``
      - Boolean
      - Allow linked-user updates, including explicit Entra-disabled account handling and reactivation when applicable.
    * - ``backend.directorySync.disableMissingUsers``
      - ``0``
      - Boolean
      - Permit missing-assignment / invalid-role disabling; also requires apply and disable-missing CLI flags.
    * - ``backend.directorySync.disableUnlinkedUsers``
      - ``0``
      - Boolean
      - Migration only; requires disable-unlinked flag and configured protected account identifiers. In audit it projects disables; apply is required to write them. Keep off normally.
    * - ``backend.directorySync.reactivateManagedUsers``
      - ``1``
      - Boolean
      - Reactivate eligible accounts previously disabled by the integration; manual disables with no integration reason remain.
    * - ``backend.directorySync.allowEmptyAssignmentSet``
      - ``0``
      - Boolean
      - Allow empty snapshot. Dangerous if zero assignments are unexpected; leave disabled normally.
    * - ``backend.directorySync.includeGuestUsers``
      - ``0``
      - Boolean
      - Include guest users in directory population; not a universal sign-in restriction.
    * - ``backend.directorySync.adminAppRole``
      - ``typo3.admin``
      - String
      - Role value granting the TYPO3 administrator bit; must pass prefix extraction.
    * - ``backend.directorySync.enforceAdminRole``
      - ``1``
      - Boolean
      - Remove admin bit if the role is absent on applicable updates, subject to protected-account safeguards.
    * - ``backend.directorySync.appRolePrefix``
      - ``typo3.``
      - String
      - Prefix for recognized AppRole values.
    * - ``backend.directorySync.defaultUserLanguage``
      - ``default``
      - String
      - Backend language for new users.
    * - ``backend.directorySync.maximumDisablePercentage``
      - ``25``
      - Number, clamped 0–100
      - Percentage ceiling for applicable missing/invalid/unlinked disable phases.
    * - ``backend.directorySync.maximumDisableCount``
      - ``50``
      - Integer, minimum 0
      - Count ceiling for applicable disable phases. Both limits must pass.
    * - ``backend.directorySync.protectedUserUids``
      - ``(empty)``
      - CSV of positive UIDs
      - Protect selected accounts from synchronization disable and privilege removal.
    * - ``backend.directorySync.protectedUsernames``
      - ``(empty)``
      - CSV of usernames
      - Case-normalized protection; _cli_ prefix is automatically protected.
    * - ``backend.directorySync.notificationRecipients``
      - ``(empty)``
      - CSV of emails
      - Valid configured recipients receive reports under the notification policy.
    * - ``backend.directorySync.notifyBackendAdministrators``
      - ``1``
      - Boolean
      - Include enabled backend administrators in report recipients.
    * - ``backend.directorySync.notifyOnEveryRun``
      - ``0``
      - Boolean
      - Notify on every run; otherwise issues/disables or explicit notify flag trigger mail.


OAuth client
------------

..  list-table::
    :header-rows: 1

    * - Setting
      - Template default
      - Type
      - Behavior
    * - ``backend.oauth2ClientProvider.class``
      - ``TheNetworg\\OAuth2\\Client\\Provider\\Azure\\Azure``
      - Class string (template)
      - The template string is not the actual base class. The resolver accepts an existing subclass of ``TheNetworg\OAuth2\Client\Provider\Azure``; otherwise it returns that base class. Leave the default unless a reviewed subclass is required.
    * - ``backend.oauth2ClientProvider.options.urlAPI``
      - ``https://graph.microsoft.com/v1.0/``
      - URL
      - Graph API base used by provider. Keep public-cloud default for documented integration.
    * - ``backend.oauth2ClientProvider.options.defaultEndPointVersion``
      - ``2.0``
      - String
      - The provider receives the options array unchanged. The separate accessor reads defaultEndpointVersion (different capitalization) and falls back to the provider's v2.0 constant. Preserve the template option spelling when configuring the provider.
    * - ``backend.oauth2ClientProvider.options.scopes``
      - ``openid, profile, email, User.Read``
      - Array of strings
      - Delegated scopes. Array indices 0–3 in template. Application token uses separate .default scope.


Deployment-only and advanced keys
---------------------------------

..  list-table::
    :header-rows: 1

    * - Key
      - Default / requirement
      - Purpose
    * - ``backend.oauth2ClientProvider.options.clientId``
      - Required
      - Application (client) UUID.
    * - ``backend.oauth2ClientProvider.options.clientSecret``
      - Required
      - Secret Value, not Secret ID.
    * - ``backend.oauth2ClientProvider.options.tenant``
      - Required
      - Directory tenant UUID.
    * - ``backend.oauth2ClientProvider.options.urlAuthorize`` / ``urlAccessToken`` / ``urlResourceOwnerDetails``
      - Provider defaults
      - Optional custom provider URLs; do not change for normal Microsoft public-cloud setup.
    * - ``backend.oauth2ClientProvider.collaborators``
      - Empty array
      - Provider collaborators; developer-only integration.
    * - ``imageStorageBackendIdentifier``
      - ``1:/user_upload/lex_entra_identity``
      - FAL storage UID and folder path; access controls remain a deployment responsibility.
    * - ``view.templateRootPaths`` / ``partialRootPaths`` / ``layoutRootPaths``
      - Empty override arrays
      - Advanced backend login Fluid view customizations.
    * - ``view.template``
      - MicrosoftEntraLogin
      - Override login template only after compatibility and security review.


See :ref:`lex-configuration-connection` for credentials, :ref:`lex-configuration-directorysynchronization` for operational choices, and :ref:`lex-sudomode-configuration` for Sudo. Premium policy settings are documented separately.
