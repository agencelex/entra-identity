.. _lex-security-securitymodel:

Security model and trust boundaries
===================================

..  image:: /_Images/Diagrams/TrustBoundaries.svg
    :width: 660px
    :alt: Trust boundary between Microsoft Entra ID, the extension and TYPO3.

**Microsoft Entra ID** authenticates users and exposes organizational roles and directory properties. **Community** associates tenant/object identity with a local backend user and evaluates role eligibility and configured mappings. **TYPO3** owns backend permissions, sessions, native Sudo claims and grants. A linked identity is not proof of the origin of an existing session.

Interactive authentication uses the OAuth provider library and the backend login flow. The Sudo verification flow is a separate, explicitly validated authorization-code exchange with PKCE, state, nonce and cryptographic ID-token checks. Do not assume every guarantee documented for Sudo also applies to the ordinary login or account-linking implementation. See :ref:`lex-sudomode-securityarchitecture`.

The unique tenant/object pair and local user binding prevent silent reassignment based on email or username. An ordinary identity needs a recognized prefix-matched mapped role or the special administrator role to be admitted. Mapping changes and local group membership are security-sensitive. Limit management of app assignments, roles, group permissions, identity links and extension settings to authorized personnel.

The extension uses delegated scopes for interactive identity operations and app-only Graph permissions for directory operations. See :ref:`lex-microsoftentrasetup-apipermissions` for consent and :ref:`lex-reference-graph` for endpoints. No Microsoft Graph directory write permission is required for the documented Community flows.

..  include:: /_Includes/Premium/sessions.rst.txt
