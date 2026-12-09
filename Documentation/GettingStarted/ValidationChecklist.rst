.. _lex-gettingstarted-validationchecklist:

First integration checklist
===========================

- [ ] Confirm HTTPS external URL and correct tenant and client IDs.
- [ ] Confirm the actual secret value is injected and has not expired.
- [ ] Compare all used redirect URIs with the app registration.
- [ ] Verify local recovery login before and after enabling Microsoft sign-in.
- [ ] Verify that an explicitly linked, correctly assigned user can sign in.
- [ ] Verify that a user without a valid role cannot create an ordinary account or sign in.
- [ ] Confirm role-to-group mappings and administrator status using test accounts.
- [ ] Test Sudo success, cancellation, missing or stale authentication evidence, and native recovery verification.
- [ ] If synchronization is enabled, review a complete audit, check mail delivery and confirm account and photo data are unchanged by audit.
- [ ] Test an apply on a disposable pilot population and review the resulting account changes.

Retain the evidence and obtain authorization before production rollout. For the security-specific tests see :ref:`lex-security-validation`.
