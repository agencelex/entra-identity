.. _lex-identitylifecycle-identitylinking:

Identity binding and linking
============================

The identity record associates a single backend user with a normalized tenant ID and object ID. Unique database keys constrain both the identity pair and backend user. A username or email match is not permission to link. Interactive sign-in and directory synchronization do not automatically bind an existing account solely on those attributes.

For an existing account, authenticate locally, open **User settings > Microsoft Entra** and choose **Connect with Microsoft Entra**. Verify the Microsoft identity and local user before completing the link. If a collision is reported, stop and investigate rather than editing identifiers in SQL. The local account and its UID are retained. Resynchronization can update its profile and managed roles. Unlinking is controlled by the UI policy; it removes the identity association, not the local user. Review the user's remaining access after unlinking.

See :ref:`lex-userguide-index` for the user-facing workflow and :ref:`lex-security-securitymodel` for trust boundaries.
