.. _lex-microsoftentrasetup-clientcredentials:

2. Create client credentials
============================

#. In the app registration, open **Certificates & secrets > Client secrets > New client secret**.
#. Set a purpose-specific description, choose an expiration consistent with organizational policy, and select **Add**.
#. Copy the secret **Value** immediately into the approved secret manager. The Value, not the Secret ID, is the client secret. The Value is not shown again after leaving the page.
#. Provide the value to the TYPO3 operator using the organization's secure handoff process. Set an expiry reminder and identify the rotation owner.
#. In TYPO3, inject the value via deployment configuration (see :ref:`lex-configuration-connection`). Do not put it in a public repository, screenshots, logs, support tickets or a README.
#. After completing the remaining Entra setup steps, test sign-in and, when enabled, application-token synchronization. For AADSTS7000215 verify the secret Value and application ID; for AADSTS7000222 check expiry. Generate a new secret if the original value is unavailable.

This extension's documented configuration uses a client secret. Certificate or federated-credential support must not be inferred from the Microsoft portal's other options. Rotate with overlapping valid credentials where policy permits, test both flows, then retire the old secret. See :ref:`lex-operations-maintenance`.
