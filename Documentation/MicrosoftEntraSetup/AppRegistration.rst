.. _lex-microsoftentrasetup-appregistration:

1. Register the application
===========================

#. Sign in to the Microsoft Entra admin center and select the correct directory. Confirm the tenant name and ID with the organization's identity team.
#. Open **Entra ID > App registrations > New registration**.
#. Enter a descriptive name, for example ``TYPO3 — QA — Lex Identity & Access``.
#. Choose **Accounts in this organizational directory only (Single tenant)**. The integration requires a concrete tenant UUID; do not substitute ``common`` or ``organizations``.
#. Leave the optional Redirect URI empty until you know the exact backend callback URLs; add them after creating the client credential and configuring the test installation. Select **Register**.
#. On **Overview**, copy **Application (client) ID** and **Directory (tenant) ID**. Both must be UUIDs. Do not copy the app registration's Object ID instead.
#. Record the owner and environment in your application inventory. Check the corresponding entry under **Enterprise applications** by matching its Application ID.

The app registration Object ID and enterprise application Object ID identify different directory objects. Neither replaces the client ID in this extension.

Microsoft reference: `Register an application <https://learn.microsoft.com/en-us/graph/auth-register-app-v2>`__.
