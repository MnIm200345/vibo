# Vibo

Vibo ist eine Vue/Laravel-Webanwendung für lokale Events. Das vorhandene Demo-Design bleibt erhalten, aber die Daten kommen jetzt aus einem Laravel-Backend mit SQLite.

## Struktur

```txt
vibeo-4/
├── frontend/   Vue 3, Vite, Pinia, Leaflet
└── backend/    Laravel, SQLite, Sanctum, Mail, REST-API
```

## Backend Starten

```bash
cd backend
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Unter Windows muss der Ordner `backend/bootstrap/cache` existieren und beschreibbar sein. Falls Laravel dort einen Fehler meldet:

```powershell
mkdir bootstrap\cache
attrib -R bootstrap\cache
```

Die API läuft dann normalerweise unter:

```txt
http://127.0.0.1:8000/api
```

## Frontend Starten

```bash
cd frontend
npm install
npm run dev
```

Das Frontend läuft dann normalerweise unter:

```txt
http://localhost:5173
```

## E-Mail-Verifizierung

Für echte Verifizierungscodes muss in `backend/.env` ein echter SMTP-Zugang eingetragen werden. Ohne echte SMTP-Daten verschickt Laravel keine E-Mail.

Beispiel Gmail:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=deine@gmail.com
MAIL_PASSWORD=dein_google_app_passwort
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=deine@gmail.com
MAIL_FROM_NAME="Vibo"
VIBO_SHOW_DEBUG_CODE=false
```

Wichtig: Bei Gmail braucht man ein Google-App-Passwort, nicht das normale Google-Passwort. Das App-Passwort ohne Leerzeichen in `MAIL_PASSWORD` eintragen. Die echte `.env` darf nicht veröffentlicht oder mit Git geteilt werden.

E-Mail-Test:

```bash
curl -X POST http://127.0.0.1:8000/api/mail/test \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d "{\"email\":\"deine@email.de\"}"
```

Wenn SMTP fehlt oder falsch ist, gibt Vibo jetzt eine klare Fehlermeldung zurück. Es wird nicht mehr so getan, als wäre eine E-Mail gesendet worden.

## Wichtige Funktionen

- Registrierung mit E-Mail-Code
- Login und Logout
- Passwort zurücksetzen mit E-Mail-Code
- Events erstellen
- Events beitreten
- Events verlassen
- private Events mit Beitrittsanfrage
- Ersteller kann private Anfragen annehmen oder ablehnen
- Event-Ort mit Straße, Hausnummer, PLZ und Stadt
- Straßenvorschläge über Geocoding
- Leaflet-Karte mit echten Event-Markern
- Live-Standort über Browser-GPS
- Radius-Suche mit SQLite-kompatibler Distanzberechnung
- Matching mit echten Nutzerprofilen und Interessen, ohne erfundene Städte oder Fake-Entfernungen

## Standort

Die App fragt keine Stadt bei der Registrierung ab. Der Nutzer wählt den Standort später in der App:

- aktuellen Standort per GPS verwenden
- oder Stadt manuell eingeben
- Radius auswählen

Die Karte zeigt nur dann den Nutzerpunkt, wenn ein echter Standort gesetzt wurde.

## Prüfung Vor Der Präsentation

1. `composer install`
2. `php artisan config:clear`
3. `php artisan cache:clear`
4. `php artisan migrate --seed`
5. `php artisan serve`
6. In einem zweiten Terminal: `npm install && npm run dev`
7. Registrierung mit echter E-Mail testen.
8. Test-Mail optional über `/api/mail/test` senden.
9. Event mit echter Adresse erstellen und auf Karte prüfen.
10. Öffentliches Event beitreten/verlassen und privates Event mit Anfrage testen.
