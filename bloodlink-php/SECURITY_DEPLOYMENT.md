# BloodLink security deployment notes

## Database and HTTPS

Set `BLOODLINK_ENV=production`, `BLOODLINK_DB_HOST`, `BLOODLINK_DB_NAME`, `BLOODLINK_DB_USER`, and `BLOODLINK_DB_PASS` in the Apache service environment. Production mode refuses to start when these settings are incomplete. Use a dedicated MySQL account restricted to the BloodLink database and the privileges needed by the deployed application; do not use MySQL `root`. Never commit actual credentials.

Terminate TLS at Apache or the trusted reverse proxy. Set `BLOODLINK_FORCE_HTTPS=1` when HTTPS terminates before PHP so session cookies retain the `Secure` flag. For Apache HTTPS virtual hosts, enable `SSLEngine on` and configure certificate/key paths supplied by the host. Redirect HTTP to HTTPS at the virtual-host level. Add HSTS only after HTTPS works for every hostname and subdomain served by that host.

Example Apache environment directives (set values in the service/vhost configuration, not in public web files):

```apache
SetEnv BLOODLINK_ENV production
SetEnv BLOODLINK_DB_HOST 127.0.0.1
SetEnv BLOODLINK_DB_NAME bloodlink
SetEnv BLOODLINK_DB_USER bloodlink_app
SetEnv BLOODLINK_DB_PASS replace-with-a-long-unique-secret
SetEnv BLOODLINK_FORCE_HTTPS 1
```

`backend/.htaccess` denies direct web access to backend files. Setup and migration scripts also reject non-local and production HTTP requests; use them only from a local development environment or the command line.

## Backups and schema changes

No production database was modified. Before applying any future SQL migration, create a timestamped `mysqldump` backup of the BloodLink database and verify that it can be restored to a separate database. Current hardening stores rate-limit state in the operating system temporary directory and writes audit events to the PHP/Apache error log, so it requires no database migration.

## Security headers and CSP

The application now sends a compatible CSP that permits its current inline scripts/styles, Leaflet from unpkg, Font Awesome, Google Fonts/Charts, OpenStreetMap tiles/geocoding, Google Maps embeds, and profile fallback images. Tighten `unsafe-inline` only after the inline handlers/scripts/styles are migrated to nonces or external files and the reports are verified. CSP has not been browser-tested in this environment.
