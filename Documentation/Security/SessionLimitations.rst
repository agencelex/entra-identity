.. _lex-security-sessionlimitations:

Account lifecycle and session governance
========================================

Disabling a local backend user, refusing a future sign-in, changing group permissions and invalidating an already open session are different operations. Community handles identity and account lifecycle operations and relies on TYPO3's native session behavior. Do not infer that a session will necessarily stay open after local account disabling, or that every affected session is proactively revoked: test the behavior of the actual TYPO3 patch release and session backend.

Community does not provide a dedicated authorization-reconciliation policy for active sessions. Premium adds Continuous Access Governance to address that requirement. Microsoft Graph changes can propagate with delay; a configurable local authorization-validity window is not a guaranteed end-to-end deadline measured from a change in Microsoft. Do not describe the solution as native Microsoft Continuous Access Evaluation (CAE).

See :ref:`lex-premium-governance` for the additional controls, and :ref:`lex-premium-conditionalaccess` for policy-driven sensitive-action verification.
