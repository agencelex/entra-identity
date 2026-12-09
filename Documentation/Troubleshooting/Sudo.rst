.. _lex-troubleshooting-sudo:

Sudo Mode problems
==================

**Microsoft verification not available:** start a fresh recognized Entra backend session, check strategy and origin policy, and use the main backend frame. Native verification applies to local/recovery and other eligible origins. Check the exact supported TYPO3 patch.

**Popup blocked, cancelled or loses opener:** allow popups for the trusted backend and test browser opener/cross-origin policies. If the popup is closed or reported inaccessible, continue in it if still open; otherwise select **Cancel verification** and retry. Cross-Origin-Opener-Policy (COOP) can make a live window appear closed or sever the opener entirely. No grant is issued on failure; do not weaken browser security headers or disable verification to avoid a popup issue.

**Microsoft returns but Sudo is denied:** verify Sudo callback, ID-token auth_time claim, server time, current tenant/object identity, recognized roles and expiry. Check fixed reason codes in the Sudo log; never paste the raw token or proof. Sign in again if roles or identity changed. Proof replay is rejected by design.

**Premium policy-related denial:** consult the organization's Conditional Access policy and authentication-context configuration, then the Premium documentation. See :ref:`lex-premium-conditionalaccess` and :ref:`lex-sudomode-auditlogging`.
