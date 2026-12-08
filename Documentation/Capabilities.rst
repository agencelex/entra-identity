============
Capabilities
============

This is the product as it stands in version 2.0.0. Each capability names the version that introduced it. Settings for all of them are in :doc:`Settings`. Recommended combinations are in :doc:`OperatingPresets`.

.. _capabilities-signin:

Backend sign-in
===============

Introduced in 1.0.0.

Two switches have to be on. ``backend.enable`` is the master switch. ``backend.enableLogin`` is Microsoft sign-in. With both on, the TYPO3 login screen offers **Login with Microsoft Entra**. The person is sent to Microsoft, comes back with an authorization code, and TYPO3 opens a backend session for the local account that is already linked to that Entra identity. Setting the master switch to ``0`` withdraws sign-in, the directory job, together.

If the default TYPO3 login is disabled, the username-and-password provider is removed. If it stays enabled, both methods are on the login screen. Opening the login page while Microsoft login is enabled redirects straight to Microsoft. Two escapes exist:

- After a logout, a cooldown (three minutes by default) shows the TYPO3 login page so the person is not sent back to Microsoft immediately.
- The address ``/typo3/login?bypass-sso=1`` shows the TYPO3 login page on purpose. If Microsoft returns an error, the extension uses that same fallback.

TYPO3 native Sudo Mode remains required for sensitive actions. The former global verification bypass is removed in this candidate. Entra-provisioned accounts with unknown local passwords may be unable to complete these actions; an Entra step-up flow has not been implemented.

A new local account created by the extension receives a random password hash. The Entra password is not copied into TYPO3.

.. _capabilities-link:

Linking an existing account
===========================

Introduced in 1.0.0. Tightened in 2.0.0.

An existing editor keeps their TYPO3 user. They sign in with the method still available to them, open **User settings → Microsoft Entra**, and use **Connect with Microsoft Entra**. The same screen shows synchronization status, **Resynchronize / Change account**, and **Unlink my Microsoft Entra account**.

Unlink is hidden from users who are not TYPO3 administrators when ``hideUnlinkButtonToNonAdmins`` is on, which is the default. Unlink removes the link. It does not delete the TYPO3 user. With the password provider still installed, that person can sign in locally again.

Sign-in does not look for a local user by email or username. Two people can share an address, and the sign-in would not know which uid was intended. The account must already be linked, or creation-on-login must be switched on and the other gates must pass.

In 1.0.0 the directory job could attach a unique username or email match by itself. Version 2.0.0 reports that situation and writes nothing for that user. Linking is an explicit act in user settings.

.. _capabilities-login-provision:

What a sign-in is allowed to write
===================================

Introduced in 1.0.0. The role gate was added in 2.0.0.

Two switches control the login path:

- ``createUserOnLogin`` (default off). A successful Microsoft sign-in may create the local user when no linked user exists.
- ``updateUserOnLogin`` (default on). A successful sign-in refreshes the linked user: name, email, picture, backend groups, and the administrator flag.

From 2.0.0 both actions run only after the application-role gate in :ref:`capabilities-roles` has allowed the person. A refused sign-in creates no user and opens no session.

**Resynchronize / Change account** runs the same update for the user who is already logged in, which is how an administrator applies a role change without waiting for the directory job.

.. _capabilities-roles:

Application roles and TYPO3 groups
===================================

The role map and the administrator role were introduced in 1.0.0. The requirement that a role be valid was added in 2.0.0, and the default-group fallback was removed in that version.

The directory job and the sign-in both read roles whose value starts with ``appRolePrefix`` (default ``typo3.``). A TYPO3 administrator creates one record per pair in ``tx_lexentraidentity_be_role_group_map``: the role value, for example ``typo3.editor``, and one backend group. A hidden or deleted row does not grant that group. One valid role is enough. An extra role that has no row adds no group and, if another role is valid, does not refuse the person.

The special value ``adminAppRole`` (default ``typo3.admin``) sets the TYPO3 administrator flag. It does not need a row in the map. When ``enforceAdminRole`` is on, a linked user who no longer has that role loses the administrator flag on the next update. When it is off, an absent admin role leaves the flag as it is. That second position is for the weeks of a migration, before every TYPO3 administrator has the Entra role. See :ref:`preset-migration`.

Groups that appear in the map are replaced from the current roles. Groups that are absent from the map stay on the user. Local permissions that Entra does not know about are preserved.

**Version 1.0.0** applied ``defaultGroupUids`` when no mapped role was found. A person could enter with only the Entra "Default Access" assignment and receive those groups.

**Version 2.0.0** allows the sign-in and the directory job when at least one of these is true:

- a prefix-matched role has a live map row (not deleted, not hidden, group uid greater than zero);
- the configured admin role is present.

Anything else is refused. The directory job counts it as skipped and can later disable the local account under the same switch as a removed assignment (``no_valid_app_role``). The ``defaultGroupUids`` setting is gone. A leftover value in an old configuration file has no effect.

A linked break-glass account skips this gate. An Entra user who is not yet linked to that local account does not.

.. _capabilities-directory:

Directory synchronization
=========================

Introduced in 1.0.0. The job is the command ``lex-entra-identity:sync-backend-users``.

The job reads everyone assigned to the enterprise application, including direct members of an assigned group, and compares them with local backend users. It does not run while ``backend.enable`` is off, and it does not run while ``backend.directorySync.enable`` is off. Microsoft sign-in (``backend.enableLogin``) can be off while the job still runs.

Without ``--apply`` the command is an audit: it counts what it would do and writes an audit row. It does not change users. From the corrections included in 2.0.0 it also does not write profile pictures during an audit. Version 1.0.0 could write a picture during an audit; that was corrected before 2.0.0.

With ``--apply`` it creates, updates, links, disables, or reactivates according to the settings **and** the command flags. Disabling is deliberately two steps:

- the extension setting must allow that kind of disable;
- the command must be started with the matching flag (``--disable-missing`` or ``--disable-unlinked``).

The reconciliation command of version 2.0.0 is different: it always applies, it honors the "disable missing" setting by itself, and it never disables unlinked users. See :doc:`ContinuousAccessGovernance`.

On a complete, successful run the job can:

- **Create** a local user for an assigned, enabled Entra user who has no local account, when ``createMissingUsers`` is on. From 2.0.0 the role gate must also pass. The username is the Entra user principal name.
- **Update** a linked user: name, email, picture, roles, groups, administrator flag, and the last-seen markers.
- **Disable** a linked user whose Entra account is disabled (``accountEnabled`` is false). This one follows the update path. It does not wait for ``--disable-missing`` and it does not count toward the mass-disable ceiling.
- **Disable** linked users of this tenant who disappeared from a complete assignment set, or who no longer have a valid role (2.0.0), when both the setting and ``--disable-missing`` allow it.
- **Disable** local users that were never linked and that do not appear in the assignment set at all, when the setting, the flag ``--disable-unlinked``, and a configured break-glass account all allow it. This is a migration tool. The steady state leaves it off.
- **Reactivate** a user that this job previously disabled, when they are assigned and enabled again and ``reactivateManagedUsers`` is on.

Safety rules, all from 1.0.0 unless noted:

- An empty assignment set changes nobody, unless ``allowEmptyAssignmentSet`` is on. Leave it off. An empty answer from Microsoft is treated as "we did not get the list", which would otherwise disable the whole population.
- If synchronizing one user raises an error, the disable phases are skipped. A partial list is not evidence that everyone else has left. A refused email match, or a user with no valid role, is a warning for that person. The rest of the run continues, and the disable phases still run.
- Guest users (``userType`` Guest) are skipped unless ``includeGuestUsers`` is on.
- A username or email that matches more than one local user was already ambiguous in 1.0.0 and was not linked. In 2.0.0 any username or email match on a user who is not already linked by object id is refused the same way, including a single match.
- From 2.0.0, a stored identity that differs from the Entra object id is never overwritten. The user is skipped and the conflict is logged.
- Identifiers that differ only by letter case or surrounding spaces are the same account and are stored in normalized form (2.0.0).

The mass-disable ceiling applies to "no longer assigned", "no valid role", and "unlinked and absent", separately. If the number of accounts about to be disabled is above ``maximumDisableCount`` (default 50) or above ``maximumDisablePercentage`` of the relevant population (default 25), that phase disables nobody and records a warning. Fix the cause, or raise the ceiling on purpose, and run again. A single Entra-disabled account is outside this ceiling.

Each run is stored in ``tx_lexentraidentity_be_sync_run`` with the counts and a status. Email can go to the addresses in ``notificationRecipients`` and, by default, to enabled TYPO3 administrators. By default the mail is sent when the run found an issue or disabled someone. ``notifyOnEveryRun``, or the command flag ``--notify``, sends it every time.

Only one directory run holds the lock. A second command exits and reports that another run is active. It does not change users.

.. _capabilities-profile:

Fields kept in step
===================

On an update, the extension writes the display name, the mail address, the profile photo when Microsoft has one, the list of roles last seen, and the backend groups derived from the map. The language of a **new** user is ``defaultUserLanguage`` (default ``default``, TYPO3's own default). The administrator flag follows :ref:`capabilities-roles`.

The local username of an existing user is left as it is. A user created by the job takes the user principal name.

.. _capabilities-platform:

Platform
========

Version 1.0.0 declared TYPO3 13.4. Version 2.0.0 supports TYPO3 13.4 and TYPO3 14.3 or later, on PHP 8.3 or later. The package name is ``lex/lex-entra-identity``.

Sudo Mode reauthentication
==========================

Microsoft-authenticated backend sessions can use interactive Microsoft identity
verification for native TYPO3 Sudo Mode. See :ref:`sudo-mode` for requirements.
