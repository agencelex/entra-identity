.. _lex-security-privacy:

Data protection, storage and auditability
=========================================

The organization remains responsible for its data processing, retention and access controls. Community retrieves identity and profile data, app assignments and role values, and stores local account information in TYPO3. The application Graph reads include accountEnabled, displayName, givenName, surname, mail, userPrincipalName, preferredLanguage, userType, id and signInSessionsValidFromDateTime as selected by the implementation. This does not imply that all selected fields are persisted or that Community uses all of them for authorization.

..  list-table::
    :header-rows: 1

    * - Data
      - Storage / consideration
    * - Tenant ID and object ID
      - Unique identity table; linked user metadata.
    * - Names, email, username, managed groups and admin flag
      - Native backend user records; existing username retained on updates.
    * - Profile photos
      - TYPO3 FAL; default storage identifier 1:/user_upload/lex_entra_identity. Random file names are not an access-control mechanism.
    * - Synchronization details
      - Run table and notifications; may contain user identifiers and errors.
    * - Sudo challenges/proofs
      - Short-lived shared DB records; no ID/access/refresh tokens in the Sudo challenge table. PKCE verifier can be present until expiry.
    * - Sudo decision logs
      - PSR-3 event, reason, identity identifiers and client address when known.
    * - Client secret
      - Protected TYPO3 deployment configuration; never put it in a public repository.


The Sudo logger excludes codes, tokens, state, nonce, proof and verifier. Other integration logs can contain exception details and personal identifiers: redact before sharing and restrict access. Review database backups, log destinations, notification recipients, FAL URLs, retention and deletion practices. TLS and the external authentication/Graph endpoints must be permitted by network policy. Community does not supply a general GDPR or other regulatory certification.

See :ref:`lex-reference-datamodel` and :ref:`lex-sudomode-auditlogging`.
