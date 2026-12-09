.. _lex-configuration-backendauthentication:

Backend authentication
======================

Set ``backend.enable=1`` and ``backend.enableLogin=1`` to register the Microsoft sign-in provider. With the master switch enabled but login disabled, the directory command can still run when its own switch is enabled. Login automatically redirects the backend login route to Microsoft except during the logout cooldown, explicit bypass or an authentication fallback.

Keep ``backend.disableDefaultLogin=0`` during rollout. ``/typo3/login?bypass-sso=1`` is the standard entry point example; adapt it for your backend path. The bypass prevents automatic redirection, not removal of authentication requirements. If the native provider has been removed it does not restore that provider.

Use ``backend.createUserOnLogin`` for just-in-time creation only after validating role eligibility. ``backend.updateUserOnLogin`` controls account updates after sign-in. Explicit linking and resynchronization are covered in :ref:`lex-userguide-index`. For Sudo policy settings see :ref:`lex-sudomode-index`.
