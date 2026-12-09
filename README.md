<p align="center"><img src="Documentation/_Images/Brand/CommunityLogo.png" alt="LEX Identity & Access Community" width="360"></p>

# LEX Identity & Access for TYPO3 — Community

**Beyond SSO. Connect. Provision. Synchronize.**

Integrate Microsoft Entra ID (formerly Azure AD) with the TYPO3 backend. Automate the identity lifecycle of editors and administrators, align application roles with TYPO3 permissions and deploy account synchronization with operational safeguards.

**Free and open source · GPL-2.0-or-later · TYPO3 backend only**

**One identity platform. Two levels of control.** Community manages the identity and account lifecycle; Premium extends this foundation to Continuous Access Governance and a Conditional Access Strategy for sensitive operations. [Compare editions](Documentation/Premium/Compare.rst).

## Why LEX Identity & Access?

- Microsoft Entra backend sign-in with tenant-specific identity binding.
- Role-gated access, AppRole-to-group mapping and administrator privilege synchronization.
- Explicit linking of existing accounts and just-in-time or scheduled user provisioning.
- Profile and photo synchronization, controlled account deactivation and reactivation.
- Audit mode, synchronization reports, notifications and recovery-account safeguards.
- Microsoft reauthentication for native TYPO3 Sudo Mode, with short-lived one-time proofs, decision logging and a configurable missing-session-origin policy.

## Install

Requires TYPO3 13.4.13+ within 13.4 or TYPO3 14.3, PHP ^8.3 and PHP fileinfo, GD and OpenSSL. Use a Composer-based TYPO3 project and an HTTPS backend.

```bash
composer require agencelex/entra-identity:^2.0
vendor/bin/typo3 extension:setup
vendor/bin/typo3 cache:flush
```

Extension key: `lex_entra_identity`. Explicitly keep `backend.disableDefaultLogin=0` while configuring and testing the integration. Do not enable bulk account changes before reviewing an audit and testing recovery access.

## Start with the documentation

| I want to… | Read |
|---|---|
| Install and validate the integration | [Getting started](Documentation/GettingStarted/Index.rst) |
| Configure the Microsoft app | [Complete Microsoft Entra setup](Documentation/MicrosoftEntraSetup/Index.rst) |
| Configure roles and synchronization | [TYPO3 configuration](Documentation/Configuration/Index.rst) |
| Assess security and residual risks | [Security and compliance](Documentation/Security/Index.rst) |
| Review Sudo verification | [Sudo Mode](Documentation/SudoMode/Index.rst) |
| Automate operations | [Operations](Documentation/Operations/Index.rst) |
| Find a role-specific reading path | [Learning paths](Documentation/LearningPaths/Index.rst) |
| Resolve issues | [Troubleshooting](Documentation/Troubleshooting/Index.rst) · [FAQ](Documentation/FAQ/Index.rst) |

See the [documentation index](Documentation/Index.rst) for the full manual. The reStructuredText manual uses the TYPO3 documentation renderer.

## Directory synchronization

After configuring Microsoft Graph application permissions and enabling the directory job, run an audit first:

```bash
vendor/bin/typo3 lex-entra-identity:sync-backend-users
```

Audit mode does not change accounts or photos but records a report and may send email. Review the results before applying. `--apply` can change accounts, including deactivating explicitly disabled Entra users even without `--disable-missing`. See the [command reference](Documentation/Reference/CLI.rst) for write flags and safeguards.

## One identity platform. Two levels of control.

| Community | Premium |
|---|---|
| Identity & Access Management | Continuous Access Governance |
| Connect. Provision. Synchronize. | Validate. Enforce. Revoke. |
| Account lifecycle, role mapping, Microsoft Sudo reauthentication | Additional authorization and active-session governance, plus Conditional Access Strategy for sensitive operations |

Premium builds on Community. Explore the [edition comparison](Documentation/Premium/Compare.rst), [Continuous Access Governance](Documentation/Premium/Governance.rst) and [Conditional Access Strategy](Documentation/Premium/ConditionalAccess.rst). [Contact Agence Lex](https://www.agencelex.com/contact) for a technical demonstration or commercial integration assistance.

Community relies on TYPO3's native session handling; account lifecycle management and active session governance are distinct. Microsoft policy and directory changes can propagate with delay.

## Development and support

See [Contributing](Documentation/Contributing/Index.rst). Report vulnerabilities privately to contact@agencelex.com. Do not include secrets or tokens in public reports.

```bash
composer validate --strict
composer test:php:unit
composer test:php:functional
composer analyse
```

The automated qualification workflow targets TYPO3 13.4 and 14.3 across PHP 8.3, 8.4 and 8.5, subject to Composer dependency resolution. Consult [GitHub Actions](https://github.com/agencelex/entra-identity/actions/workflows/qualification.yml) for commit-specific results. Unit and lightweight functional tests, including mock-based scenarios, complement PHPStan static analysis. Use the [security and deployment acceptance checklist](Documentation/Security/Validation.rst) to validate the integration against your TYPO3 installation and Microsoft tenant.

Developed and maintained by [Agence Lex](https://www.agencelex.com/). Independent integration; not affiliated with or endorsed by Microsoft.
