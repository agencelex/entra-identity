.. _lex-faq-microsoftentra:

Microsoft Entra
===============

Which ID should I copy?
-----------------------

Use Application (client) ID and Directory (tenant) ID; not the Object ID. See :ref:`lex-microsoftentrasetup-configurationvalues`.

Which secret field is required?
-------------------------------

Use the client secret Value, not Secret ID. See :ref:`lex-microsoftentrasetup-clientcredentials`.

Do I need three redirect URIs?
------------------------------

Register the exact Web callback for each used interactive flow: login, linking and Sudo. See :ref:`lex-microsoftentrasetup-redirecturis`.

Do I need application permissions for sign-in only?
---------------------------------------------------

The interactive flow uses delegated scopes; application permissions are for unattended directory reads. See :ref:`lex-microsoftentrasetup-apipermissions`.

Why does the audit need admin consent?
--------------------------------------

App-only Graph permissions require authorized admin consent even if delegated sign-in works.

Can I use nested groups?
------------------------

Directory synchronization expands direct user members only.

Can DEV and PROD share one registration?
----------------------------------------

Separate registrations are recommended to isolate credentials and assignments. See :ref:`lex-microsoftentrasetup-multienvironment`.
