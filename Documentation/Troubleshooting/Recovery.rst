.. _lex-troubleshooting-recovery:

Account lockout and recovery
============================

Pause scheduled writes if a rollout has produced unexpected authorization or account changes. Use the tested native recovery account if the local provider is available; otherwise use approved out-of-band configuration access to restore it and flush caches. A bypass URL alone is insufficient when the provider is removed. Review audit records and backup recovery procedures before resuming. Do not bypass Sudo or assign broad tenant privileges as a workaround. See :ref:`lex-security-recovery` and :ref:`lex-operations-recovery`.
