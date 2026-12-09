.. _lex-microsoftentrasetup-multienvironment:

Multiple environments
=====================

Prefer a separate app registration, enterprise application, secret, role assignments and consent review per DEV, QA and production environment. Each app registration represents one security boundary and TYPO3 configuration. The isolation limits the impact of leaked credentials or unintended assignments. It also makes credential rotation and audit evidence easier to attribute.

Use dedicated test identities and a copied, sanitized database where feasible. Never copy a production secret into an untrusted development environment. A shared registration can technically hold several Web redirect URIs, but it also shares credentials and role assignments; assess the resulting cross-environment exposure before choosing that model.

Review Premium governance policies and authentication contexts for each environment independently. Do not reuse an acceptance test as proof of production policy behavior.
