.. _lex-security-validation:

Security review and deployment validation
=========================================

Use this deployment acceptance checklist to collect evidence for your organization’s TYPO3 release, Microsoft tenant and browser configuration. Perform potentially destructive tests with isolated test accounts in a non-production environment. Record the results for operational handover and security review.

..  list-table::
    :header-rows: 1

    * - Test
      - Expected evidence
    * - Identity binding
      - Correct tenant/object identity; collision refused; no email-based auto-link.
    * - Role eligibility
      - Valid ordinary mapping succeeds; no valid role refused; controlled admin role; unmanaged groups preserved.
    * - Recovery
      - Native local login and Sudo; protected privilege preservation; out-of-band restore.
    * - Directory audit
      - No account/photo writes; report and possible mail recorded.
    * - Incomplete Graph or empty set
      - No missing-user phase on errors; inspect partial write risk and status.
    * - Deactivation and return
      - Test explicit account disabled separately from assignment/role withdrawal and reactivation.
    * - Sudo
      - Success, cancellation, expired/replayed challenge/proof, wrong account/tenant, role change, linked-local origin policy, two browser tabs, native Install Tool and DataHandler replay; popup closed/inaccessible, cancel/retry, late callback and native grant expiry.
    * - Storage and logging
      - Photo rejection and preservation, missing photo and delegated fetch failure, restricted data access, secret handling, INFO-level audit routing and retention.
    * - Cluster / load
      - Shared session and DB behavior, locks, response time and mass changes under representative load.


For Premium deployments add policy-specific authorization reconciliation, session withdrawal and Conditional Access authentication-context acceptance/refusal tests. Record observed timing and propagation assumptions. Contact the maintainer privately for potential vulnerabilities; see :ref:`lex-contributing-index`.
