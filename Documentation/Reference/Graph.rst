.. _lex-reference-graph:

Microsoft Graph and identity endpoints
======================================

The Community service calls Microsoft public-cloud endpoints. App-only authentication requests a token with the Graph ``.default`` scope. Interactive login and profile access use the OAuth provider library and delegated scopes. Sudo uses tenant-specific v2.0 authorization/token endpoints and tenant JWKS with its independent validation flow.

..  list-table::
    :header-rows: 1

    * - Endpoint / resource
      - Permission basis
      - Purpose
    * - Delegated provider resource owner
      - OIDC scopes and User.Read
      - Read signed-in identity/profile.
    * - ``GET /me/photo/$value``
      - Delegated User.Read
      - Own profile photo.
    * - ``GET /servicePrincipals(appId='{clientId}')``
      - Application.Read.All (application)
      - Read service principal and app roles.
    * - ``GET /servicePrincipals(appId=...)/appRoleAssignedTo``
      - Application.Read.All (application)
      - Read assigned principals and role IDs.
    * - ``GET /users/{id}``
      - User.Read.All (application)
      - Read selected assigned user properties, including accountEnabled.
    * - ``GET /groups/{id}/members/microsoft.graph.user``
      - GroupMember.Read.All and User.Read.All (application)
      - Direct user members with requested user fields; no recursive expansion.
    * - ``GET /users/{id}/photo/$value``
      - User.Read.All (application)
      - Read photo. Microsoft lists ProfilePhoto.Read.All as the least-privileged photo-specific grant; User.Read.All already required for this directory job also authorizes the read.


Microsoft API references: `Get servicePrincipal <https://learn.microsoft.com/en-us/graph/api/serviceprincipal-get>`__, `List appRoleAssignedTo <https://learn.microsoft.com/en-us/graph/api/serviceprincipal-list-approleassignedto>`__, `Get user <https://learn.microsoft.com/en-us/graph/api/user-get>`__, `List group members <https://learn.microsoft.com/en-us/graph/api/group-list-members>`__, `Get profilePhoto <https://learn.microsoft.com/en-us/graph/api/profilephoto-get>`__ and `Graph permissions <https://learn.microsoft.com/en-us/graph/permissions-reference>`__. Review endpoint permission tables and tenant-specific restrictions before granting consent. See :ref:`lex-microsoftentrasetup-apipermissions`.
