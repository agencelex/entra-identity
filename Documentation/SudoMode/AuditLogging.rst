.. _lex-sudomode-auditlogging:

Sudo audit logging
==================

Every Sudo decision is written to the TYPO3 log through PSR-3, with the channel
of the class that logs it (``Lex.Entra.Identity.Security.SudoMode...``).
Route the whole family with ``$GLOBALS['TYPO3_CONF_VARS']['LOG']['Lex']['Entra']['Identity']``
(for example to a ``FileWriter``). Each record has an ``event`` and, when
known, ``be_user``, ``tenant_id``, ``object_id``, ``policy``, ``reason`` and the
client address ``remote_addr``. Treat the log as personal data.

* ``start_succeeded``, ``finish_succeeded``, ``verify_succeeded``: information.
* ``start_denied``, ``finish_denied``, ``verify_denied``: warning with a
  ``reason`` such as ``challenge_unknown_or_expired`` (expired or replayed),
  ``id_token_signature_invalid``, ``id_token_claims_invalid``, ``roles_changed``,
  ``admin_role_withdrawn``, ``identity_unlinked``, ``proof_unknown_or_expired``
  or ``not_a_proof``. An unexpected failure is an error with
  ``reason=internal_error`` and the exception class only.
* ``native_fallback_used``, ``native_fallback_refused``: warning, see
  ``missingOriginPolicy``. ``native_fallback_check_failed``: the session could
  not be classified; the configured policy then decides.

Authorization codes, proofs, state values, PKCE verifiers, nonces, tokens and
exception messages are never logged. Logging is best effort: a log failure never
changes the outcome of a verification.
