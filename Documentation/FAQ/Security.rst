.. _lex-faq-security:

Security
========

What happens if Graph is unavailable?
-------------------------------------

A failed or incomplete snapshot must not be treated as evidence of missing users. Inspect audit/logs; prior successful writes may remain.

Are protected accounts a general bypass?
----------------------------------------

No. Use dedicated recovery accounts; native auth and deployment policies still apply.

Do I need Graph write permissions?
----------------------------------

No for the documented Community operations.

Are photos private because their names are random?
--------------------------------------------------

No. Review FAL and web-server access controls independently.

Is the extension certified compliant?
-------------------------------------

No certification is claimed; use the documented security controls and validate your own deployment.

Is a disabled account the same as a revoked session?
----------------------------------------------------

No. See :ref:`lex-security-sessionlimitations`.
