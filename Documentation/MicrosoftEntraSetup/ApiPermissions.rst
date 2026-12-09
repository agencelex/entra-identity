.. _lex-microsoftentrasetup-apipermissions:

5. Configure Microsoft Graph permissions
========================================

Review the permission type and tenant impact with the security team before granting consent. Interactive login uses delegated access; unattended directory synchronization uses application access via client credentials. They are not interchangeable.

#. Open **App registrations > your app > API permissions > Add a permission > Microsoft Graph**.
#. Under **Delegated permissions**, ensure ``User.Read`` is present and allow the OIDC scopes ``openid``, ``profile`` and ``email`` used by the client. Existing consent policy determines whether an administrator must approve delegated scopes.
#. For directory synchronization, under **Application permissions**, add ``Application.Read.All`` and ``User.Read.All``. Add ``GroupMember.Read.All`` when assigned groups must be expanded. Check the permission summary before granting consent. These are tenant-wide read grants even though the extension selects the assigned population.
#. Select **Grant admin consent for [tenant]** using an authorized administrator. Check the status column. Without consent, the application-token requests may fail despite successful interactive login.
#. Do not grant directory or role write permissions for Community. It reads Microsoft data and writes TYPO3 records. Remove unrelated API grants after review.
#. Test interactive sign-in separately, then enable directory synchronization and execute an audit. Verify that direct and group assignments and required user properties are retrieved, that the report contains no authorization errors, and that the photo behavior is as expected.

..  list-table::
    :header-rows: 1

    * - Permission / scope
      - Type
      - Purpose and impact
    * - ``openid``, ``profile``, ``email``
      - OIDC delegated scopes
      - Identity and profile claims; email is not a stable identifier.
    * - ``User.Read``
      - Delegated
      - Signed-in user information and own photo.
    * - ``Application.Read.All``
      - Application
      - Read service principal, app roles and appRoleAssignedTo; required for directory runs.
    * - ``User.Read.All``
      - Application
      - Read assigned users, accountEnabled and profile fields; also permits app-only user photo reads.
    * - ``GroupMember.Read.All``
      - Application
      - Read direct group membership; required when expanding assigned groups.


Application permissions are not requested by the interactive scope array. The job requests ``https://graph.microsoft.com/.default``. No extra Graph grant is required specifically for Community's Sudo flow. The ``User.Read.All`` grant already covers user photo retrieval; do not add a redundant photo permission merely because it is available. Microsoft lists ``ProfilePhoto.Read.All`` as the least-privileged permission for the photo endpoint itself, but the existing user-read grants cover the calls made here. For hidden-membership groups Microsoft requires ``Member.Read.Hidden`` in addition to group membership access; exclude such groups unless their use and extra consent are explicitly reviewed and qualified.

Official API references are linked in :ref:`lex-reference-graph`. For Premium, evaluate its own permission and policy requirements separately; this table describes Community.
