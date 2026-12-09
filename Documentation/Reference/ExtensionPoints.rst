.. _lex-reference-extensionpoints:

Architecture and extension points
=================================

The PHP namespace is ``Lex\Entra\Identity``. The backend authentication service and login provider integrate into TYPO3; routes and middleware are registered in the extension configuration. The directory command delegates to ``ApplicationUserSynchronizationService``, using Graph application services, a role eligibility service, role synchronization and TYPO3 repositories.

Developer-facing integration points include:

* ``Lex\Entra\Identity\Event\Backend\RolesExtractedFromMicrosoftEntraEvent`` for the role synchronization event; preserve the protected-account policy and do not turn events into an authorization bypass.
* ``Lex\Entra\Identity\Event\DelegatedBackendUserLookupEvent`` for delegated backend user lookup; review the exact event class and its dispatching service before implementing a listener.
* ``Lex\Entra\Identity\Service\TYPO3\Dto\Synchronization\SynchronizationExtension`` with ``afterCompleteSnapshot()`` and ``afterUnavailableSnapshot()``. Community binds a null implementation. Extensions consume the existing snapshot rather than fetching another; respect audit semantics and never disable, demote, lock out or terminate sessions of protected accounts. The managed user list includes them.
* ``Lex\Entra\Identity\Security\SudoMode\Strategy\SudoModeStrategyInterface`` allows additional verification requirements without bypassing the mandatory validation. See :ref:`lex-sudomode-strategy`.

Premium uses Community as a foundation for additional governance and authentication policy. These contracts are not an invitation to weaken security checks. Review ``Configuration/Services.yaml``, event definitions and tests for the exact version you deploy. Do not rely on internal implementation classes as a guaranteed stable public API.
