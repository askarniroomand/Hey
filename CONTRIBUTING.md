# Contributing to Hey AI

Thanks for helping improve **Hey AI** (DevDasht). This document is bilingual-friendly; English is the default for global review comments.

## Code of conduct

See [CODE_OF_CONDUCT.md](./CODE_OF_CONDUCT.md).

## Project layout

| Path | Role |
|:-----|:-----|
| `android/` | Kotlin + Jetpack Compose app |
| `backend/` | PHP 8.3 modular API |
| `admin/` | Web admin panel |
| `database/` | SQL schema, migrations, seeds |
| `demo/` | Static GitHub Pages demo |
| `docs/` | Architecture and API docs |
| `hosting/` | Shared-hosting deploy pack |
| `releases/` | Public sample APK artifacts |

## Ground rules

1. **Never commit secrets** — `.env`, `google-services.json`, keystores, real FCM keys, production DB passwords
2. Open an issue before large features
3. Prefer small, reviewable PRs
4. Update docs when behavior changes
5. Keep Persian RTL UX intact unless the issue is i18n expansion

## Setup

### Backend
```bash
git clone https://github.com/askarniroomand/Hey.git
cd Hey/backend
cp config/.env.example .env   # if present — otherwise follow INSTALL.md
# configure DB, then:
php -S localhost:8080 -t public
```

### Android
```bash
cd android
# Open in Android Studio
# Use google-services.json.example as a template only
./gradlew assembleDebug
```

### Demo
```bash
cd demo && python3 -m http.server 8080
```

Full instructions: [INSTALL.md](./INSTALL.md) · [HOSTING-GUIDE-FA.md](./HOSTING-GUIDE-FA.md)

## Commit style

```text
feat(android): add snooze chain for re-alerts
fix(api): validate reminder timezone edge case
docs: expand English installation section
test(api): cover JWT refresh
chore: remove unused admin asset
```

Use git author: `Askar Niroomand <your-email>` (or your real contributor identity).

## Pull requests

- Link the issue
- Describe UX impact (Android / admin / API)
- Attach screenshots for UI changes
- Confirm no secrets in the diff
- Note test plan

Use the PR template when present.

## Security reports

Do **not** file public issues for vulnerabilities.  
Follow [SECURITY.md](./SECURITY.md).

## License

Contributions are MIT-licensed with the project.
