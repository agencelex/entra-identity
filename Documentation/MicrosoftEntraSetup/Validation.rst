.. _lex-microsoftentrasetup-validation:

10. Validate the Microsoft configuration
========================================

Use a non-production tenant/application and record pass/fail evidence for each test:

#. Microsoft sign-in redirects back to the correct HTTPS TYPO3 endpoint.
#. A linked user assigned a mapped role can sign in; a user assigned only Default Access or no recognized role is refused under the normal role gate.
#. Account linking returns to the authenticated TYPO3 session without overwriting another identity.
#. A recognized Microsoft backend session can complete Sudo; cancellation, stale claims and wrong identity do not issue a Microsoft proof.
#. The local recovery login and native verification still work with the local provider retained.
#. With application permissions consented, a directory audit reads the full assignment set, including a direct group member if applicable. Inspect audit status, counts, warnings and errors. Confirm that no backend accounts or pictures changed during audit.
#. If photographs are expected, test both profile and scheduled synchronization with non-sensitive pilot data.

Record actual callback URLs and permission types, but never record secrets, tokens, authorization codes, proofs or PKCE values. Use :ref:`lex-troubleshooting-index` to resolve any failure before allowing writes.
