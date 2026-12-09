.. _lex-gettingstarted-requirements:

Requirements
============

Use TYPO3 13.4.13 or newer within 13.4, or the 14.3 branch, on PHP compatible with the package's ``^8.3`` constraint. Composer must resolve all TYPO3 dependencies. The extension directly requires PHP fileinfo, GD and OpenSSL; also meet TYPO3's own requirements. Composer installs the declared JWT library (``firebase/php-jwt`` ^6.11 or ^7.0.2), OAuth provider (``thenetworg/oauth2-azure`` ^2.2) and Illuminate Collections (^12.69). The package also requires the TYPO3 Fluid, Frontend and Setup components; this does not enable frontend authentication. Use HTTPS, a working database and FAL storage for profile images, correct external URL/proxy settings, accurate server time and access to Microsoft public-cloud authentication and Graph endpoints.

Obtain an authorized Entra app administrator and TYPO3 system maintainer; coordinate the credential handoff, application roles, test accounts and security review. Microsoft licensing for group assignment and Conditional Access is separate from the TYPO3 extension. Review applicable licenses and tenant policies with the Entra team.
