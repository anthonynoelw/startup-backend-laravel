# Learnings & Hürden – Billion Dollar SaaS

## Learnings

- Pest ist das Standard-Test-Framework (alle neuen Tests in Pest, alte Tests migrieren)
- Filament Admin Panel benötigt explizite Dashboard-Page-Registrierung, sonst gibt es Routing-Probleme.
- Session- und Auth-Konfiguration (Guard, Middleware) müssen für Admin-Panel und API klar getrennt und getestet werden.
- Panel-Provider-Architektur von Laravel 12 ist anders als frühere Versionen (z.B. Middleware-Registrierung in bootstrap/app.php).
- Frontend-Build-Prozess (Vite, Tailwind, Breeze) muss von Anfang an sauber aufgesetzt werden, sonst entstehen schwer zu debuggende Fehler.
- User-Management (Rollen, Rechte, Registrierung) sollte von Anfang an mit spatie/laravel-permission und Factory-Seedern geplant werden.
- API-Versionierung und Sprachunterstützung (i18n) sind für Mobile-First-Apps Pflicht.
- SoftDeletes, ULIDs und Enums für alle Models erhöhen Sicherheit und Skalierbarkeit.
- Feature Flags (pennant) und Monitoring (health, sentry) frühzeitig einbauen.
- Tests (Pest, keine PHPUnit-Rohlinge mehr) und Static Analysis (Larastan, Pint) verhindern technische Schulden.

## Hürden

- Filament-Panel-Routing und Authentifizierung sind nicht selbsterklärend, Doku muss genau gelesen werden.
- Session-Driver (z.B. database vs. redis) kann zu Login-Problemen führen, wenn nicht korrekt konfiguriert.
- Breeze-Stack (API vs. Blade) muss zum Admin-Panel passen, sonst fehlen Views oder Auth-Routen.
- Panel-Provider-Registrierung und Resource-Discovery sind fehleranfällig, wenn manuell angepasst.
- Lokalisierung (Filament + Backend) ist aufwändiger als gedacht, besonders für Admin-UI.
- CI/CD und Deployment (Laravel Cloud) benötigen identische .env- und Locale-Settings wie lokal.

## Next Steps / Plan für neues Repo

1. Architektur-Blueprint für skalierbares SaaS (Domain-Driven, Multi-Tenancy optional, klare Layer)
2. Setup-Skripte für DDEV, Redis, Breeze (Blade+API), Filament, Pennant, Sentry, Health, Cashier, Backup
3. Seed: Admin-User, Rollen, Permissions, Demo-Daten
4. API: Versionierung, Auth, UserScope, SoftDeletes, ULIDs, Enums
5. Admin-Panel: User-Management, Feature Flags, Billing, Monitoring
6. i18n: Lokalisierung für Backend & Panel, User-Locale in DB
7. Tests & Static Analysis: Pest, Larastan, Pint, GitHub Actions
8. Doku: Setup, Deploy, Compliance (DSGVO), API-Contract (Scramble)

---

Diese Learnings und Hürden sollen als Basis für ein neues, sauberes und skalierbares SaaS-Repo dienen.
