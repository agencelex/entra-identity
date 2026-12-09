.. _lex-sudomode-auditlogging:

Sudo audit logging
==================

Community records server-side Microsoft Sudo decisions through PSR-3
using the TYPO3 log channel
``Lex.Entra.Identity.Security.SudoMode.SudoModeAuditLogger``.
The audit scope covers the extension’s verification flow, rather than every
native TYPO3 Sudo decision. A popup closed before server validation may not
produce a final server-side event. Logging operates on a best-effort basis.
Route the whole family with ``$GLOBALS['TYPO3_CONF_VARS']['LOG']['Lex']['Entra']['Identity']``
(for example to a ``FileWriter``). Configure the writer threshold to include
INFO to retain successful verification decisions alongside warnings and
errors in the audit trail. Each record has an ``event`` and, when
known, ``be_user``, ``tenant_id``, ``object_id``, ``policy``, ``reason`` and the
client address ``remote_addr``. Fallback records can also include
``origin_state`` and ``fallback_policy``. Treat the log as personal data.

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
exception messages are excluded by this audit logger. This does not cover
web-server access logs, reverse proxies, browser traces or other application
logs; callback query strings and verification requests must be handled as
sensitive data there too. Logging is best effort: a log failure never changes
the outcome of a verification.
