# Security Policy

## Secrets that must never be committed

| Secret | Location | Example / placeholder only |
|--------|----------|----------------------------|
| App keys, JWT, DB password, One-API token, FCM | `backend/config/.env` | `backend/config/.env.example` |
| Hosting env | `hosting/public_html/hey/config/.env` | `.env.example` |
| Android SDK path | `android/local.properties` | local only |
| Release keystore | `android/keystore.properties` + `*.jks` | never commit |
| Firebase client config | `android/app/google-services.json` | use `google-services.json.example` |

The root `.gitignore` blocks `**/.env`, keystores, `google-services.json`, APKs, logs, and upload/storage runtime files.

## AI tokens

- **One-API / OpenAI-style tokens stay on the server only.**
- The Android app never embeds API keys; all AI calls go through the PHP backend.

## Reporting a vulnerability

If you find a security issue (leaked credentials, auth bypass, injection, etc.):

1. **Do not** open a public issue with exploit details.
2. Contact the maintainer privately (GitHub Security Advisory or Telegram support listed in README).
3. Allow reasonable time for a fix before public disclosure.

## Rotating credentials

If a secret was ever exposed:

1. Revoke/rotate the token (One-API, JWT secret, DB password, FCM, keystore if needed).
2. Update production `.env` only on the server.
3. Redeploy / restart PHP workers as needed.
4. Force-logout sessions if JWT secret changed.
