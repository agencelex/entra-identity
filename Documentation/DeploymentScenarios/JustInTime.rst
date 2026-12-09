.. _lex-deploymentscenarios-justintime:

Just-in-time provisioning
=========================

Set ``backend.createUserOnLogin=1`` after mapping at least one ordinary role and validating the admin role. Keep scheduled creation off if you want creation only at sign-in. Use an assigned new pilot identity with no matching local account; verify exactly one new account is created and that a user without a valid role is refused. Test collisions and keep local login during rollout. JIT creation is outside the bulk directory audit and thresholds. Use scheduled synchronization if you also need account lifecycle updates after sign-in.

..  include:: /_Includes/Premium/sessions.rst.txt
