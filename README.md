# WeaveCMS

> **Lightweight, modular section-based CMS with flat-file & SQL support.**

WeaveCMS is a fast, modern and dependency-free content management system (PHP 8.0+), built for landing pages, craft businesses, portfolio sites and modular web presences.

## Highlights & Core Features

- **Modular sections:** Flexible page layout built from section types (Hero, Gallery, Courses/Events, About me, Free text) with free ordering.
- **Dual storage driver:** Choose between file-based flat-file storage (`data.json`) and a relational database (MySQL / MariaDB / SQLite via PDO).
- **Guided setup wizard:** Painless installation with system health check and optional sample data.
- **Multilingual (i18n):** Primary language selectable at first install, optional secondary languages with a frontend switcher.
- **Role-based multi-user system (RBAC):** Graduated permissions for administrator, moderator and content user.
- **Logo management & responsive engine:** Flexible logo (SVG/image/text) and reliable mobile usage on all devices.
- **Release packaging & update check:** ZIP/7z generator for full and update packages plus automatic remote version comparison.
- **Two-Factor Authentication (2FA TOTP):** Native RFC 6238 TOTP authentication with offline SVG QR code generator and one-time emergency backup codes.
- **Media Focal Point Selector:** Interactive 2D visual focal point selector with persistent `object-position` CSS handling across responsive crops.
- **Headless REST API & Webhooks:** Bearer token authentication and HMAC-SHA256 signed event webhook dispatcher for automated integrations.
- **Modular Forum & Webshop (Optional Standalone):** `weave-forum` and `weave-shop` can optionally run in standalone mode (`?page=forum` / `?page=shop` without the CMS navigation), with selectable color themes (`cms`, `forest`, `ocean`, `amber`, `midnight`), layout styles, admin-configurable feature toggles, a 4-tab standalone moderation center, per-item sales log (`CSV`), and live `Inventurmonitor`.
- **GDPR-friendly Maps, Video & Genealogy (`[map]`, `[video]`, `webtrees-genealogy`):** `[map]` (OpenStreetMap without API key or Google Maps) and `[video]` (local MP4/WebM or YouTube/Vimeo) with a 2-click privacy wrapper, plus same-server Webtrees family tree integration with chart selector, login/GDPR 2-click gate, and interactive shortcode generator.
- **Core Self-Updater with Obsolete-File Cleanup (`CoreUpdater`):** Atomic HTTPS/SHA-256 core updates with pre-update backup, rollback, versioned migrations, and safe cleanup of obsolete refactored core files via `obsolete_files.json` or `CoreUpdater::cleanupObsoleteFiles()`.
- **Downloads & Software Catalog (`tab_downloads.php`, `views/sections/downloads.php`):** Manage software releases, docs, and links with automatic descending version sorting (`version_compare`) or manual reordering across backend and frontend.
- **Security hardening:** CSRF protection, XSS prevention, brute-force & rate limiting, strict upload validation and security headers.
- **100 % plain PHP:** No heavy framework dependencies or build tools required on the server.

## Documentation, Community & Roadmap

- **WeaveCMS Community-Forum:** [https://weavecms.de/?page=forum](https://weavecms.de/?page=forum) – Fragen, Austausch, Release-Ankündigungen & Support
- **Feature catalog & update portal (Deutsch):** [`libs/docs/features.md`](libs/docs/features.md)
- **Feature catalog (English):** [`libs/docs/features_en.md`](libs/docs/features_en.md)
- **Plugin-Dokumentation & Referenz:** [`libs/docs/PLUGINS.md`](libs/docs/PLUGINS.md)
- **31-phase development roadmap:** [`libs/docs/roadmap.md`](libs/docs/roadmap.md)
- **Complete Changelog:** [`CHANGELOG.md`](CHANGELOG.md)

## Releases & Downloads (v1.3.6.2)

- 📦 **[WeaveCMS v1.3.6.2 Full Package](releases/weavecms-v1.3.6.2.zip)** (`releases/weavecms-v1.3.6.2.zip`, 12.98 MB) – Complete installation archive for new websites.
- 🔄 **[WeaveCMS v1.3.6.2 Update Package](releases/update-v1.3.6.2.zip)** (`releases/update-v1.3.6.2.zip`, 1.48 MB) – Core system files for upgrading existing installations.

## Changelog & Recent Updates

### v1.3.6.1 (10. Dezember 2026)

- 🖥️ **Vollbild-Admin-Seiten für Plugins (`admin/index.php`, `tab_plugins.php`, `admin.js`):**
  - Aktive Plugins mit Admin-UI öffnen über **„Öffnen“** nun eine vollbreite eigene Admin-Seite (`#tab-plugin-{slug}`) mit **„Zurück zu Plugins“**-Button statt im kleinen Karten-Drawer (inkl. automatischem Fallback für alle bestehenden Plugins).
- 🛒 **Weave Shop erweitert (`weave-shop`, `ShopCustomerManager`, `api/shop.php`):**
  - Frei konfigurierbare eigene Bezahlfunktionen (`manual`, `external_redirect`, `webhook`), Beobachtungsliste (Merkzettel) für Gäste & Kunden, Bestellverfolgung (`track_order` inkl. Tracking-Nummer), optionale Kontoanlage im Checkout sowie Kundenkonto mit Bestellhistorie, Passwort-geschützter Datenänderung und optionaler **2FA (TOTP)** (in allen 12 Sprachen).
- 📊 **Weave Analytics (`plugins/weave-analytics`):**
  - Cookielose, DSGVO-konforme Gesamtauswertung mit dynamischen Reitern je aktiviertem Plugin, exakten SEO-/Alt-Text-Trefferlisten, Wochentags-Verteilung, Handlungsempfehlungen, CSV/JSON-Export und Trennung zwischen Vollbild-Reports und kompakten Einstellungen.

### v1.3.5.3 (06. Dezember 2026)

- 🍪 **Hybrider Cookie-Hinweis & Einwilligungs-Banner (`CookieConsentManager`, `tab_impressum`, `PLUGINS.md`):**
  - Automatische Plugin-Erkennung (kompakter Hinweis bei nur technisch notwendigen Cookies, vollständiges Opt-In bei externen Integrationen wie `universal-integrations`), konfigurierbar im Backend unter *Impressum & Datenschutz* inkl. 3rd-Party-JS-API.
- 👥 **Forum-Verbesserungen (`weave-forum`, `weave-forum-users`):**
  - Echtes datenschutzfreundliches Gäste-Online-Tracking statt Zufallszahlen, Session-Deduplizierung bei Themen-Aufrufen sowie Aufrufzähler direkt im Themen-Header.
- 💡 **SMTP-Passwort-Hilfe & Downloads-WAF (`tab_security`, `tab_downloads`):**
  - `(?)`-Hilfetext für Gmail/GMX/Web.de sowie Base64-WAF-Kodierung bei Downloads.

### v1.3.5.2 (01. Dezember 2026)

- 📅 **Kurse & Workshops (`tab_courses`, `AdminController`):**
  - Interaktiver Kalender- & Uhrzeit-Picker (Einzelner Tag, Tag A bis Tag B, Nur Monat z. B. *März 2027*, Start-/Endzeit & Schnellvorlagen).
- 🖼️ **Impressionen vergangener Kurse (`GalleryHelper`, `tab_past`, `past_courses`):**
  - Auf gemeinsame Galerie-Engine umgestellt inkl. Mediathek-Auswahl, optionalem Titel/Beschreibung, Sortierung, Galerie-Layouts und Lightbox.
- 👤 **„Über mich“ mit Mediathek-Foto & freien `[img]`-Bildern (`tab_texts`, `about`, `MarkdownParser`, `grid_toolbar`):**
  - Foto direkt aus der Mediathek wählbar mit Links-/Rechts-Textumfluss oder zentrierter Darstellung sowie Größenwahl; zusätzlich `[img ...]`-Shortcode + Toolbar-Button für beliebig viele Bilder an der Cursor-Position.
- 🏷️ **Logo aus Mediathek & Zentriertes Galerie-Edit-Modal (`tab_design`, `tab_gallery`, `admin.js`):**
  - SVG/PNG/JPG-Logos direkt aus der Mediathek wählbar; Galerie-Bearbeitung als mittiges Overlay-Modal inkl. Beibehaltung der Scroll-Position nach dem Speichern.
- 🔐 **Forum & Verifizierung (`weave-forum`, `weave-forum-users`):**
  - Zweistufige E-Mail-Bestätigung (Schutz vor Mail-Link-Scannern), erneute Bestätigung bei E-Mail-Änderung im Profil, Selbst-Likes („Hilfreich“) blockiert, `autocomplete` & CSP-Fixes.

### v1.3.5.1 (28. November 2026)

- 🌐 **Phase 41 – Vollständige Plugin-Mehrsprachigkeit (`LanguageManager`, `plugins/*/lang/`):**
  - Automatisches Laden von Frontend- (`12` Sprachen: `da, de, el, en, es, fi, fr, it, nl, no, pt, sv`) und Admin-Übersetzungen (`de, en`) für alle 14 Plugins (196 Sprachkataloge) inkl. 3rd-Party-Plugin-Unterstützung und vollständiger UI-Verdrahtung in `weave-games` & `weave-forum`.
- 🗄️ **Phase 42 – Plugin-Datenbank-Schema-Lebenszyklus (`PluginSchemaManager`, `PluginManager`, `StorageManager`):**
  - Automatische Tabellenerstellung und Migration bei Installation, Aktivierung und Upgrade über `schema.sql`/`schema.json`, Tracking über `{prefix}plugin_migrations` sowie 1-Klick-Schema-Sync im Plugin-Manager.
- 🧾 **Shop PDF/ZUGFeRD/XRechnung & 🏷️ Weave Flohmarkt (`weave-shop`, `weave-fleamarket`):**
  - PDF/1.4- & EN-16931/ZUGFeRD/XRechnung-Rechnungen mit automatischem Mail-Anhang; vollständiger Flohmarkt mit Anbieter-Modi, EXIF-bereinigter Foto-Pipeline, Vor-Ort-Standplätzen, QR-Preisschildern, Ablauf-Automatik und Merkliste.
- 📊 **CMS- & Forum-Umfragen (`weave-polls`, `weave-forum`) & 📅 Kalender (`weave-calendar`):**
  - Multi-Poll-Shortcodes, eigenständige Forum-Umfragen in Themen/Beiträgen sowie hybrider Kalender mit `RRULE`-Serienterminen, Google/Microsoft/iCloud-Sync und `.ics`-Erinnerungen.

### v1.3.4.6 (26. November 2026)

- 🎮 **Weave Games – Externer Spiele-/App-Katalog & Galerie-Startseite (`plugins/weave-games/`, `api/games.php`):**
  - Eigene Spiele und Anwendungen (`HTML5/JS`, `WebAssembly`, `Rust → WASM`, `C++ → WASM`, `Java → Web`, `Native Rust/C++/Java`, `Web-App`) inklusive sicherem `.zip`- & Cover-Upload, isoliertem COOP/COEP-Runner für WASM-Threads und Startseiten-Layouts im Stil der Bildergalerie (*Ambient Blur*, *Raster*, *Showcase*, *Liste* + Lightbox-Player).
- 🗄️ **Globale Datenbank-Vererbung für alle Plugins (`StorageManager`):**
  - Zentrales Plugin-Daten-Backend (`{prefix}plugin_data` in MySQL mit automatischem JSON-Import & Fallback), sodass alle Plugins den bei der Installation gewählten Datenbanktreiber automatisch übernehmen.
- 💬 **Forum – Mitgliederprofile, Granulare Privatsphäre, PN-Postfach & E-Mail-Kontakt (`weave-forum`, `weave-forum-users`):**
  - Profilansicht nur für registrierte Mitglieder, individuelle Sichtbarkeit je Feld (inkl. E-Mail-Opt-in), Private Nachrichten, E-Mail-Kontaktformular, Admin-/Moderatoren-Unsichtbar-Modus sowie einmalige Bearbeitet-Anzeige mit Alias-Namen.
- 🎧 **Weave Helpdesk – Audit, Gruppierung & Kritisch-Alarme (`weave-helpdesk`):**
  - Sofort-Alarmierung per dringender E-Mail, SMS & WhatsApp bei Priorität *Kritisch*, Status *„Termin gesetzt“*, Aufgabentypen *Bestellung*, *Reklamation*, *Rückruf* (alphabetische Dropdowns), Gruppierung nach Firma/Benutzer, Button *„Geschlossene Tickets“*, Eingangs-Sortierung und auswählbare Stille-/Interne-Antwort-Option.

### v1.3.4.5 (25. November 2026)

- 🛡️ **Forum-Registrierung, Zitieren/Bearbeiten & Shortcode-Schutz (`plugins/weave-forum-users/views/register.php`, `plugins/weave-forum/views/forum_topic.php`, `plugins/weave-games/plugin.php`):**
  - Klickbarer Link auf *Datenschutzrichtlinien* öffnet ein eigenes DSGVO-Modal (`#forumPrivacyModal`) mit der im CMS gepflegten Datenschutzerklärung sowie Schnellzugang zum Slide-In-Menü *Impressum & Datenschutz*.
  - *Zitieren*- und *Bearbeiten*-Buttons übergeben Beitragstexte jetzt sicher UTF-8-Base64-codiert (kein JS-Syntaxfehler mehr durch Shortcodes/Sonderzeichen); `weave-games`-Shortcode schützt `<code>`/`<pre>`/HTML-Attribute.
  - Neuer **Überschrift (`H`)**-Button direkt neben **B** und **I** im Forum-Editor sowie komfortable **Inline-Beitragsbearbeitung** direkt im Beitrag in voller Breite inkl. Toolbar, Live-Vorschau und Markdown-Überschriften (`#`, `##`, `###`).
- 🎨 **Weave Games – Automatische Theme-Synchronisation (`plugins/weave-games/`):**
  - Gaming-Portal, Shortcode `[weave_games]` und Games-Sektion übernehmen nun automatisch das aktive helle oder dunkle WeaveCMS-Design (`data.json` & `weave_user_theme`).
- 🚀 **Space Orbit Arcade – 5-Level-Kampagne (`plugins/weave-games/assets/js/games.js`):**
  - 5 Level mit wechselnden Hintergründen (Weltraum → Asteroiden-Canyon → Planeten-Oberfläche → Planeten-Basis → Orbital-Zitadelle), kurvigen Seitenrändern, zerstörbaren Rand-Geschütztürmen, freiem 2D-Flug, unterbundenem Leertasten-Dauerfeuer, 4 einsammelbaren Waffen-Upgrades und schwereren 2-Phasen-Endbossen.

### v1.3.4.4 (24. November 2026)

- ⚖️ **Konfigurierbarer Sicherheits- & Haftungshinweis für Kurse/Workshops (`AdminController.php`, `tab_courses.php`, `views/sections/courses.php`, `views/partials/slide_contact.php`, `libs/js/main.js`):**
  - Neuer Einstellungsbereich im Kurs-Tab (`update_course_safety`) mit allgemein gehaltenem, § 309 Nr. 7 BGB-konformem Standard-Hinweistext und optionaler Pflicht-Bestätigung bei Kursanfragen.
  - Aufklappbare Inline-Detailbox im Kontaktformular verhindert versehentliches Schließen beim Anklicken des Hinweis-Links.
- 💬 **Forum-Plugin Fixes (`weave-forum` & `weave-forum-users`):**
  - MySQL-Kompatibilität in `ForumManager.php` (`PDO::ATTR_EMULATE_PREPARES => false` und `PDO::PARAM_INT`-Binding für `LIMIT ? OFFSET ?`), sodass Themen und Beiträge auch mit MySQL korrekt angezeigt werden.
  - Registrierungs-Robustheit in `ForumUserManager.php`, `plugin.php` und `views/register.php` (Aufräumen & Fehlermeldung bei fehlgeschlagenem Verifikations-Mailversand, Berücksichtigung von `registration_mode`, klare CSRF-Fehlermeldung).
- 🖼️ **Mediathek, Galerie & Downloads (`MediaManager.php`, `ImageUploader.php`, `views/sections/downloads.php`, `views/sections/gallery.php`, `tab_downloads.php`, `tab_media.php`, `tab_gallery.php`, `tab_past.php`):**
  - Unterordner-Migration für `thumbs/` & `medium/` inkl. Windows-ACL-Korrektur, Löschen von Galerie-Elementen direkt in *„Galerie verwalten & sortieren“*.
  - Download-Screenshots öffnen nun direkt in der Lightbox (`openLightbox(idxOrUrl)`), nutzen komprimierte Thumbnails und unterordner-sichere `./`-Pfade (`MediaManager::renderPictureTag()`).
  - Statischer In-Memory-Cache in `MediaManager::loadMeta()`, schnellere Hochformat-Erkennung in `gallery.php` und Thumbnail-/Medium-Vorschauen in den Admin-Modalen.

### v1.3.4.3 (23. November 2026)

- 🎨 **Kursübersicht-UI & Optionale Kursbilder (`tab_courses.php`, `AdminController.php`, `views/sections/courses.php`):**
  - Bestehende Kurse erhalten Nummerierungs-Badges (`#1`, `#2`, …), Status-Badges (*Buchbar*, *Ausgebucht*, *Inaktiv* inkl. freier Plätze), farbige `5px`-Akzentränder und alternierende Hintergründe.
  - Kurse können optional mit einem Bild aus der Mediathek verknüpft werden (kompakte `118 × 92 px`-Darstellung im Frontend ohne Klick-/Lightbox-Aktion; Unterordner-Pfade korrigiert).
- 🧹 **1-Klick-Bereinigung für Demo-/Testbilder (`tab_gallery.php`, `AdminController.php`):**
  - Neuer Button *„Demo-/Testbilder entfernen (N)“* entfernt alle Standard-Testbilder aus `gallery` und `past_courses` auf einmal, ohne eigene Uploads in `images/uploads/` anzutasten.
- ⚡ **Mediathek-Upload-Optimierung & Galerie-Thumbnails (`tab_media.php`, `MediaManager.php`, `views/sections/gallery.php`, `tab_past.php`):**
  - Clientseitige Bildverkleinerung großer Fotos vor dem Upload (`<canvas>`, max. `1600 px`) und sequenzieller Einzel-Upload verhindern Server-Limit-Fehler (`upload_max_filesize`/`post_max_size`).
  - `MediaManager::getThumbUrl()` lädt im Galerie-Raster komprimierte `medium`-Thumbnails (bevorzugt `.webp`), das Großbild folgt erst beim Klick in der Lightbox.
  - Mediathek-Auswahl auch für *„Impressionen vergangener Kurse“* ergänzt; leere Sektion wird im Frontend ausgeblendet; Live-Filter-Zähler und „Durchsuchen“-Dialog in der Mediathek korrigiert.

### v1.3.4.2 (14. November 2026)

- 🌍 **Vollständige Admin-Backend Internationalisierung (DE/EN):**
  - Alle fehlenden `__a()`-Schlüssel in `libs/lang/admin/de.json` und `libs/lang/admin/en.json` ergänzt (1.579 synchronisierte Schlüssel je Sprache).
  - `admin/index.php` (Login, CSRF, Rate-Limit, AJAX) sowie alle 185 statischen `$success_msg`/`$error_msg`-Meldungen in `libs/php/AdminController.php` lokalisiert.
  - `libs/php/QuickActionManager.php` (7 Kategorien, 30 Aktionen, 4 Presets) und zentrale Admin-Views (`login.php`, `tab_security.php`, `tab_users.php`, `tab_downloads.php`, `tab_media.php`, `tab_settings.php`, `partials/api_webhooks.php`) auf `__a()` umgestellt.
  - `window.WeaveI18n` in `admin/views/header.php` integriert und `confirm()`/`alert()`-Dialoge in `libs/js/admin.js` sowie Inline-Skripten lokalisiert.

### v1.3.4.1 (10. November 2026)

- 🚀 **Autonomes 3rd-Party Plugin-Update-System (`libs/php/PluginUpdater.php`):**
  - Jedes Plugin kann unabhängig vom CMS-Kern nach Updates suchen und sich per 1-Klick aktualisieren, ohne das gesamte CMS updaten zu müssen.
  - Deklaration via `"github_repo": "owner/repo"` oder `"update_url": "https://..."` in `plugin.json`.
  - **Sicherheit & Integrität:** HTTPS-Download (Native CA), Zip-Slip-Schutz, automatische Erkennung verschachtelter GitHub-Zipball-Verzeichnisse (`<owner>-<repo>-<sha>/`), optionale SHA-256 Validierung (`SHA256: <hash>`) und Core-Kompatibilitätsprüfung via `requires_core` (`PluginManager::isCoreCompatible`).
  - **Pre-Update-Backup & Rollback:** Automatisches ZIP-Backup unter `backups/plugins/plugin_<slug>_<datum>_v<alt>.zip` vor jedem Überschreiben mit sofortigem automatischem Rollback im Fehlerfall.
  - **Admin-UI:** Globaler Button *„Updates prüfen“*, *„Update prüfen“* je Plugin, Update-Banner mit Versionssprung, Changelog-Link und 1-Klick-Installationsbutton.
- 📚 **Entwickler-Dokumentation für Plugins:**
  - Ausführlicher Leitfaden in [`libs/docs/PLUGINS.md`](libs/docs/PLUGINS.md) und [`plugins/README.md`](plugins/README.md) zu Manifest-Konfiguration, GitHub Releases, Assets, Prüfsummen und Update-Lifecycle.
- 🧪 **Neue Test-Suite für Plugin-Updates:**
  - Automatisierte Test-Suite [`tests/test_plugin_updater.php`](tests/test_plugin_updater.php) (28 von 28 Tests bestanden).
- 🐛 **CoreUpdater Pfad-Freigabe & Plugin-Synchronisation:**
  - `'plugins/'` und `'.htaccess'` in `CoreUpdater::CORE_PATHS` aufgenommen; neue Methode `CoreUpdater::syncMissingOfficialPlugins()` zur 1-Klick-Nachinstallation fehlender offizieller Plugins.
  - Automatisierte Test-Suite [`tests/test_core_updater.php`](tests/test_core_updater.php) (27 von 27 Tests bestanden).

### v1.3.4 (9. November 2026)

- 🎮 **Weave Games Plugin (`plugins/weave-games/`):**
  - **Online-Spielerverwaltung & Authentifizierung:** Registrierung, Login, Rollen (`player`, `moderator`, `admin`), Whitelisting und API-Token-Generierung (`gtkn_...`).
  - **Client-Update-Rollout & Patch-Verteilung:** Release-Kanäle (`stable`, `beta`, `nightly`), Plattform-Filter (Windows x64, Linux x64, macOS ARM/Intel), semantische Versionsprüfung (`version_compare`), SHA256-Prüfsummen und Pflichtupdate-Flags.
  - **Server-Management & Remote-Steuerung:** Dedizierte Serverinstanzen für eigene Game-Server und externe Spiele, Live Socket-Ping mit Latenzanzeige (ms), lokale Prozesssteuerung (`proc_open`) sowie Remote-Execution via SSH (`ssh2_exec` / CLI SSH).
  - **Frontend-Portal & Web-Gaming:** Reaktives Dark Gaming Portal (`?page=games`), Client-Download-Bereich, Live-Servermonitor und direkt spielbares HTML5/WebGL Canvas-Arcade-Game ("Space Orbit").
  - **Headless REST API (`/api/games.php`):** Endpunkte für Versionsprüfung (`check_update`), Manifest (`get_manifest`), Auth (`login`, `register`, `verify_token`) und Server-Status (`server_status`).
- 🎧 **Weave Helpdesk Plugin (`plugins/weave-helpdesk/`):**
  - Vollwertiges Ticket- und Supportsystem mit Mitarbeiter- und Kundenrollen, SLA/Inklusivminuten-Vertragsauswertung, Zeiterfassung pro Tätigkeit und Abrechnungsstatus.
  - E-Mail-Benachrichtigungen bei Ticketerstellung und Statuswechsel, mobile-optimiertes Frontend (`?page=helpdesk`) und anpassbare Pflichtfelder.
- 📚 **Dedizierte Plugin-Dokumentation (`docs/PLUGINS.md`):**
  - Vollständige Feature-Übersicht aller 6 WeaveCMS-Plugins: *Weave Games*, *Weave Shop*, *Weave Inventory*, *Weave Helpdesk*, *Webtrees Genealogy*, *Universal Integrations*.
- 🌐 **Mehrsprachigkeits-Audit (i18n):**
  - Vollständige Prüfung aller 12 Sprachen (`de`, `en`, `da`, `el`, `es`, `fi`, `fr`, `it`, `nl`, `no`, `pt`, `sv`) auf BOM-Freiheit und Ergänzung fehlender Navigations- und Button-Schlüssel.

- 🛡️ **Sandbox-Modus & Session-Isolation:**
  - **Reale Admin-Session-Sicherung:** Nahtlose Sicherung bestehender Administrator-Sitzungen (`weave_real_admin_backup`) beim Betreten der Sandbox und automatische Wiederherstellung beim Verlassen oder Pausieren.
  - **Modus-Umschaltung:** Neuer Modus „Normaler Bereich“ (`?demo=pause` / `?demo=0`) zum Inspizieren der Produktiv-Website ohne Löschung der aktiven Demo-Sitzung.
  - **Status-Banner:** Elegantes Top-Banner im Frontend und Backend mit Optionen für *„Demo fortsetzen“* (`?demo=resume`) und *„Demo verwerfen“* (`?demo=stop`).
  - **Vorausgefüllter & Gesperrter Demo-Login:** Im Login (`admin/views/login.php`) sind Benutzername (`admin`), Passwort (`demo-weave-2026`) und PIN (`0000`) schreibgeschützt vorausgefüllt; 2FA wird im Demo-Modus automatisch übersprungen.
  - **Anonymisiertes Kontaktpostfach (Nachrichten):** Vollständiges Verbergen realer Kundenanfragen und persönlicher E-Mail-Adressen im Demo-Modus. Es wird strikt genau eine einzige anonyme Testnachricht mit `testmail@test.de` angezeigt; Statusänderungen und Löschungen bleiben rein flüchtig in der Sitzung.
  - **Vollständige Dateisystem-Bereinigung:** Physisches Löschen temporärer JSON-Dateien und aller in der Demo hochgeladenen Originalbilder inklusive abgeleiteter WebP/AVIF-Varianten (`_thumb`, `_medium`, `_large`).
- 🔒 **Sicherheits-Audit & Sandbox-Breakout-Prävention:**
  - **Kritische Backend-Aktionen gesperrt:** Backup-Restore (`restore_backup`, `upload_restore`), Backup-Erstellung/Löschung, Core-Updates (`CoreUpdater::run()`) und Datenbank-Migrationen sind im Sandbox-Modus hart blockiert.
  - **Schutz echter Produktivmedien:** Löschung in der Mediathek (`MediaManager::delete()`) auf Dateien der aktuellen Demo-Sitzung beschränkt; reale Medien sind geschützt.
  - **E-Mail-Schutz:** Kontaktformular (`send_mail.php`) und SMTP-Tests simulieren Erfolg ohne echten E-Mail-Versand.
- 🌐 **Behebung des Sprachkatalog-Bugs (UTF-8 BOM Hotfix):**
  - **BOM-Bereinigung:** UTF-8 BOM aus `libs/lang/admin/de.json`, `en.json`, `AuthManager.php` und `login.php` entfernt.
  - **LanguageManager gehärtet:** Automatisches Ausfiltern von BOMs; alle 1.248 Übersetzungsschlüssel im Admin-Dashboard laden wieder fehlerfrei.

### v1.3.3 (31. Oktober 2026)

- 🔐 **Zwei-Faktor-Authentifizierung & Backup-Codes (Phase 29):**
  - **Natives RFC 6238 TOTP:** Vollständig integrierte 2-Faktor-Authentifizierung (`TotpManager`) für Administratoren und Redakteure ohne externe Cloud-Abhängigkeiten.
  - **Autarker SVG-QR-Code-Generator:** Direkte Generierung des Einrichtungs-QR-Codes im Browser für Authenticator-Apps (Google Authenticator, Microsoft Authenticator, 1Password, Bitwarden, Aegis) – 100 % datenschutzkonform ohne externe Google-Chart-APIs.
  - **Notfall-Backup-Codes:** Automatische Generierung von 8 kryptografisch sicheren Einmal-Codes (SHA-256 gehasht) mit 1-Klick-Download (`.txt`) und Zwischenablage-Kopieren für Notfall-Logins.
  - **2FA-Status & Verwaltung:** 2FA-Einrichtung direkt im eigenen Benutzerprofil (`tab_users.php`), visuelle Status-Badges in der Benutzerverwaltung und interaktiver 2FA-Bestätigungs-Screen beim Login (`login.php`).
- 🎯 **Visueller Medien-Fokuspunkt-Wähler (Phase 30):**
  - **Interaktiver 2D-Fokuspunkt-Editor (`MediaManager`):** Visuelles Fadenkreuz zur pixelgenauen Festlegung des Bildfokus (`focus_x`, `focus_y` von 0–100 %) direkt im Mediathek-Detaildialog (`tab_media.php`).
  - **Automatisches Responsive-Templating:** Intelligente Berechnung responsiver CSS-Regeln (`object-position: X% Y%`) via `MediaManager::getFocusPosition()` und `MediaManager::getFocusStyle()`.
  - **Nahtlose Template-Integration:** Automatische Ausrichtung in Galerie (`gallery.php`), Blog (`blog.php`), Team-Karten (`team.php`) und Sektions-Teasern verhindert ungewollten Beschnitt wichtiger Bildbereiche.
- 💬 **Foren-Erweiterung, Gast-Datenschutz & Registrierung (`weave-forum-users` & `weave-forum`):**
  - **Double-Opt-In E-Mail-Bestätigung:** Neue Mitglieder erhalten nach der Registrierung eine E-Mail mit kryptografischem Aktivierungs-Link; das Konto wird erst nach erfolgreicher Token-Verifizierung für den Login freigeschaltet.
  - **Rechtsverbindliche Richtlinien- & DSGVO-Zustimmung:** Pflicht-Zustimmung zu anpassbaren Foren-Richtlinien (im responsiven Modal-Dialog) sowie Datenschutz und DSGVO (Art. 6 Abs. 1 lit. a) bei der Kontoerstellung.
  - **Alias-System & Profil-Privatsphäre:** Öffentlicher Alias für Administratoren und Moderatoren; granulare Datenschutzeinstellungen für Mitglieder (Signatur, Beitragszähler, Registrierungsdatum, Online-Status).
  - **Strikter Gast-Schutz:** Automatische Maskierung persönlicher Profildaten und Benutzernamen für nicht angemeldete Besucher im gesamten Forum.
  - **Vollbreiter Themen-Editor:** Kunena-inspiriertes Formularlayout mit integrierter Markdown-Symbolleiste und Live-Vorschau.
- 📦 **Download-Manager, MySQL-Test & System-Härtung:**
  - **Mediathek-Auswahl in Downloads:** Vorhandene Dateien direkt aus der Mediathek für Software- und Dokumenten-Downloads auswählen mit automatischer Größen- und Formatermittlung.
  - **Mehrsprachige Shortcodes (`[downloads]`):** Zuverlässige Sprachfilterung für übersetzte Download-Titel und Beschreibungen.
  - **Live-MySQL-Verbindungstest:** Datenbankkonfigurations-Maske mit AJAX-Verbindungstest und automatischer Speicherung in `config.local.php`.

### v1.3.2 (29. Oktober 2026)

- 🏷️ **Globale Taxonomien & Modulübergreifendes Tagging (Phase 28.1):**
  - **Zentrale Schlagwort-Engine (`TaxonomyManager`):** Aggregiert und normalisiert Tags modulübergreifend aus Blogartikeln, Einzelseiten, Kursen, Galerie-Einträgen und Downloads mit konsistentem Slugify-Verfahren (`ä`->`ae`, `ö`->`oe`, `ü`->`ue`, `ß`->`ss`).
  - **Responsive Tag-Archivseiten im Frontend (`?tag={slug}`):** Strukturierte Archivansicht mit Trefferzähler, Modul-Kategorisierung (Blog, Einzelseiten, Kurse, Galerie, Downloads), Schnellfilter-Cloud und dynamischer Lokalisierung via `LanguageManager::t()`.
  - **Interaktives Tagging im Adminbereich:** HTML5 Datalists und Klick-Badges in Blog- und Einzelseiten-Formularen für blitzschnelle Schlagwort-Vorschläge und Autovervollständigung.
- ⚙️ **Custom Fields Manager (Phase 28.2 & 28.3):**
  - **Frei definierbare Zusatzfelder:** Konfiguration individueller Datenfelder für Seiten (`pages`), Blog (`blog`), Kurse (`courses`) und Downloads (`downloads`) direkt im Administrationsbereich unter *Darstellung & Design* (`tab_settings.php`).
  - **7 flexible Datentypen:** Einzeiliger Text (`text`), Mehrzeiliger Text (`textarea`), Zahl (`number`), Schalter/Checkbox (`boolean`), Webadresse (`url`), Datum (`date`) und Datei/Pfad (`file`) mit Pflichtfeld-Prüfung (`required`), Platzhaltern und Hilfetexten.
  - **Typsichere Validierung & Speicherung:** Automatische Validierung über `CustomFieldManager::extractAndValidate()` beim Speichern von Inhalten.
  - **Dynamisches Frontend-Templating:** Globale Helfer `get_custom_field($item, $key, $default)` und `render_custom_fields($item, $module)` für automatische Attributlisten sowie Anzeige klickbarer Tag-Badges auf Blog- und Einzelseiten.
- 📐 **Visueller Spalten- & Grid-Builder (Phase 27):**
  - **Grid-Shortcodes (`[grid]` / `[col]`):** Modulare Mehrspaltigkeit (50/50, 3-Spalten, 1/3-2/3, 2/3-1/3) im Einzelseiten-Editor auf Basis reiner, schlanker CSS-Grids ohne externe Frameworks mit automatischem Mobile-Stacking und Verschachtelungsschutz.
  - **Preset-Vorlagen & Shortcode-Boxen:** Hero-Teaser, Testimonial-Card, Call-to-Action und moderne `[box]`-Shortcodes.
  - **Responsive Breakpoint-Vorschau:** Interaktives Modal mit `<iframe>` zur Live-Vorschau in Desktop- (1200px), Tablet- (768px) und Smartphone-Ansicht (375px).
- 🌐 **Vollständige Mehrsprachigkeit (i18n):**
  - Sämtliche neuen Komponenten, Dialoge und Fehlermeldungen sind lückenlos in Deutsch und Englisch synchronisiert (`libs/lang/admin/de.json`, `libs/lang/admin/en.json`, `libs/lang/de.json`, `libs/lang/en.json`).


### v1.3.1 (28. Oktober 2026)

- 🌐 **Vollständige Backend-Mehrsprachigkeit (DE & EN):**
  - **Umfassende Lokalisierungskataloge:** Lückenlose Übersetzung aller Administrationsbereiche (Header, Login-Screen, Haupt- und Subnavigation, Dashboard-KPIs, Benutzerverwaltung, Schnellzugriffe, Statusmeldungen, Sicherheits-Audit, Backup-System und Bestätigungsdialoge) in `libs/lang/admin/de.json` und `libs/lang/admin/en.json` mit über 1.050 synchronisierten Schlüsseln (100 % Parität aller 1.056 Schlüssel).
  - **Login-Sprachumschalter:** Eleganter Sprachschalter auf der Login-Maske mit automatischer Session- und Cookie-Persistenz.
  - **Intelligente Fallback-Engine:** `LanguageManager::adminT()` und `__a()` mit automatischer Browser-Erkennung, Rollen-Fallback und dynamischer Platzhalter-Ersetzung (`{name}`, `{count}`, `{version}`).
- 👤 **Benutzerdefinierte Default-Sprache im Backend:**
  - **Persönliche Spracheinstellung:** Jeder Benutzer (Administrator, Moderator, Redakteur) kann seine bevorzugte Backend-Sprache (`de` oder `en`) festlegen.
  - **Nahtlose Live-Synchronisation:** Beim Klick auf den Sprachumschalter im Header wird die gewählte Sprache sofort im Benutzerprofil (`admin_lang`) gespeichert und auf aktive Sitzungen und Cookies übertragen.
  - **Benutzerverwaltung mit Sprach-Indikator:** Tabellarische Übersicht der gewählten Sprache inklusive pixelgenauer SVG-Länderflaggen und direkter Sprachauswahl beim Anlegen oder Bearbeiten von Benutzern.
- ⚡ **Custom Action-Hub & Dashboard-Schnellzugriffe (Phase 26):**
  - **Personalisierte Workflow-Kacheln:** Frei konfigurierbare Schnellzugriffe auf dem Dashboard mit Rollenprüfung (RBAC) und dynamischen Zähler-Badges (z. B. ungelesene Nachrichten).
  - **Aktionskatalog & 1-Klick-Presets:** Über 25 kuratierte Aktionen aus den Bereichen Content, Medien, Kommunikation, Design, System und Plugins sowie Vorlagen (*Allrounder*, *Redakteur*, *Administrator*, *Minimal*).
  - **Schwebende Sprach- & Seitenauswahl:** Schwebende Toolbar im Einzelseiten-Editor für bequemes Wechseln zwischen Sprachen und Seiten ohne langes Scrollen.

### v1.3.0 (27. Oktober 2026)

- 🖼️ **Zentrale Medienverwaltung & Asset-Manager (Phase 22):**
  - **Neuer Hauptreiter „Mediathek“:** Schneller Zugriff im Admin-Panel auf alle hochgeladenen Bilder, Grafiken, Vektoren und Dokumente mit dynamischen Kennzahlen für Dateianzahl, Speicherplatzbelegung und Formatanteile.
  - **Umschaltbare Kachel- & Listenansicht:** Interaktive Asset-Cards mit 1-Klick-Kopieren für Web-URLs, Markdown-Tags (`![Alt](url)`) und HTML5 `<picture>`-Code sowie detaillierte Tabellenansicht mit Filterung (Bilder, Dokumente, Vektoren), Live-Suche und Sortierung.
  - **Detail- & Barrierefreiheits-Modal:** Pflege von Alt-Texten und Titeln für verbesserte Zugänglichkeit (Screenreader) und Google-Bildersuche, gespeichert in `data/media_meta.json`.
- ⚡ **Moderne Bild-Pipeline mit WebP & AVIF:**
  - **Automatische Next-Gen-Konvertierung:** Erzeugt beim Upload via PHP `gd` komprimierte WebP- und AVIF-Versionen für maximale Ladezeiten und beste Google PageSpeed-Werte.
  - **Responsive Standardgrößen:** Automatische Generierung von skalierten Varianten (`thumb`: 350px, `medium`: 800px, `large`: 1400px) mit voller Alpha-Transparenzerhaltung.
  - **HTML5 `<picture>`-Helfer:** `MediaManager::renderPictureTag()` für standardkonformes, adaptives Laden mit modernstem Format-Fallback.
  - **Smarte Varianten-Isolierung:** Abgeleitete Formate bleiben als Varianten des Master-Bildes organisiert und werden beim Löschen des Originals rückstandslos mit entfernt.
- 📤 **Drag & Drop Mehrfach-Upload & 7Z-Archivunterstützung:**
  - Komfortabler Multi-Upload mit visuellem Fortschrittsbalken und automatischer Dateinamensbereinigung.
  - **Dateiformat-Strategie:** Unterstützung für `JPG, PNG, WebP, GIF, SVG, PDF, ZIP, 7Z` mit strikter Magic-Bytes-Prüfung (inkl. 7z-Signatur `37 7A BC AF 27 1C`); proprietäre Office-Formate zugunsten von sauberem PDF-Export konsequent ausgeschlossen.
- 🕒 **Content-Revisions & Entwurfsmodus (Phase 23):**
  - **Revisions-Historie & Unified Diff-Viewer:** Bis zu 25 Snapshots je Einzelseite und Blogartikel in `data/revisions/` mit farblich visualisiertem Zeilenvergleich (`+` hinzugefügt, `-` entfernt).
  - **1-Klick-Rollback:** Beliebigen früheren Stand mit einem Klick wiederherstellen inkl. automatischem Sicherheits-Snapshot des aktuellen Stands.
  - **Status-Workflow & Zeitgesteuerte Veröffentlichung:** Unterscheidung zwischen `published`, `draft` und `scheduled` mit sicherem kryptografischem Vorschau-Token (`?preview=...`) und Frontend-Vorschau-Banner.
- 🌐 **Vollständige Mehrsprachigkeit (i18n) im Backend:** Sämtliche neuen Mediathek- und Revisions-Elemente sind für Deutsch und Englisch übersetzt (`libs/lang/admin/`).

### v1.2.5 (27. Oktober 2026)

- 🌙 **Dunkelmodus-Überarbeitung & Kontrastoptimierung:** 
  - **Hintergrund-Abdunkelung:** Farbsystem um ein sattes Kohleschwarz (`--bg-dark: #0f0d0b`, `--bg-card: rgba(22, 19, 17, 0.95)`) ergänzt für ein harmonisches und blendfreies Leseerlebnis.
  - **Barrierefreie Überschriften & Akzente:** Dynamischer Wechsel der primären Akzentfarbe im Dunkelmodus auf leuchtendes Smaragdgrün (`--primary: #4ade80`, 11:1 Kontrastverhältnis) und warmes Pfirsich-Bernstein (`--accent: #f09a5c`), sodass Überschriften (`h1`–`h4`), Icons und Navigationstexte auf dunklem Grund nicht mehr verschwinden oder schwer lesbar sind.
  - **Vollständige Dark-Mode-Unterstützung aller Bereiche:** Optimierte dunkle Farbgebung für Navigationen (`header-nav`, `sidebar-nav`), Menü-Drawers (Mobil-, Kontakt- und Impressum-Slide-in), Hero-Karten, Galerie-Filterbuttons, FAQ-Akkordeons, Formularelemente und Spamschutz-Buttons.
- 🌐 **Intelligenter Sprachumschalter (Inline & Dropdown):**
  - **Kompakte Direktansicht:** Bei bis zu 3 konfigurierten Sprachen (z. B. DE, EN, IT) werden die Sprachen platzsparend nebeneinander als direkte Badges angezeigt.
  - **Automatisches Dropdown bei > 3 Sprachen:** Sobald mehr als 3 Sprachen aktiv sind, transformiert sich die Sprachauswahl automatisch in ein interaktives Dropdown-Menü im Header, in der Sidebar und im Mobilmenü.
  - **Status-Anzeige:** Der Button zeigt stets die aktuell ausgewählte Sprache mit Landesflagge und Sprachcode (z. B. `🇩🇪 DE ▾`); das Aufklappmenü listet alle aktiven Sprachen mit nativer Bezeichnung und visuellem Häkchen für die aktive Auswahl.
  - **Klick-Erkennung & Barrierefreiheit:** Leichtgängiges Auf- und Zuklappen via ARIA-Attributen und automatischem Schließen beim Klick außerhalb.

### v1.2.4 (26. Oktober 2026)

- 🗄️ **Forum SQLite-Storage & Migration:** Die 1-Klick-Migration zu SQLite (`data/forum.sqlite`) in `weave-forum` und `weave-forum-users` initialisiert die Datenbankdatei sowie sämtliche Tabellen (`users`, `categories`, `boards`, `topics`, `posts`, `likes`, `reports`, `subscriptions`, `audit_log`) und Indizes nun auch dann zuverlässig, wenn WeaveCMS im Flat-File JSON-Modus läuft und noch keine Foren-Dateien existierten.
- 🛡️ **Fehler- und Status-Reporting:** Detaillierte visuelle Erfolgs- und Fehlermeldungen bei der Speichermigration (`fuser_err` / `forum_err`), Erkennung der PHP-Erweiterung `pdo_sqlite` und integrierte Informationsbox zur serverlosen Zero-Configuration-Architektur von SQLite.
- 🖥️ **Admin-Navigation & Tab-Initialisierung:** Behebung des `switchTab is not defined` JavaScript-Fehlers bei Neuinstallationen im Flat-File JSON-Modus durch zuverlässige Sprachprüfung (`getCurrentLanguage()`) und optimierte Skript-Reihenfolge im Head.
- 📦 **Automatisierte Release-Synchronisation:** Neues CLI-Tool `tools/set_version.php` zur lückenlosen Synchronisation von Systemversionen (`config.php`, `Installer.php`), Generierung der Release-Pakete (`Full` und `Update`) sowie automatischer Aktualisierung der `README.md`.

### v1.2.3 (26. Oktober 2026)

- 🗄️ **Relationales MySQL/MariaDB-Schema:** Statt eines JSON-Blobs je Schlüssel legt der SQL-Treiber nun eigene Tabellen je Inhaltsbereich an (`gallery`, `courses`, `pages`, `faqs`, `team`, `users` …) mit lesbaren Spalten (`item_id`, `title`, `status`, `sort_pos`), `config` für Einstellungen/Texte/SEO und `lists` für Textlisten. Unbekannte Schlüssel (z. B. Plugins) landen in `documents`. Die Daten bleiben 1:1 kompatibel zum JSON-Modus; Altbestände aus `documents` werden beim nächsten Speichern automatisch überführt.
- 🧩 **Fehlende vs. leere Bereiche:** Bei MySQL wird zwischen nie vorhandenen und bewusst leeren Bereichen unterschieden – identisches Verhalten wie bei JSON.
- 🛠️ **Installer (MySQL):** Konkrete SQL-Fehlermeldungen statt Pauschalfehler, die Option „Datenbank automatisch erzeugen“ wird berücksichtigt, `config.local.php` wird erst nach erfolgreicher Tabellenanlage geschrieben.
- 🌐 **Vollständige Mehrsprachigkeit der Beispieldaten & Frontend-Texte:** Sämtliche mitgelieferten Beispieldaten (`data.sample.json`) für Galerie, Workshops, Blog, FAQ, Team, Preise, Downloads, Sektionen und Rechtstexte liegen nun vollständig übersetzt für Deutsch (`de`), Englisch (`en`) und Italienisch (`it`) vor. Frontend-Controller und Template-Views übersetzen sämtliche UI-Strings, Kategorien, Captchas und Metadaten konsistent ohne unerwünschte Fallbacks auf Deutsch.
- 📊 **Statistik:** `data/stats.json` wird nicht mehr ausgeliefert; neue Installationen starten mit leerer Besucherstatistik.
- 🔐 **PIN-Eingabe:** Keine Beispiel-Vorbelegung mehr im Installer und Admin-Login.

### v1.2.2 (25. Oktober 2026)

- 🛒 **Shop-Erweiterungs-Architektur (Add-on Plugins):** Leistungsfähiges Hook- und Filtersystem für Erweiterungs-Plugins (`shop_payment_gateways`, `shop_process_payment`, `shop_calculate_cart`, `shop_product_data`, `shop_admin_subtabs`, `shop_api_action`, `shop_email_order_data`, etc.). Ermöglicht nahtlose Integration von Dritt-Zahlungsanbietern, Rabatt-/Gutscheinsystemen, individuellen Produktfeldern und eigenen Admin-Tabs.
- 📚 **Shop-Entwicklerdokumentation:** Vollständige Referenz und Quick-Start-Guide in `plugins/shop/README.md` inklusive lauffähigem Beispiel-Plugin für Gutscheincodes.
- 🛡️ **SecurityManager Fix:** Einführung von `SecurityManager::getBaseUrl()` zur zuverlässigen URL-Ermittlung bei System-E-Mails und Webhooks.
- 📦 **Plugin-Versionierung:** Anhebung des Shop-Plugins auf v1.2.0.

### v1.2.1 (25. Oktober 2026)

- 🎨 **Design-Toolbar für Einzelseiten:** Schnellauswahl und 1-Klick-Einfügen von vordefinierten Trennern, Farbboxen und Überschriftarten direkt im Admin-Seiteneditor.
- ✂️ **Optische Trenner (Visual Dividers):** Farbverlauf-Linien (`divider-gradient`), zentrierte Icon-Trennlinien (`divider-icon`), leuchtende Glow-Linien (`divider-glow`), gepunktete und Wellen-Trenner.
- 📦 **Einfärbbare Div-Boxen & Cards:** Sanfte Farbtöne (`box-soft-primary`, `box-soft-success`, `box-soft-amber`, `box-soft-purple`), Dark-/Gradient-Cards und frei einfärbbare Boxen mit Farbwähler.
- 🏷️ **Vordefinierte Überschrift-Stile:** Akzent-Balken links, Farbverlauf-Unterstrich, Eyebrow/Kicker-Badges, Gradient-Schriftzüge und Icon-Headlines.
- 📏 **Responsiver Einzelseiten-Container:** Automatische Skalierung bis zu `var(--container-max-width, 1100px)` für großzügige 2-Spalten-Grids und Projekt-Karten.
- 🛠️ **MarkdownParser Entity-Fix:** Deaktivierung der Doppelkodierung (`double_encode = false`), sodass sowohl `&` als auch `&amp;` fehlerfrei als `&` im Browser angezeigt werden.

### v1.2.0 (25. Oktober 2026)

- 📋 Modernisiertes Aktive/Inaktive Sektionen Kanban-Board im Admin-Dashboard.
- 🛡️ Optionaler Spamschutz (Captcha/Rechenaufgabe) für den Kontakt-Drawer analog zum Impressum.
- 🌐 Optimierter Sprachwechsel ohne Reset auf das Dashboard.

## Installation

1. Download **[weavecms-v1.3.6.2.zip](releases/weavecms-v1.3.6.2.zip)** or copy the repository files to your web server (PHP 8.0+).
2. Open `install.php` in your browser and follow the guided setup wizard.

## License

Released under the [GNU General Public License v3.0](LICENSE).
