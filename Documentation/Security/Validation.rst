.. _lex-security-validation:

Security review and deployment validation
=========================================

Collect evidence in the actual supported TYPO3 release, tenant and browser environment. Use isolated test users; avoid destructive tests in production. The following is a verification checklist, not a claim that the reader's environment has already passed.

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
