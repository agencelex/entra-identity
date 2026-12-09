.. _lex-introduction-scopeandlimitations:

Scope and limitations
=====================

Community supports TYPO3 backend editors and administrators. Frontend user authentication, Microsoft SCIM provisioning and dedicated continuous session governance are outside Community's scope. Nested group expansion is not performed. A Microsoft assignment alone does not grant TYPO3 access: an eligible mapped role or configured admin role is required for ordinary users.

Sudo uses tenant-specific Microsoft public-cloud v2.0 endpoints. Do not assume custom or sovereign cloud endpoint compatibility. A TYPO3 session and a Microsoft session are distinct. Microsoft policy, application assignment and directory data changes may propagate with delay. No claim of instantaneous revocation, regulatory certification or Microsoft endorsement is made.

See :ref:`lex-security-sessionlimitations` for the distinction between account status and session control.

..  include:: /_Includes/Premium/sessions.rst.txt
