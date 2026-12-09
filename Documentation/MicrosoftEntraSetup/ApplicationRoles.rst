.. _lex-microsoftentrasetup-applicationroles:

6. Define application roles
===========================

#. Open the app registration and select **App roles > Create app role**.
#. Create the first role with **Display name** ``TYPO3 Editor``, **Allowed member types** ``Users/Groups``, **Value** ``typo3.editor``, and a description explaining its editorial scope. Enable the role and save it.
#. Create a separate administrative role only if needed: display name ``TYPO3 Administrator``, member type Users/Groups, value ``typo3.admin``, description explaining its full TYPO3 administrator privilege, enabled. Restrict assignment to authorized administrators.
#. Add other editorial roles such as ``typo3.news`` only when corresponding TYPO3 groups and permissions have been designed. Use the configured ``backend.directorySync.appRolePrefix`` (default ``typo3.``) and exact role **Value**, not display name or GUID.
#. In TYPO3, map ordinary roles to backend groups as described in :ref:`lex-configuration-rolemapping`. The configured admin role is special and does not need a group map row.

Application roles are not Microsoft Entra tenant administrator roles. Never grant tenant administration merely to make someone a TYPO3 editor. Default Access without a recognized mapped or administrator role is insufficient for ordinary access.

Microsoft reference: `Add app roles to an application <https://learn.microsoft.com/en-us/entra/identity-platform/howto-add-app-roles-in-apps>`__.
