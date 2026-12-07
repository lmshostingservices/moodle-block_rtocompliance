# Changelog

## 1.0.8 - 2026-12-07

- Store release of the 1.0.7 fixes. 1.0.7 was tagged on GitHub but never reached the lms-labs.com store, so it is released again under a new number. Also tidies the code so it passes Moodle's own plugin checks (code style, documentation and build files only; no change to how it works). Nothing to do after upgrading.

## 1.0.7 - 2026-12-07

- Fixed: the block could not be installed on any Moodle site. Its dependency asked for RTO Compliance Manager version 2026050500127, a 13-digit number no release can reach. It now asks for 2026050500 (RTO Compliance Manager 4.4.47 or later).
- Supported Moodle versions now include 5.3. Nothing for site administrators to do.
- README now describes the block.

