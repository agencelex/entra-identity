.. _lex-microsoftentrasetup-conditionalaccess:

9. Review Conditional Access
============================

Microsoft Entra Conditional Access governs the sign-in and authentication requirements applied by Microsoft. With an appropriately licensed tenant, the identity team can configure policies targeting this enterprise application. Pilot policies with limited test users and review sign-in logs and policy outcomes before enforcement. Keep the organization's own recovery procedures intact.

Community supports Microsoft reauthentication for Sudo Mode and respects the identity provider's authentication decisions. It does not define a Conditional Access policy in Microsoft or guarantee an additional MFA challenge on every sensitive action. The native TYPO3 Sudo grant has its own lifetime and scope.

Premium's Conditional Access Strategy uses an authentication context to express additional policy requirements for sensitive operations; see :ref:`lex-premium-conditionalaccess`.
