.. _lex-microsoftentrasetup-redirecturis:

3. Configure Web redirect URIs
==============================

The callback is computed from TYPO3 routing. The external scheme, host, backend entry point, path and query string must be correct. Do not register the public website homepage or a guessed generic callback.

#. Install Community in a test TYPO3 environment. Keep the local login provider active and inject the client credentials created in the previous step as shown in :ref:`lex-configuration-connection`. Enable the backend and Microsoft login switches, explicitly retain the local provider, and flush caches before initiating authorization.
#. In **App registrations > your app > Authentication**, add a **Web** platform, not SPA or Mobile and desktop applications. If the platform already exists, edit its registered Web URLs.
#. In a private test browser, initiate Microsoft backend sign-in. In the outgoing Microsoft authorization request, locate the ``redirect_uri`` query parameter in browser developer tools. Decode the URL encoding of that parameter once. Copy the resulting exact URI, not the entire authorization request. It is available even if Microsoft initially rejects an unregistered URI.
#. Register that URI. With a standard backend entry point, the login callback is generated from the TYPO3 ``login`` route using ``loginProvider=1768684919``, ``oauth2-provider=microsoft``, ``login_status=login`` and ``commandLI=attempt``. Verify the actual order, path and generated URL in your installation rather than reconstructing it by hand.
#. After registering the sign-in URI, open the native login page using the bypass URL and sign in locally. Initiate account linking from **User settings > Microsoft Entra** and capture its ``redirect_uri`` in the same manner. A standard backend uses ``https://example.org/typo3/lex-entra-identity/link/callback``. Add this Web URI.
#. Add the Sudo callback (standard backend example: ``https://example.org/typo3/lex-entra-identity/sudo/callback``). After completing the role, assignment and token-claim steps, once a recognized Microsoft session is available, initiate Sudo and verify its exact generated URI, including a custom backend entry point if used.
#. Save the configuration. The authorization code flow does not require enabling implicit access or ID token grants. Leave public client flows disabled for this confidential Web app. Do not enable unrelated protocols to resolve an error.
#. Repeat the tests. If Microsoft returns AADSTS50011, compare the reported redirect URI to the registered Web URL exactly. Fix reverse proxy or backend routing if it produces an internal hostname or HTTP scheme.

..  important::
    Developer tools and authorization requests may contain state, codes and other sensitive values. Never paste full traces into a ticket or document. Extract only the callback URL and redact tenant/user-specific details as needed.

See Microsoft's `authorization code flow <https://learn.microsoft.com/en-us/entra/identity-platform/v2-oauth2-auth-code-flow>`__ and :ref:`lex-sudomode-index`.
