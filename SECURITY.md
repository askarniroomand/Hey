# Security Policy

## Supported versions

| Version | Supported |
|:--------|:----------|
| `1.0.x` / `main` | ✅ |
| Pre-release forks | ❌ (best effort) |

## Reporting a vulnerability

**Do not open a public issue.**

Contact: Telegram [@MRROBOT_DT](https://t.me/MRROBOT_DT)

Include:
- Description and impact
- Reproduction steps
- Affected version / commit
- Whether user data is at risk

You should receive an acknowledgement within **72 hours**.

## Secrets that must never be committed

| Item | Reason |
|:-----|:-------|
| `.env` | DB credentials, JWT secrets, API keys |
| `google-services.json` | Firebase project keys |
| `*.jks` / keystores | App signing compromise |
| `keystore.properties` | Signing passwords |
| Production admin passwords | Account takeover |
| Real user exports | Privacy / legal risk |

Use `*.example` templates only.

## Secure deployment checklist

- [ ] Generate strong JWT secret (`openssl rand -hex 32`)
- [ ] Change default admin password on first login
- [ ] Disable directory listing on the web host
- [ ] Serve API over HTTPS only
- [ ] Restrict admin panel by network when possible
- [ ] Keep Android `minSdk` / dependencies updated
- [ ] Rotate FCM / OneAPI keys if leaked
- [ ] Store backups encrypted when they contain PII

## Application notes

- AI provider tokens must remain **server-side only**
- Rate-limit auth and AI endpoints
- Validate and sanitize uploads
- Prefer prepared statements for all SQL
- Do not log Authorization headers or refresh tokens

## Disclosure

Coordinated disclosure preferred. Credit offered in CHANGELOG if desired by the reporter.
