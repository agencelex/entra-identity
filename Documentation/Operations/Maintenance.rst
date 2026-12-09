.. _lex-operations-maintenance:

Credential rotation, updates and maintenance
============================================

**Credential rotation:** create an additional secret in the same app registration if policy allows, deploy it securely to CLI and web, flush caches as required, and test sign-in, linking, Sudo and directory audit. Retire the old credential only after confirmation. Monitor expiry and do not record secret values in support logs.

**Updates:** review the changelog and Composer compatibility, back up database and file storage, update in QA, run extension setup and cache flush, and rerun the integration and security checklist. Check that custom backend entry points and callback URIs remain correct. Use fresh sessions for Sudo and policy changes.

**Maintenance:** review role assignments, mapping changes, audit retention and protected accounts periodically. Review stale Sudo challenge rows according to the expiry field and the documented cleanup behavior. Monitor PHP and TYPO3 security updates. Do not assume a code upgrade changes Microsoft licensing or policy.
