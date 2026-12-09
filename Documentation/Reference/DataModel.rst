.. _lex-reference-datamodel:

Data model
==========

The schema is declared by ``ext_tables.sql`` and TYPO3 TCA. Use native backend records and supported extension workflows rather than direct SQL changes.

..  list-table::
    :header-rows: 1

    * - Table
      - Purpose and key fields
    * - ``be_users``
      - Native user plus tx_lex_entra_identity_* metadata for identifier, linked timestamp, last sync/status/message, roles, last seen and disable reason.
    * - ``tx_lexentraidentity_be_identity``
      - be_user, tenant_id, object_id. Unique tenant/object and be_user keys.
    * - ``tx_lexentraidentity_be_role_group_map``
      - role_value, be_group, note; unique role/group pair, root-level administrator-managed records.
    * - ``tx_lexentraidentity_be_sync_run``
      - status, dry_run, counts and details_json, timestamps.
    * - ``tx_lexentraidentity_sudo_challenge``
      - identifier primary key, binding, kind, payload and expires. Short-lived challenges/proofs; expiry cleanup and atomic consumption.


Profile pictures use TYPO3 FAL and native references. Data protection and retention decisions are described in :ref:`lex-security-privacy`. Do not manually modify identity records or delete Sudo challenge rows that have not expired. Back up before schema changes.
