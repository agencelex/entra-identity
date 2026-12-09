.. _lex-premium-conditionalaccess:

Conditional Access Strategy
===========================

Sensitive backend actions may require authentication evidence beyond ordinary sign-in. Community integrates Microsoft reauthentication with TYPO3's Sudo mechanism. Premium adds a Conditional Access Strategy using Microsoft Entra Conditional Access Authentication Context, allowing an organization to associate additional Microsoft policy requirements with sensitive operations.

The identity team defines and governs the authentication context and the associated policy in Microsoft Entra. TYPO3 still owns its native Sudo access grant and the permitted operations. A context is not itself an MFA method; the configured Microsoft policy determines requirements and acceptable authentication evidence.

For evaluation, identify the sensitive operations, required authentication strength, users and exclusions, licensing, and recovery approach. Verify context enforcement and refusal cases with the actual tenant and browser. Review the scope of existing native Sudo grants when changing policy. Do not assume that an authentication context guarantees a new interactive MFA prompt for every operation.

See :ref:`lex-sudomode-index` for the Community baseline and `Microsoft's authentication context overview <https://learn.microsoft.com/en-us/entra/identity/conditional-access/concept-conditional-access-cloud-apps#authentication-context>`__. Contact Agence Lex for a Premium policy demonstration.
