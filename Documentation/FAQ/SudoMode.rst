.. _lex-faq-sudomode:

Sudo Mode
=========

Does Sudo always request MFA again?
-----------------------------------

No. Community verifies authentication freshness; Microsoft decides the authentication method.

Why is auth_time needed?
------------------------

The Sudo verification requires fresh authentication evidence rather than relying on token issue time.

Can local recovery users still use native Sudo?
-----------------------------------------------

Yes, subject to native TYPO3 verification and the documented origin policy.

Can I use an older Microsoft session?
-------------------------------------

Use a fresh backend sign-in to establish the recognized session origin.

Does Sudo extend the Premium session lifetime?
----------------------------------------------

Community Sudo proof does not refresh a Premium absolute session lifetime.

How can I require additional authentication policy?
---------------------------------------------------

Evaluate the Premium Conditional Access Strategy. See :ref:`lex-premium-conditionalaccess`.
