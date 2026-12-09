.. _lex-faq-synchronization:

Synchronization
===============

Does audit modify accounts?
---------------------------

No account/photo writes, but it can create an audit row and send mail.

Does --apply always avoid disabling users?
------------------------------------------

No. Explicitly disabled Entra identities can be handled by the update path. See :ref:`lex-operations-synchronization`.

Does a directory run delete users?
----------------------------------

The documented lifecycle operation disables accounts rather than deleting backend user records.

Can a manually disabled user be reactivated?
--------------------------------------------

An ordinary manual disable with no integration reason is retained; review records that already have an integration disable reason.

Why is a user with the same email skipped?
------------------------------------------

The extension prevents silent identity association; explicitly link the correct account.

Why did my command exit 0 with warnings?
----------------------------------------

Exit status depends on errors; inspect status and warnings for blocked phases.

Will all local groups be replaced?
----------------------------------

Only groups managed through the map are replaced; protected privileges have additional safeguards.

How often should I synchronize?
-------------------------------

Choose and monitor a cadence appropriate to operational needs. There is no default schedule; see :ref:`lex-operations-synchronization`.
