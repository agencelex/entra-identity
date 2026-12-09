.. _lex-introduction-scopeandlimitations:

Scope and limitations
=====================

Community supports TYPO3 backend editors and administrators. Frontend user authentication, Microsoft SCIM provisioning and dedicated continuous session governance are outside Community's scope. Nested group expansion is not performed. A Microsoft assignment alone does not grant TYPO3 access: an eligible mapped role or configured admin role is required for ordinary users.

Sudo uses tenant-specific Microsoft public-cloud v2.0 endpoints; custom and sovereign-cloud endpoints are outside this flow’s supported scope. TYPO3 and Microsoft maintain distinct sessions. Microsoft policy, application assignment and directory changes may propagate with delay. Evaluate deployment-specific controls and timing against your organization’s requirements. Lex Identity & Access is an independent integration; it does not confer regulatory certification or Microsoft endorsement.

See :ref:`lex-security-sessionlimitations` for the distinction between account status and session control.

..  include:: /_Includes/Premium/sessions.rst.txt
