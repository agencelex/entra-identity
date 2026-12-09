.. _lex-microsoftentrasetup-tokenconfiguration:

4. Configure token claims
=========================

For Microsoft Sudo reauthentication, the extension requires a fresh ``auth_time`` claim in the ID token.

#. Open the app registration's **Token configuration**.
#. Select **Add optional claim**, choose **ID** as the token type, select ``auth_time`` and add it. If the portal does not offer it, use the app manifest's ID-token optional claims configuration, preserving any existing entries; review Microsoft’s `optional claims guide <https://learn.microsoft.com/en-us/entra/identity-platform/optional-claims>`__.
#. Keep the normal tenant ID (``tid``), object ID (``oid``) and application role (``roles``) claims available through tenant-specific authentication and assignments. Do not use email as an identity key. Do not confuse an application role with a directory administrator role or a group claim.
#. Sign in afresh with an assigned test user. Trigger native TYPO3 Sudo and choose **Verify with Microsoft**. The Sudo flow requests ``prompt=login`` with ``openid profile`` scopes; a missing or stale ``auth_time`` fails verification. Authentication freshness is enforced through the validated ``auth_time`` claim. The request does not include ``max_age=0``; omitting this parameter avoids the immediate token expiry observed with some Microsoft responses during integration testing.
#. Verify the result using the TYPO3 Sudo decision log rather than dumping the raw ID token. Test with the actual tenant/federation and browser configuration.

A successful Microsoft reauthentication is not a guarantee of a new MFA prompt; Microsoft determines authentication methods and applicable policies.

..  include:: /_Includes/Premium/sudo.rst.txt
