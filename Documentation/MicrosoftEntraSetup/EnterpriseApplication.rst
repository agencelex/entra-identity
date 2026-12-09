.. _lex-microsoftentrasetup-enterpriseapplication:

7. Restrict access and assign users
===================================

#. In the same tenant, open **Entra ID > Enterprise applications > All applications**. Select the enterprise application matching the client ID.
#. Open **Properties**. Review **Enabled for users to sign-in** and set **Assignment required?** to **Yes** for controlled access. Save. This complements, rather than replaces, TYPO3's own role gate.
#. Open **Users and groups > Add user/group**. Select the pilot user or an appropriate group. Under **Select a role**, choose the intended application role rather than Default Access. Select **Assign**.
#. Assign a pilot editor and a separately authorized administrator. Do not assign broad groups to the administrative role. Group assignment may require a Microsoft license; nested group membership is not expanded by the directory job.
#. Review the list of assignments and the actual user's direct memberships. Test an unassigned user, a user with only an invalid role, and an assigned user with a mapped role.
#. If external guests are required, assess policy and set the directory guest option deliberately; do not assume this is a tenant-wide guest sign-in block. Review Microsoft Conditional Access for authentication restrictions.

See `Manage application assignments <https://learn.microsoft.com/en-us/entra/identity/enterprise-apps/assign-user-or-group-access-portal>`__.
