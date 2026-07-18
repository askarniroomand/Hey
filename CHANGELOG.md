# Changelog

All notable changes to Hey AI are documented here.

Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)  
Versioning: [Semantic Versioning](https://semver.org/)

## [Unreleased]

### Planned
- Expand automated API and Android tests in CI
- Full English maintainer README parity
- Dependabot + CodeQL on default branch
- Reduce duplication between `backend/` and `hosting/public_html`

---

## [1.0.1] - 2026-07-16

### Added
- Public open-source release under MIT
- Android app (Kotlin + Jetpack Compose)
- PHP 8.3 modular backend with JWT auth
- MySQL schema, migrations, seeds
- Admin panel (users, ads, notifications, AI center, backups)
- DevDasht AI natural-language Persian reminders
- Triple calendar support (Jalali · Gregorian · Hijri)
- Multi-layer alarms (fullscreen, vibration, flash, TTS, FCM)
- Interactive GitHub Pages demo
- Sample release APK under GitHub Releases
- SECURITY.md, CONTRIBUTING.md, issue & PR templates
- Hosting package for shared hosts

### Fixed
- Rebrand assistant naming to Hey / DevDasht AI (remove incorrect legacy branding)

### Security
- Secrets excluded via `.gitignore`
- Example-only Firebase / env templates in repository

---

## [1.0.0] - 2026-07-16

### Added
- Initial public open-source snapshot

[Unreleased]: https://github.com/askarniroomand/Hey/compare/v1.0.1...HEAD
[1.0.1]: https://github.com/askarniroomand/Hey/releases/tag/v1.0.1
[1.0.0]: https://github.com/askarniroomand/Hey/releases/tag/v1.0.0
