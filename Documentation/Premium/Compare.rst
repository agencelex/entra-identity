.. _lex-premium-compare:

Compare Community and Premium
=============================

..  list-table::
    :header-rows: 1

    * - Capability
      - Community
      - Premium
    * - Microsoft backend sign-in and Entra policy-based authentication
      - Included
      - Included via Community
    * - Secure identity binding and role mapping
      - Included
      - Included via Community
    * - JIT and scheduled provisioning
      - Included
      - Included via Community
    * - Account lifecycle, profile and permission updates
      - Included
      - Included via Community
    * - Operational safeguards, reports and recovery
      - Included
      - Included via Community
    * - Microsoft Sudo reauthentication
      - Included
      - Included via Community
    * - Continuous Access Governance for active sessions
      - Native TYPO3 session handling
      - Additional governance controls
    * - Authorization reconciliation and local validity policies
      - Not part of Community
      - Continuous Access Governance
    * - Session revocation and governance audit
      - Native TYPO3 behavior
      - Dedicated governance capabilities
    * - Authentication-context strategy for sensitive operations
      - Microsoft reauthentication / native verification
      - Conditional Access Strategy


Choose Community when the primary need is identity integration and automated account management. Evaluate Premium when you must manage authorizations after sign-in or enforce additional authentication policy for sensitive operations. Both editions retain their own scope and applicable TYPO3 and Microsoft dependencies. See :ref:`lex-premium-upgrade`.
