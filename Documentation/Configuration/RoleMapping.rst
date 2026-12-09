.. _lex-configuration-rolemapping:

Map application roles to TYPO3 groups
=====================================

#. In TYPO3, create backend user groups with the permissions, mounts and module access appropriate for each editorial role. Verify the groups using a test account first.
#. As a TYPO3 administrator, create a root-level role mapping record (table ``tx_lexentraidentity_be_role_group_map``) through the backend record list at the root level. Select the intended active backend user group.
#. Enter the exact **AppRole value (claim "roles")**, for example ``typo3.editor``; optionally enter a note explaining its purpose. Save and enable the mapping. Add one record for each role/group pair; a role can map to more than one group through multiple records.
#. Check that the role value starts with ``backend.directorySync.appRolePrefix``. Check the special ``adminAppRole`` separately: it grants the TYPO3 admin flag without a mapping. Align the prefix and admin value before assigning users.
#. Link a pilot identity, sign in and inspect its actual group membership. Confirm a user with no valid mapped role cannot enter through the ordinary Entra path.
#. Review ``enforceAdminRole`` before rollout. When enabled, a linked ordinary administrator without the configured role can lose administrator privileges during updates. Protected accounts have additional safeguards; do not make a regular editor a protected account.

The extension replaces the groups managed by its role mapping and preserves local groups outside that mapping. The role gate checks a non-deleted, non-hidden mapping row and a positive group UID; it does not independently verify that the group is still active. Verify the actual group status and effective permissions. A hidden mapping remains in the managed group set, so its grant is withdrawn unless another live mapping grants the same group. A deleted mapping leaves the managed set; a previously assigned group can then be preserved as an unmanaged local group. Hide the mapping and synchronize/review the affected users before deleting it. Do not rely on deleting a map alone to revoke permissions. See :ref:`lex-security-securitymodel`.

..  include:: /_Includes/Premium/sessions.rst.txt
