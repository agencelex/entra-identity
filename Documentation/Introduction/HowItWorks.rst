.. _lex-introduction-howitworks:

How it works
============

Microsoft Entra ID authenticates people and assigns application roles. The extension resolves the linked TYPO3 backend account, checks recognized roles, and updates managed account data when enabled. TYPO3 creates and handles its own session and evaluates its own permissions.

The directory command separately retrieves the enterprise application's assignments, expands direct group members, fetches user properties and compares them with local accounts. It can operate with interactive Microsoft login disabled. Read :ref:`lex-operations-index` for audit/apply behavior.

..  image:: /_Images/Diagrams/TrustBoundaries.svg
    :width: 660px
    :alt: Entra authenticates and supplies roles and directory data; the extension maps identity and permissions; TYPO3 enforces local permissions and handles sessions.


..  include:: /_Includes/Premium/sessions.rst.txt
