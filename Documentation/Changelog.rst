Changelog
=========

2.0.0: split the original backend extension into Community and Premium. Fresh installation only; no historical extension upgrade wizard. Candidate pending qualification.

Sudo Mode (2.0.0)
==================

Add interactive Microsoft reauthentication for Sudo Mode, preserving native
access claims and access grants. Introduce a replaceable strategy contract
for additional authentication requirements. Requires TYPO3 13.4.13 or newer
within the 13.4 branch.

Add a PSR-3 audit log of Sudo decisions with fixed reason codes and no secrets,
and ``backend.sudoMode.missingOriginPolicy`` (``native`` or ``refuse``) for
linked accounts whose session has no recorded Microsoft origin. The fallback to
native verification is now always logged.
