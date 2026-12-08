=================
Operating presets
=================

The extension has no preset menu. A preset here is a combination of settings and commands that matches one stage of the move from a standalone TYPO3 backend to a backend governed by Entra.

Move in this order:

1. :ref:`preset-observe` — connect Microsoft, change no accounts.
2. :ref:`preset-migration` — link the people who already have a TYPO3 user, and start copying roles.
3. :ref:`preset-cutover` — one controlled pass over local accounts that were never linked. Then turn that switch off.
4. :ref:`preset-strict` — Entra is the authority for linked identities and directory synchronization.

:ref:`preset-jit` is an optional side path. It is not required for the migration.

Every destructive action has two gates: the setting permits it and the command flag requests it.

.. _preset-matrix:

The three steady combinations
=============================

.. list-table::
   :header-rows: 1
   :widths: 28 18 27 27

   * - Setting
     - Observe
     - Progressive migration
     - Strict governance
   * - ``enable``
     - 1
     - 1
     - 1
   * - ``enableLogin``
     - 1
     - 1
     - 1
   * - ``disableDefaultLogin``
     - 0
     - 0
     - 1
   * - ``createUserOnLogin``
     - 0
     - 0
     - 0
   * - ``updateUserOnLogin``
     - 0 until someone has linked
     - 1
     - 1
   * - ``directorySync.enable``
     - 0, then 1 for a read-only audit
     - 1
     - 1
   * - ``createMissingUsers``
     - 0
     - 0, then 1 when the audit is accepted
     - 1
   * - ``updateUsers``
     - 1
     - 1
     - 1
   * - ``disableMissingUsers``
     - 0
     - 0
     - 1
   * - ``disableUnlinkedUsers``
     - 0
     - 0 (see the one-time cutover)
     - 0
   * - ``reactivateManagedUsers``
     - 1
     - 1
     - 1
   * - ``allowEmptyAssignmentSet``
     - 0
     - 0
     - 0
   * - ``includeGuestUsers``
     - 0
     - 0 unless guests are in scope
     - 0 unless guests are in scope
   * - ``enforceAdminRole``
     - 0
     - 0 until every current administrator holds ``typo3.admin``
     - 1
   * - Directory command
     - no flag, audit only
     - ``--apply``, no disable flags
     - ``--apply --disable-missing``
   * - Password login
     - stays
     - stays
     - removed

Leave the mass-disable ceilings at 25 percent and 50 accounts until the population is small enough that those numbers are meaningless, or large enough that a bad Graph answer must still stop. Name at least one break-glass account before the first run that is allowed to disable anyone.

.. _presets-break-glass:

Break-glass account
===================

Name the recovery account before any disable switch is turned on. Put its uid in ``protectedUserUids``, its username in ``protectedUsernames``, or both. Usernames that start with ``_cli_`` are protected on their own; those are scheduler accounts, not a person's emergency login.

The directory job will not disable a protected account. A protected account that is already linked can still receive group updates and, when ``enforceAdminRole`` is on, can lose the administrator flag. Give the recovery account the ``typo3.admin`` role in Entra before enforcing that flag, or accept that its TYPO3 administrator bit is local and set ``enforceAdminRole`` with that in mind.

**While password login is still installed** (the observe and migration presets), recovery is:

- Sign out.
- Open ``/typo3/login?bypass-sso=1``, or use the logout cooldown (three minutes by default), so the browser is not sent straight to Microsoft.
- Sign in with the break-glass username and its TYPO3 password.

**After password login is removed** (strict governance), that form no longer exists. The break-glass account is then protected from being disabled. A new sign-in still goes through Microsoft. If Microsoft itself cannot be reached, an operator who still has a break-glass session open can set ``disableDefaultLogin`` back to ``0`` and flush caches. Practice that once on a non-production site before the production cutover. An open break-glass session is part of the recovery plan, not a spare password hidden in the product.

.. _preset-observe:

Preset — Observe
================

Use this on the first days, while TYPO3 is still the list of who may edit the site.

Prepare the app registration, the application roles, and the role-to-group records. Store the client id, secret, and tenant in system configuration. Set the Observe column above. Keep ``enforceAdminRole`` at ``0`` so the first experiments do not clear existing TYPO3 administrators.

Ask one administrator to sign in with their TYPO3 password, open **User settings → Microsoft Entra**, and use **Connect with Microsoft Entra**. Confirm the status box shows the link. Use **Resynchronize / Change account** after assigning ``typo3.admin`` and confirm the administrator flag follows.

Then turn ``directorySync.enable`` on and run an audit, with no ``--apply``:

.. code-block:: bash

   typo3 lex-entra-identity:sync-backend-users

Read the table. In 2.0.0, people who already have a TYPO3 user and the same email in Entra appear as refused matches, not as accounts about to be linked. That is the signal to link them by hand. In 1.0.0 the same unique match would have been linked on a later ``--apply``. Do not apply until that difference is understood on a site that has just been upgraded.

An audit writes a row in ``tx_lexentraidentity_be_sync_run``. It does not disable anyone, and it does not need the disable flags.

.. _preset-migration:

Preset — Progressive migration
==============================

Use this once the audit is believable and the organization wants Entra to start maintaining the linked population, while everyone who is not linked yet keeps working with their TYPO3 password.

Keep ``disableDefaultLogin`` at ``0``. Keep both disable switches at ``0``. A person who has not linked yet must still be able to open the backend.

Each person who should keep their current TYPO3 user signs in locally, opens **User settings → Microsoft Entra**, and connects. There is no bulk link by email in 2.0.0. Plan the communication: the button is **Connect with Microsoft Entra**, labelled "Tie (first use)" in the settings form.

When new people should appear from Entra without a pre-created TYPO3 user, set ``createMissingUsers`` to ``1`` and run:

.. code-block:: bash

   typo3 lex-entra-identity:sync-backend-users --apply

Creation still requires, from 2.0.0, a live mapped role or the admin role. A person assigned only Default Access is skipped. Their absence from TYPO3 is reported. It does not block the rest of the run.

Leave ``createUserOnLogin`` off. The login button would create an account from a single sign-in, outside the report and outside the disable ceilings. The directory job is the place that sees the whole list.

Turn ``enforceAdminRole`` on only after every person who must remain a TYPO3 administrator holds ``typo3.admin`` in Entra. The next apply will clear the flag for anyone who does not.

Schedule the audit or the apply on a calm interval, for example nightly, while this stage lasts. Do not schedule a disable flag. Mail the report to the operations list (``notificationRecipients``).

What this stage already gives the organization:

- Linked people can sign in with Microsoft.
- Names, photos, groups, and the administrator flag follow Entra for linked users.
- Someone removed from the application is **reported**. The account stays enabled until a later preset turns disabling on.
- An open session keeps the 1.0.0 rule: it lasts until sign-out or until TYPO3's own idle timeout. Community adds no continuous session governance.

What stays as it was on the isolated site:

- Local accounts that nobody has linked remain usable with their TYPO3 password.
- The password form stays on the login page.
- A session opened this morning stays open.

.. _preset-cutover:

One-time cutover of unlinked accounts
======================================

Run this once, after the people who must keep access have linked, and after the break-glass sign-in has been tested the same day.

This step disables local backend users that have no Entra identity **and** whose username and email do not appear on any user in the current assignment set. A local user who matches an Entra user by name is left in place, so they can still be linked. Protected accounts are left in place.

Both gates, plus the break-glass configuration:

.. code-block:: bash

   # setting disableUnlinkedUsers = 1, protected username or uid filled in
   typo3 lex-entra-identity:sync-backend-users --apply --disable-unlinked

If the number of accounts is above the count ceiling or the percentage ceiling, the command disables none of them and writes a warning. That is the expected stop on the first attempt against a large leftover list. Review the names. Raise the ceiling for that one run if the list is the list you intend to retire, run again, then put the ceiling back.

Set ``disableUnlinkedUsers`` back to ``0`` the same day. Reconciliation never passes this flag, so a forgotten ``1`` does not by itself disable stragglers later. The sync command will, the next time someone adds ``--disable-unlinked``. Take the flag out of any scheduled command.

.. _preset-strict:

Preset — Strict directory synchronization
========================================

After linking, verifying role maps, and testing recovery, allow managed account disabling. Schedule the Community command with ``--apply --disable-missing`` only after the audit and limits have been accepted. Keep unlinked disabling off. Community does not implement continuous session governance. Do not disable local password login until the recovery procedure and native Sudo Mode have been tested.

.. _preset-jit:

Optional path — account created at first sign-in
=================================================

Some organizations want a backend user to appear the moment a person with the right role signs in, and they do not want the directory job to create users.

.. list-table::
   :header-rows: 1
   :widths: 34 22 44

   * - Setting
     - Value
     - Consequence
   * - ``createUserOnLogin``
     - 1
     - The Microsoft sign-in may create the local user.
   * - ``createMissingUsers``
     - 0
     - The directory job does not create users.
   * - ``updateUserOnLogin``
     - 1
     - The same sign-in, and **Resynchronize**, refresh groups and the administrator flag.
   * - Role gate (2.0.0)
     - a mapped role or ``typo3.admin``
     - Without that, the sign-in is refused and no local user is created.
   * - ``disableDefaultLogin``
     - 0 during migration, 1 when ready
     - Same recovery rules as the other presets.

In 1.0.0 this path could also drop the person into ``defaultGroupUids`` when they had no mapped role. In 2.0.0 that fallback does not exist. Create the role map first.

This path does not see the mass-disable ceilings at the moment of creation, because creation happens for one person, inside the login. Keep the directory job enabled with ``disableMissingUsers`` when you are ready for leavers to be disabled. Session governance, once on, still applies to the session they just opened: the next reconciliation records the grant, and a later withdrawal closes it under the 2.0.0 rules.

Sudo Mode
=========

Before enforcing Microsoft-only sign-in, test Sudo Mode with a fresh Entra
session and test native verification with a local recovery account. See
:ref:`sudo-mode`. Do not remove the recovery account or disable Sudo Mode.
