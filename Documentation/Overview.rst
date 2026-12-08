========
Overview
========

LEX Identity & Access makes Microsoft Entra ID the identity provider for the TYPO3 backend. A person signs in with their organizational account. TYPO3 keeps a local backend user because TYPO3 permissions, file mounts, and history still live in TYPO3. Entra decides who that person is, whether the account is enabled, and which application roles they hold.

The extension covers the TYPO3 **backend** (editors and administrators). ``backend.enable`` is the master switch, on by default. ``backend.enableLogin`` turns Microsoft sign-in on, also on by default. Website visitors are outside the scope. Provisioning is done by this extension. Microsoft's own provisioning service (SCIM) is outside this product.

.. _overview-authority:

Who decides what
================

.. list-table::
   :header-rows: 1
   :widths: 40 60

   * - Decision
     - Authority
   * - Who the person is
     - Microsoft Entra, through the OpenID Connect sign-in.
   * - Whether the Entra account is enabled
     - Microsoft Entra (``accountEnabled``).
   * - Which application roles the person holds
     - The enterprise application in Entra. Role values look like ``typo3.editor`` and ``typo3.admin``.
   * - Which TYPO3 backend group a role grants
     - The TYPO3 role map, maintained by a TYPO3 administrator.
   * - Whether a local backend user exists
     - This extension, under the settings in :doc:`Settings`. TYPO3 stores the user.
   * - Who may keep an already open backend session
     - TYPO3 native session handling; continuous access governance is an optional separate extension.
   * - A recovery account the directory job must not disable
     - A break-glass TYPO3 account named in the extension settings. See :ref:`presets-break-glass`.

A TYPO3 group that is absent from the role map stays under TYPO3 control. The directory job replaces the groups the map manages.

.. _overview-entra-app:

What IT prepares in Microsoft Entra
====================================

One app registration represents this TYPO3 installation. The client id, client secret, and tenant id are stored in TYPO3 system configuration (``config/system/additional.php``, under the extension key). They are not fields in the extension form, because the secret must stay out of the extension record and out of the manual.

Interactive sign-in uses the delegated scopes ``openid``, ``profile``, ``email``, and ``User.Read``.

The directory job signs in as the application (client credentials) and reads:

- the enterprise application and its role assignments (``appRoleAssignedTo``);
- each assigned user, including ``accountEnabled``;
- the direct members of a group that is assigned to the application.

Grant admin consent for those application reads. ``User.Read.All`` is the permission that returns ``accountEnabled``. ``Application.Read.All`` covers the service principal and its assignments. ``GroupMember.Read.All`` covers direct group members. A broader directory-read consent covers the same calls.

Create application roles whose values start with the configured prefix, ``typo3.`` by default. Typical values are ``typo3.editor`` and ``typo3.admin``. Assign users, or a group they belong to directly, to those roles. A nested group is not read. A role named only "Default Access" does not, from 2.0.0, open the TYPO3 backend.

.. _overview-records:

What TYPO3 stores
=================

.. list-table::
   :header-rows: 1
   :widths: 42 46 12

   * - Record
     - Purpose
     - Since
   * - ``be_users``
     - The local backend account, plus the sync-status columns.
     - 1.0.0
   * - ``tx_lexentraidentity_be_identity``
     - Tenant id and object id for one backend user.
     - 2.0.0
   * - ``tx_lexentraidentity_be_role_group_map``
     - One application role mapped to one backend group.
     - 1.0.0
   * - ``tx_lexentraidentity_be_sync_run``
     - One audit row per directory run.
     - 1.0.0


Sensitive backend operations
============================

The extension integrates with TYPO3 Sudo Mode without disabling the native
verification. See :ref:`sudo-mode` for registration and testing instructions.
