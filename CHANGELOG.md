# WeaveCMS Changelog

Alle wichtigen Änderungen, Neuerungen und Sicherheits-Updates von WeaveCMS werden in dieser Datei chronologisch dokumentiert.

Das Format basiert auf [Keep a Changelog](https://keepachangelog.com/de/1.0.0/) und dieses Projekt folgt [Semantic Versioning](https://semver.org/lang/de/).

---

## [Unreleased]

### 🔐 Admin-Login: Eskalierender Brute-Force-Schutz & atomares Locking (`libs/php/SecurityManager.php`, `admin/index.php`)

- **Eskalierende Sperrstufen (`LOCKOUT_ESCALATION`):** Pro IP und Aktion (`admin_login` / `admin_pin`) eskalieren wiederholte Sperren nach jeweils 5 Fehlversuchen: **`15 Min.`** → **`1 Std.`** → **`24 Std.`** → ab Strike 4 **dauerhafte Sperre** bis zur manuellen Entsperrung (`SecurityManager::unblockIp()`).
- **Atomares File-Locking (`withRateLimitsLock`):** Read-Modify-Write auf `data/rate_limits.json` läuft exklusiv unter `flock(LOCK_EX)` (verhindert Race-Conditions bei parallelen Angriffen).
- **IPv6-`/64`-Grouping (`normalizeRateLimitIp`):** Verhindert Umgehung durch Adressrotation innerhalb eines IPv6-`/64`-Subnetzes.
- **URL-Dev-Bypass entfernt:** `?reset_rate_limit=1` aus `isRateLimited()` gestrichen; Entsperrung gezielt über `unblockIp()` / `listBlockedEntries()`.
- **HTTP-Statuscodes & Feedback (`admin/index.php`):** Sendet `HTTP 429` + `Retry-After` bei temporärer Sperre bzw. `HTTP 403` bei permanenter Sperre, nutzt einen einzigen Dateizugriff via `getRateLimitStatus()`, zeigt Restversuche per `__a()` sowie echte eskalierte Sperrdauer in Stunden/Minuten (auch in der Sicherheits-Alarm-Mail).
- **Verifikation:** `strike === 0`-Einträge verfallen nach Ablauf ihres Zeitfensters sauber; alle 27/27 Phase-17-Tests sowie die neuen Eskalations-/Regressionstests bestanden.

### 🛡️ Download-Schutz: Honeytrap & Bot-Blockierung (`api/download.php`, `views/sections/downloads.php`, `robots.txt`)

- **🍯 Unsichtbare Honeytrap:** Ein für Besucher und Screenreader verborgener Fallen-Link (`api/download.php?id=__hp_trap&hp=1`) sperrt auslösende Bot-/Scraper-IPs über `SecurityManager` für 60 Minuten (`HONEYTRAP_TRIGGERED`, HTTP `403`).
- **🤖 Crawler- & Scraper-Blockierung:** `api/download.php` blockiert bekannte Bots, Suchmaschinen, CLI-Clients und leere User-Agents jetzt vollständig mit `403 Forbidden` + `X-Robots-Tag: noindex, nofollow` (keine Dateiauslieferung und kein Zähler-Inkrement mehr).
- **🔑 Session-Token & Rate-Limit:** Download-Links tragen `rel="nofollow noopener"` sowie ein sitzungsgebundenes Token (`$_SESSION['weave_dl_token']`); ein Burst-Limit erlaubt max. `8` Downloads pro `60` Sekunden und IP (`429`).
- **🚫 `robots.txt` / `SeoManager::renderRobotsTxt`:** `/api/download.php` wird für reguläre Suchmaschinen-Crawler explizit ausgeschlossen (`Disallow: /api/download.php`).

### 🎨 Admin-UI: Einheitliche grafische Boxen für ältere Formulare (`admin/views/`)

- **📦 Formular-Sektionen in abgerundete Card-Boxen (`border-radius: 14px`) eingefasst:**
  - `admin/views/tab_impressum.php`: *Betreiber & Kontaktdaten*, *Rechtliche Angaben (§ 5 TMG)* sowie *E-Mail-Texte & Vorlagen* in eigene Boxen strukturiert.
  - `admin/views/tab_seo.php`: *Suchmaschinen-Grundlagen* (Meta-Title, Meta-Description, Keywords, Robots, Canonical URL) in einer Box gebündelt.
  - `admin/views/tab_past.php`: Upload-Formular (*Neues Foto hinzufügen*) in eine eigene Card-Box eingefasst.
  - `admin/views/tab_security.php`: *Bildupload-Verzeichnis & Speicherort* sowie die Felder *Neues Passwort / Neuer PIN-Code* in Boxen strukturiert.
  - `admin/views/partials/settings_navigation.php`: Bereich *Mehrsprachigkeit & Sprachenauswahl* in einer Box gekapselt.
  - `admin/views/tab_texts.php`: Alle 12 Text-Sektionen in der Hauptsprache sowie in allen Übersetzungs-Panels einheitlich in Sektions-Boxen unterteilt.

## [v1.3.6.2] - 14. Dezember 2026

### 📦 Downloads-Sortierung (`tab_downloads.php`, `views/sections/downloads.php`, `AdminController`, `AdminContentTrait`)

- ↕️ **Flexible Download-Sortierung für Backend & Frontend:**
  - Neuer Umschalter im Admin-Tab *Downloads*: **Automatisch (Version absteigend – neueste oben)** via semantischem `version_compare()` (`AdminController::sortDownloads()`) oder **Manuell** mit **Hoch/Runter**-Buttons (`move_download`) direkt an jeder Download-Karte.
  - Die gewählte Sortierung (`downloads_sort_mode`) wird sowohl im Backend als auch in der öffentlichen Download-Sektion (`views/sections/downloads.php`) angewendet (inkl. `de`/`en`-Admin-Übersetzungen).

### 💬🛒 Optionaler Standalone-Modus, Farb-Themes & Feature-Toggles (`weave-forum`, `weave-shop`, `FrontendController`)

- 💬 **Forum-Standalone, Themes & modulare Features (`plugins/weave-forum/plugin.php`, `admin/settings.php`, `views/forum_main.php`):**
  - Neuer optionaler **Standalone-Modus** (`standalone_mode`): Rendert `?page=forum` ohne CMS-Header/Hauptnavigation und ohne übrige CMS-Sektionen (inkl. kompaktem *Impressum & Datenschutz*-Link).
  - **5 wählbare Farb-Themes** (`theme_preset`: `cms`, `forest`, `ocean`, `amber`, `midnight`) sowie **3 Darstellungs-Stile** (`layout_style`: `classic`, `compact`, `cards`).
  - **Optionale Feature-Toggles** im Admin-Backend: Breadcrumb-Pfad (`show_breadcrumb`), *Aktuelle Themen* (`show_recent_tab`), *Suche* (`show_search_tab`), *Hilfe & FAQ* (`show_help_tab`), Umfragen (`allow_polls`) und Private Nachrichten (`allow_private_messages`).
  - **Moderne Standalone-Moderationszentrale (`views/forum_moderation.php`, `plugin.php`):** 4 klar getrennte Bereiche (*Meldungen*, *Themen-Status*, *Moderations-Protokoll / Audit-Log* und *Benutzerverwaltung* inkl. Suche/Filter, Verwarnung, Sperre, Rollenvergabe & DSGVO-Anonymisierung direkt im Forum).
- 🛒 **Shop-Standalone (unabhängig von der Galerie), Themes & Optionen (`plugins/weave-shop/plugin.php`, `admin/settings.php`, `views/shop_section.php`):**
  - Neuer optionaler **Standalone-Modus** (`standalone_mode`): Rendert `?page=shop` eigenständig ohne CMS-Hauptmenü (funktioniert auch, wenn die Shop-Sektion auf der Startseite deaktiviert ist).
  - **5 Farb-Themes** (`cms`, `forest`, `ocean`, `amber`, `midnight`), **3 Darstellungs-Stile** (`classic`, `compact`, `cards`) sowie optionale Toggles für Bezahlmethoden-Badges (`show_payment_badges`) und Kategorie-Filterleiste (`show_category_filter`).
  - **Einzelverkaufs-Protokoll (`ShopManager::getSalesLog`, `exportSalesLogCsv`):** Neuer Admin-Subtab *Verkaufsprotokoll* mit Suche/Statusfilter und CSV-Export pro einzelner verkaufter Artikelposition.
- 📦 **Inventurmonitor (`plugins/weave-inventory/InventoryManager.php`, `admin/settings.php`):**
  - Neuer Admin-Subtab *Inventurmonitor* (`getMonitorSnapshot()`) mit Bestandsampel (*Ausverkauft*, *Unter Meldebestand*, *OK*, *Unbegrenzt*), EK-Lagerwert, verkauften Stückzahlen aus dem Shop, letzter Lagerbewegung und Inventur-Abweichungen.
- 🗺️🎬 **Anfahrtskarten (`[map]`) & Video-Einbindung (`[video]`) mit DSGVO-2-Klick-Schutz (`MarkdownParser.php`, `scripts.php`, `grid_toolbar.php`, `admin.js`):**
  - `[map provider="osm|google" lat="..." lon="..." query="..." title="..."]` rendert OpenStreetMap (ohne API-Key) oder Google Maps hinter einer datenschutzfreundlichen 2-Klick-Vorschaukarte (inkl. sicherer Koordinaten- und `https://`-Validierung).
  - `[video src="..." title="..."]` bettet lokale MP4/WebM-Videos direkt DSGVO-frei per HTML5 `<video>` ein und lädt YouTube (`youtube-nocookie.com`) sowie Vimeo erst per 2-Klick-Bestätigung (mit Protokoll-Schutz gegen `javascript:`/`data:`).
  - Neue Schnell-Buttons (**Karte** & **Video**) in der Editor-Toolbar.
- 🧭 **Zentrale Standalone-Sektionsauflösung (`libs/php/FrontendController.php`):**
  - Gemeinsamer Standalone-Renderer für `forum` und `shop` inklusive Fallback, falls die Sektion nicht auf `single_page` oder in der Startseiten-Sektionsliste steht.
- 🌳 **Webtrees-Genealogie-Plugin ausgebaut & übersetzt (`plugins/webtrees-genealogy/`):**
  - Echte Server-Erkennung (`index.php`, `app/`, `data/config.ini.php`), Diagrammtyp-Auswahl (`individual`, `pedigree`, `hourglass`, `descendants`, `family_book`, `individual_list`), Login-Schutz (`require_login`), DSGVO-2-Klick-Vorschaltkarte (`privacy_gate` via `.weave-embed-card`), konfigurierbarer `token_param`, interaktiver Shortcode-Generator sowie Inline-Vorschau im Admin.
  - Vollständige i18n-Anbindung in **2** Backend-Sprachen (`de`, `en` – je 41 Schlüssel) und **12** Frontend-Sprachen (je 14 Schlüssel).
- 🧹 **Sichere Bereinigung veralteter Kern-Dateien beim Update (`libs/php/CoreUpdater.php`):**
  - Unterstützt eine optionale `obsolete_files.json` im Update-Paket sowie `CoreUpdater::cleanupObsoleteFiles()` für `libs/migrations/<version>.php`: zu löschende Alt-Dateien werden vorab im `pre_update_*.zip` gesichert, streng über `isAllowedPath()` gegen Nutzerdaten/Boot-Dateien geprüft und nach erfolgreichem Dateiaustausch inklusive leerer Elternordner entfernt.
- 🧩 **Code-Modularisierung (`AdminController`, `QuickActionManager`, `tab_pages.php`, `tab_settings.php`):**
  - `AdminController.php` in 3 Domain-Traits (`libs/php/admin/AdminSystemTrait.php`, `AdminSettingsTrait.php`, `AdminContentTrait.php`) aufgeteilt.
  - `QuickActionManager.php` in `libs/php/quickactions/` (`QuickActionCatalogTrait.php`, `widget_view.php`, `modal_view.php`) aufgeteilt.
  - `admin/views/tab_pages.php` und `admin/views/tab_settings.php` jeweils in 4 fokussierte Partials unter `admin/views/partials/` aufgeteilt.
- 🌐 **Vollständige i18n-Abdeckung ergänzt:**
  - `forum.mod.*` (40 Schlüssel) auf alle 12 Frontend-Sprachen vervollständigt; `sales_log` (`weave-shop`), `monitor` (`weave-inventory`) und `[map]`/`[video]` (`grid_toolbar.php`, `MarkdownParser.php`) in allen 2 Admin- und 12 Frontend-Sprachen ergänzt.

---

### 🛡️ Admin-WAF-Schutz & Browser-Übersetzungsschutz (`AdminController`, `admin.js`, `header.php`)

- 🔒 **Globaler Base64-WAF-Schutz für Inhaltsformulare (`libs/php/AdminController.php`, `libs/js/admin.js`, `admin/views/tab_texts.php`):**
  - `AdminController::handlePost()` dekodiert automatisch alle mit `waf_encoded=1` gesendeten `*_b64`-Felder zurück nach `$_POST`.
  - Die Formulare `texts-update-form` (Startseite & Über-mich-Texte), `section-editor-form`, `page-form` und `blog-form` kodieren Text- und Textarea-Felder beim Absenden UTF-8-Base64-kodiert (inkl. `pageshow`-Wiederherstellung), sodass Hoster-WAFs (`WS-403-WAF`) bei technischen Begriffen wie `MySQL`, `MariaDB`, `SQLite` oder `PHP` nicht mehr blockieren.
- 🌐 **Schutz vor Browser-Auto-Übersetzung im Admin (`admin/views/header.php`, `libs/js/admin.js`):**
  - `class="notranslate" translate="no"` am `<html>`-Tag und `<meta name="google" content="notranslate">` im Admin-Header sowie `notranslate` + `translate="no"` auf allen `.material-icons`-Elementen verhindern, dass Chrome beim Wechsel auf `EN` die Oberfläche zurückübersetzt und Material-Icon-Ligaturen zerschießt.

---

## [v1.3.6.1] - 10. Dezember 2026

### 🧩 Vollbild-Admin-Seiten für Plugins (`admin/index.php`, `tab_plugins.php`, `admin.js`)

- 🖥️ **Dedizierte Vollbild-Plugin-Ansicht (`#tab-plugin-{slug}`):**
  - Aktive Plugins mit Admin-UI erhalten auf ihrer Plugin-Karte einen **„Öffnen“**-Button, der eine eigene Vollbild-Admin-Sektion mit Plugin-Header und **„Zurück zu Plugins“**-Navigation öffnet, statt den gesamten Adminbereich im schmalen Einstellungs-Drawer zu rendern.
  - Neuer Hook `admin_render_plugin_page_{slug}` für eigenständige Plugin-Adminseiten mit automatischem Fallback auf `admin_render_plugin_settings_{slug}` (bzw. `settings_tab`) für alle bestehenden Plugins; Legacy-POST-Redirects (`?tab=tab-plugins&plugin_settings=...`) werden automatisch auf die Vollbild-Seite aufgelöst.
  - `switchTab('tab-plugin-...')` in `libs/js/admin.js` hält den `Plugins`-Reiter aktiv und bewahrt Plugin-Query-Parameter (`analytics_subtab`, `analytics_range`, `shop_subtab` usw.) in der URL.

### 📊 Weave Analytics (`plugins/weave-analytics`) – Erweiterungen & Trennung

- 🔍 **Exakte SEO- & Barrierefreiheits-Trefferlisten (`AnalyticsManager.php`, `views/admin_dashboard.php`):**
  - Listet betroffene Einzelseiten (`pages_missing_meta_list`), Blog-Beiträge (`blog_missing_meta_list`), Galerie-Bilder (`gallery_missing_alt_list`) sowie fehlendes globales SEO (`global_seo_missing`) namentlich mit Direkt-Button (**„Bearbeiten“**) zum passenden Backend-Tab auf; Klick auf die KPI-Karte *„SEO & Qualität“* springt direkt in die Detailansicht.
- 📅 **Wochentags-Verteilung, Handlungsempfehlungen & 404-Übersicht:**
  - Zeigt zusätzlich die Wochentags-Verteilung (`Mo–So`), klickbare Handlungsempfehlungen (SEO/Alt, Backup-Alter, 2FA-Quote, ungelesene Kontaktanfragen, niedriger Shop-Bestand) und die häufigsten 404-Aufrufe direkt im Traffic-Tab.
- ⚙️ **Getrennte Ansichten (`plugin.php`, `admin_settings.php`):**
  - Auswertungen & Reports laufen im Vollbild über `admin_render_plugin_page_weave-analytics`, die kompakten Datenschutz-/Aufbewahrungs-Einstellungen separat im Drawer über `admin_render_plugin_settings_weave-analytics`.

### 🛒 Weave Shop (`plugins/weave-shop`, `api/shop.php`) – Eigene Bezahlarten, Merkzettel, Tracking & Kundenkonto

- 💠 **Frei konfigurierbare eigene Bezahlfunktionen (`ShopManager.php`, `admin/settings.php`, `plugin.php`):**
  - Betreiber können im Backend unter *Zahlungsarten* beliebig viele eigene Zahlungsarten (`custom_payment_methods`) in den Modi **Manuell / Hinweistext** (`manual`), **Externe Weiterleitungs-URL** (`external_redirect` mit Platzhaltern `{order_id}`, `{total}`, `{currency}`, `{email}`, `{ref}`) oder **Server-Webhook** (`webhook` mit optionaler `X-Weave-Signature` HMAC-SHA256) anlegen, bearbeiten, aktivieren und löschen.
- ❤️ **Beobachtungsliste (Merkzettel) & Sendungsverfolgung (`shop_section.php`, `api/shop.php`):**
  - Gäste und angemeldete Kunden können Artikel auf eine Beobachtungsliste setzen (`localStorage` + automatische Konto-Synchronisierung) und Bestellungen über Bestellnummer + E-Mail-Adresse (`track_order`) inkl. im Admin hinterlegtem Versanddienstleister & Sendungsnummer (`tracking_carrier`, `tracking_number`) nachverfolgen.
- 👤 **Gast-Checkout oder Kontoanlage + Kundenkonto mit Passwort/2FA (`ShopCustomerManager.php`):**
  - Käufer können als Gast bestellen oder direkt beim Bestellvorgang ein Kundenkonto anlegen.
  - Im Kundenkonto lassen sich Bestellhistorie und Merkzettel einsehen sowie Kontodaten/Passwort ändern (geschützt durch Pflichteingabe des aktuellen Passworts oder optional eines **2FA-TOTP-Codes** inkl. QR-Code & 8 Backup-Codes über `TotpManager`).
  - Vollständig in alle **12 Frontend-/Plugin-Sprachen** (`plugins/weave-shop/lang/*.json`, 31 neue `shop.*`-Schlüssel) übersetzt und mit `tests/test_shop_customer_and_payments.php` verifiziert.

### 🔄 Update-System (`libs/php/UpdateManager.php`)
- **GitHub-Update-Abfrage & Tag-Parsing korrigiert:** `checkCoreUpdate()` verwendet die lokale `version.json` nur noch dann vorrangig, wenn darin eine *neuere* Version als die aktuell installierte eingetragen ist; führende Punkte in Release-Tags (z. B. `v.1.3.6.1`) werden beim Versionsvergleich sauber entfernt.

### 🖥️ Dashboard & Analytics (`SectionManager.php`, `tab_dashboard.php`, `weave-analytics`)
- **Profil-Erkennung („Benutzerdefiniert“):** `SectionManager::detectActivePresetKey()` prüft nun, ob die tatsächlich sichtbaren Sektionen und aktiven Plugins noch dem gewählten Schnellstart-Profil entsprechen, und wechselt bei manuellen Abweichungen auf *„Benutzerdefiniert“*; veraltete Preset-Slugs (`shop`, `inventory`) auf `weave-shop` / `weave-inventory` aktualisiert.
- **Weave Analytics:** Die Handlungsempfehlung zu niedrigem Shop-Lagerbestand erscheint nur noch bei tatsächlich aktiviertem Shop-Plugin.

---

## [v1.3.6.0-dev] - 09. Dezember 2026 (Weave Analytics Basis)

### 📊 Neues Plugin: Weave Analytics (`plugins/weave-analytics`)

- 📈 **Cookielose & DSGVO-konforme Gesamtauswertung (`AnalyticsManager.php`, `plugin.php`, `views/admin_dashboard.php`):**
  - Erfasst Frontend-Aufrufe, eindeutige Besucher (über täglich rotierenden SHA-256-Hash ohne IP-Speicherung), Referrer, Stundenverteilung (`00–23` Uhr), Geräte/Browser/Sprachen, Engagement (`Seiten/Besucher`), Suchbegriffe (`?search=`/`?q=`), Tags/Kategorien, 404-Fehler (inkl. Prüfung von Plugin-Sektionen & Entwürfen) sowie anonyme Cookie-Consent-Präferenzen.
  - Atomares File-Locking (`flock`), Bot-/Admin-/API-Ausschluss, speicherschonendes Log-Tailing (`256 KB`), konfigurierbare Aufbewahrungsdauer (`7–365` Tage), CSV-Export (mit Formula-Injection-Schutz) & JSON-Export sowie optionaler Shortcode `[analytics_counter]`.
  - **Dynamische Plugin-Reiter im Backend:** Zeigt je nach aktivierten Plugins eigene Auswertungs-Tabs für **Shop & Lager** (inkl. Monatsumsatz, Konversions-/Stornoquote, Bestseller, Niedrigbestand), **Downloads**, **Forum**, **Helpdesk**, **Umfragen**, **Flohmarkt**, **Kalender**, **Workshops** und **Games** sowie ein **SEO- & Qualitäts-Audit** (fehlende Meta-Descriptions/Alt-Texte) und **Sicherheit & Backups** (2FA-Quote, Backup-Alter, API-Tokens/Webhooks, Rate-Limits, Logs).
  - `'weave-analytics'` in `PluginManager::OFFICIAL_PLUGINS` aufgenommen und automatisierte Test-Suite (`tests/test_analytics_plugin.php`) ergänzt.
  - **Vollständige Mehrsprachigkeit (`plugins/weave-analytics/lang/`, `lang/admin/`):** Alle 12 Frontend-Sprachkataloge (`da`, `de`, `el`, `en`, `es`, `fi`, `fr`, `it`, `nl`, `no`, `pt`, `sv`) und 2 Admin-Sprachkataloge (`de`, `en`) mit 100 % Key-Parität erstellt, über `__()` / `__a()` in View, Reiter-Navigation, Flash-Meldungen & Shortcode angebunden und in `tests/test_plugin_i18n.php` verifiziert.

---

## [Unreleased] - 08. Dezember 2026

### 🎮 Weave Games (`Space Orbit`), Highscores & CMS-Erkennung

- 🚀 **Space Orbit Kampagne, Modularisierung & Waffensysteme (`plugins/weave-games/assets/js/games.js`, `assets/js/space-orbit/`, `views/portal.php`, `api/games.php`):**
  - `games.js` modular in `space-orbit/config.js`, `entities.js`, `renderer.js` und `engine.js` aufgeteilt; `games.js` übernimmt nur noch Portal-Bootstrap und Highscores.
  - Kein automatischer Sofort-Neustart nach Tod oder Sieg — das Spiel wartet explizit auf die Eingabe des Spielers im End-Overlay.
  - Neue **Highscore-Rangliste** (`get_highscores` / `save_highscore` in `api/games.php`, gespeichert in `data/games_highscores.json`) mit automatischer Speicherung am Rundenende sowie In-Place-Update per `entry_id` bei nachträglicher Nickname-Änderung.
  - Längere Kampagnen-Level (`28 / 36 / 44 / 52 / 64` Gegner, `820 ms` Spawn-Takt), stärkere Bosse, **2–4 garantierte Herz-Drops (`♥`)** pro Level und kein Schaden mehr bei Berührung der Korridor-Seitenränder.
  - **Level 4 & 5 erweitert:** Auftauchende **Boden-Klappgeschütze** im Korridor-Boden, deren Klappen sich öffnen/schließen — die Geschütze drehen sich **360°** zum Spieler und sind **nur bei geöffneter Klappe** treffbar.
  - **4 sammelbare Waffensysteme** mit deutlich spürbarer Skalierung (`Mk.1` → `Mk.3`): **Puls-Laser `[L]`** (bis 5 Strahlen), **Plasma-Schrot `[S]`** (bis 9 Kugeln inkl. Durchschlag), **Railgun `[R]`** (bis 3 Mega-Strahlen) und **Zielraketen `[M]`** (bis 4er Schwarm mit Flächenschaden & Vorwärts-Zielsuche).
  - Neue **4-Slot-Waffenleiste** im Canvas-HUD, leuchtende Drop-Ringe und eine **Waffen- & Drop-Legende** unterhalb des Spielfelds.
- 🏷️ **CMS-Generator-Tag (`views/partials/head.php`):**
  - `<meta name="generator" content="WeaveCMS">` im HTML-`<head>` zur eindeutigen Erkennung ergänzt.

---

## [v1.3.5.3] - 06. Dezember 2026

### 🍪 Cookie-Hinweis, Plugin-Doku & Forum-Fixes (`CookieConsentManager`, `weave-forum`)

- 🍪 **Hybrides Cookie- & Einwilligungssystem (`libs/php/CookieConsentManager.php`, `views/partials/cookie_banner.php`, `admin/views/tab_impressum.php`):**
  - Automatische Erkennung anhand aktiver Plugins: technisch notwendige Plugins (Shop, Forum, Session/CSRF) zeigen einen kompakten Hinweis (*„Verstanden“*), externe Integrationen (z. B. `universal-integrations` oder `cookies.requires_consent: true` in `plugin.json`) schalten automatisch auf ein vollständiges **Opt-In-Banner** (*Alle akzeptieren / Nur notwendige / Auswahl speichern*).
  - Im Backend unter *Impressum & Datenschutz* konfigurier- und übersteuerbar (`auto`, `notice`, `opt_in`, `disabled`, eigener Hinweistext) inkl. Live-Status erkannter Plugins.
  - Frontend-JS-API (`window.WeaveCookieConsent.hasConsent('external')`, `openSettings()`, Event `weave:cookie-consent-updated`) sowie [`libs/docs/PLUGINS.md`](libs/docs/PLUGINS.md) für 3rd-Party-Plugins aktualisiert.
- 👥 **Echtes Gäste-Online-Tracking im Forum (`plugins/weave-forum-users/ForumUserManager.php`, `forum_main.php`, `forum_index.php`):**
  - Simulierte Zufallszahl (`rand(8, 24)`) durch datenschutzfreundliches Echtzeit-Tracking gehashter Gäste-Sessions (15-Minuten-Fenster) ersetzt.
- 👁️ **Themen-Aufrufe dedupliciert & im Themen-Header sichtbar (`plugins/weave-forum/ForumManager.php`, `views/forum_topic.php`):**
  - `incrementTopicViews()` zählt pro Browser-Session maximal 1× hoch (kein Hochzählen bei `F5` oder Seitenwechsel) und zeigt die Aufrufe direkt im Header der Themenansicht.

### 💡 SMTP-Hilfe & Downloads-WAF (`admin/views/tab_security.php`, `admin/views/tab_downloads.php`)

- ❓ **SMTP-Passwort-Hilfe (`(?)`-Icon):** Direkt neben dem Feld *„SMTP-Passwort“* zeigt ein umschaltbarer Hilfetext die Voraussetzungen für Gmail (`2FA` + 16-stelliges App-Passwort wegen `535 5.7.8`), GMX/Web.de und reguläre Domain-Postfächer.
- 🛡️ **Downloads-Formular WAF-Fix:** Base64-Kodierung für Downloads-Formularfelder ergänzt.

---

## [v1.3.5.2] - 01. Dezember 2026

### ✨ Kurse, Impressionen-Galerie, Über-mich-Bild, Logo-Mediathek & Galerie-UX

- 📅 **Kurse & Workshops – Kalender- & Uhrzeitauswahl (`admin/views/tab_courses.php`, `libs/php/AdminController.php`):**
  - Interaktives Kalender- & Uhrzeit-Modal beim Anlegen und Bearbeiten von Kursen mit Modi **Einzelner Tag**, **Zeitraum (Tag A bis Tag B)** und **Nur Monat** (inkl. Monats-/Jahresauswahl z. B. für *März 2027*) sowie Start-/Endzeit (`time_start`, `time_end`) und Schnellvorlagen.
- 🖼️ **Impressionen vergangener Kurse als Galerie-Modul (`libs/php/GalleryHelper.php`, `admin/views/tab_past.php`, `views/sections/past_courses.php`, `views/sections/gallery.php`):**
  - Gemeinsame, parametrisierte Galerie-Engine (`GalleryHelper`) für Hauptgalerie und Kurs-Impressionen inkl. Abwärtskompatibilität für bestehende Bildpfade, Mediathek-Auswahl, Titel/Beschreibung, Sortierung, aktivem Galerie-Layout und Lightbox-Zoom.
- 👤 **„Über mich“ mit Mediathek-Foto & Flow-Text (`tab_texts.php`, `about.php`, `MarkdownParser.php`, `grid_toolbar.php`):**
  - Auswahl eines Fotos aus der Mediathek inkl. Ausrichtung (**Links / Rechts mit Text-Umfluss** oder **Zentriert über dem Text**) und Bildgröße (`220 px`, `320 px`, `420 px`).
  - Neuer `[img src="..." align="left|right|center|full" size="small|medium|large" alt="..."]`-Shortcode inkl. **„Bild“**-Button in der Text-Toolbar, um beliebig viele Bilder frei an der Cursor-Position (auch nebeneinander) einzufügen.
- 🏷️ **Logo aus Mediathek auswählen (`admin/views/tab_design.php`, `libs/php/AdminController.php`):**
  - Im Design-Tab kann ein bestehendes SVG-, PNG- oder JPG-Logo nun direkt aus der Mediathek gewählt werden (zusätzlich zum direkten Datei-Upload).
- 🗂️ **Zentriertes Galerie-Edit-Modal (`admin/views/tab_gallery.php`):**
  - Klick auf „Bearbeiten“ öffnet ein zentriertes Overlay-Modal über der aktuellen Scroll-Position (inkl. Mediathek-Auswahl, Upload, Texten, Kategorie & Sprach-Tabs), ohne dass die kompakten Bilderboxen größer werden oder die Seite nach oben springt.

### 🔧 Forum, E-Mail-Verifizierung & CSP-Fixes (`weave-forum`, `weave-forum-users`)

- 🔐 **Zweistufige E-Mail-Bestätigung (`plugins/weave-forum-users/plugin.php`, `ForumUserManager.php`, `views/login.php`):**
  - Verifizierungs-Links (`?forum_auth=verify_email&token=...`) verbrauchen das Token nicht mehr beim `GET`-Aufruf (Schutz vor automatischen E-Mail-Link-Scannern und Browser-Prefetching), sondern zeigen eine Bestätigungskarte mit Button (`POST` + CSRF-Schutz).
- 📧 **Erneute E-Mail-Bestätigung bei Profil-Änderung (`plugins/weave-forum-users/plugin.php`, `ForumUserManager.php`, `views/profile.php`):**
  - Bei Änderung der E-Mail-Adresse im Forum-Profil bleibt die bisherige Adresse aktiv, bis die neue Adresse (`pending_email`) über den zugesendeten Bestätigungslink verifiziert wurde.
- 👍 **Selbst-Likes im Forum blockiert (`plugins/weave-forum/ForumManager.php`, `views/forum_topic.php`):**
  - Eigene Beiträge können weder im Frontend noch serverseitig (`toggleLike()`) als „Hilfreich“ markiert werden.
- 🛡️ **CSP & Barrierefreiheit / Autocomplete (`plugins/weave-forum-users/views/register.php`, `login.php`, `messages.php`, `plugins/weave-forum/views/forum_main.php`):**
  - Verbliebene Inline-Event-Handler (`onclick`) in `messages.php` auf `data-forum-confirm` umgestellt und `data-forum-action`-Delegation in `forum_main.php` erweitert.
  - Fehlende `autocomplete`-Attribute (`username`, `email`, `new-password`, `current-password`) in Registrierung und Login ergänzt.

---

## [v1.3.5.1] - 28. November 2026

### 🚀 Release v1.3.5.1

- 📦 **Release-Pakete & Versionssynchronisation:**
  - `WEAVE_VERSION` (`config.php`), `Installer::VERSION` (`libs/php/Installer.php`), `version.json` und `README.md` auf `v1.3.5.1` aktualisiert.
  - Voll-Paket `releases/weavecms-v1.3.5.1.zip` und Update-Paket `releases/update-v1.3.5.1.zip` inkl. SHA-256-Prüfsummen erzeugt.

---

## [v1.3.4.9] - 27. November 2026

### 🌐 Plugin-Mehrsprachigkeit (Phase 41) & Plugin-DB-Schema-Lebenszyklus (Phase 42)

- 🌐 **Phase 41 – Vollständige Mehrsprachigkeit für alle Plugins (`libs/php/LanguageManager.php`, `plugins/*/lang/`):**
  - **Automatisches Plugin-i18n-Laden:** `LanguageManager::loadPluginTranslations()` lädt automatisch Frontend- (`plugins/<slug>/lang/<lang>.json`) und Admin-Übersetzungen (`plugins/<slug>/lang/admin/<lang>.json`) für aktive Plugins inkl. Fallback-Kette (`lang → de → default`), Parameter-Interpolation (`{key}`) und Unterstützung für 3rd-Party-Plugins.
  - **12 Frontend-Sprachen + Admin DE/EN für alle 14 Plugins (196 Kataloge):** `da, de, el, en, es, fi, fr, it, nl, no, pt, sv` im Frontend sowie `de, en` im Admin-Backend mit 100 % Schlüssel-Parität.
  - **Vollständige UI-Verdrahtung in `weave-games` & `weave-forum`:** Alle verbliebenen hartcodierten deutschen Texte in `weave-games` (`portal.php`, `home_section.php`, `admin/settings.php`) und `weave-forum` (`forum_main.php`, `forum_index.php`, `forum_board.php`, `forum_topic.php`, `forum_new_topic.php`, `forum_search.php`, `forum_recent.php`, `forum_moderation.php`, `forum_help.php`, `admin/settings.php`) über `__()` und `__a()` ausgelagert.
- 🗄️ **Phase 42 – Plugin-Datenbank-Schema-Lebenszyklus (`libs/php/PluginSchemaManager.php`, `PluginManager.php`, `StorageManager.php`, `Installer.php`):**
  - **Zentrale Schema-Verwaltung:** Automatische Tabellenerstellung und Migration bei Installation, Aktivierung und Upgrade über `schema.sql` / `schema.json`, Tracking über `{prefix}plugin_migrations` inkl. sicherer Deaktivierung ohne Datenverlust und optionalem Cleanup bei Deinstallation.
  - **Admin-Integration (`admin/views/tab_plugins.php`):** Status-Anzeige der Plugin-Tabellen und 1-Klick-Schema-Sync im Plugin-Manager.
- 🧪 **Automatisierte Tests (`tests/`):** Neue Test-Suites `test_plugin_i18n.php` und `test_plugin_db_lifecycle.php`; `test_all_i18n.php` und `test_forum_polls.php` (7/7) erfolgreich.

---

## [v1.3.4.8] - 27. November 2026

### 🧾 Shop PDF/ZUGFeRD/XRechnung-Rechnungen & 🏷️ Weave Flohmarkt (`weave-fleamarket`)

- 🧾 **Phase 37 – Weave Shop Rechnungen, PDF-Engine & E-Rechnung (`plugins/weave-shop/`):**
  - Eigenständiger Nummernkreis `RE-{YYYY}-{NNNN}` (`InvoiceManager.php`), PDF/1.4- & A4-Generator (`InvoicePdfBuilder.php`) mit Artikelpositionen, USt-Aufschlüsselung, Kleinunternehmer-Hinweis (§ 19 UStG) und Bankdaten.
  - EN-16931 / XRechnung- & ZUGFeRD-XML (`InvoiceXmlBuilder.php`), automatischer Rechnungsanhang in Bestellbestätigungs-E-Mails über `SimpleMailer`, Kunden-Download per signiertem Link in `api/shop.php` und Admin-Rechnungstab in `admin/settings.php`.
- 🏷️ **Phase 38 – Weave Flohmarkt Kernarchitektur, Katalog & Detailansicht (`plugins/weave-fleamarket/`):**
  - Eigenständiger Nummernkreis `FM-{YYYY}-{NNNN}`, URL-Slugs, 7 Standardkategorien, Anzeigentypen (`offer`, `wanted`, `swap`, `gift`), Preismodelle (`fixed`, `negotiable`, `free`, `on_request`), Such-/Filter-Engine mit Sortierung/Paginierung, `grid`/`list`/`compact`-Layouts, Mehrfachbild-Lightbox, Schema.org JSON-LD & vollständigen `https://`-Share-Links (`SecurityManager::getBaseUrl()`), sowie strikte Menü-Governance (`show_in_main_nav = false` als Default).
- 🔐 **Phase 39 – Anbieter-Modi, Datenschutz-Foto-Pipeline, Kontaktaufnahme & Merkliste:**
  - Drei Einreichungs-Modi (`admin_only`, `members`, `guest_moderated`) inkl. E-Mail-Double-Opt-In, signierter Self-Service-Verwaltungs-Tokens, Kontingentierung (`max_items_per_seller`, `max_images_per_item`), `FleamarketImagePipeline` (Magic-Byte-MIME-Prüfung, 1600px/480px-Thumbnails, GD-Rekodierung zum Entfernen von EXIF/GPS-Daten, WebP mit weißem JPEG-Fallback, `.htaccess`).
  - Spamsichere Interessenten-Anfrage (Honeypot, Rate-Limit, VB-Preisvorschlag `offer_price`, Sperre beendeter Anzeigen, privates `seller_email`-Feld nie im HTML) und lokale `localStorage`-Merkliste (`weave_fm_watchlist`).
- 🎪 **Phase 40 – Vor-Ort-Standplätze, Moderation, Ablauf-Automatik, DSGVO-Wartung & CMS-Integration:**
  - **Vor-Ort-Event-Modus:** Konfigurierbare Termine/Zeiten/Gebühren, Online-Standplatzanmeldung (`registerStand()`) mit Warteliste & `.ics`-Kalenderanhang, `stand_number`-Anzeige und druckbarem Offline-SVG-QR-Preisschild (`renderQrPriceTagHtml()`).
  - **Moderation, KPIs & Integration:** „Anzeige melden“-Workflow (`reportItem()`), 6 Sub-Tabs im Admin-Backend (`admin/settings.php`), Anbietersperren + Audit-Log, Dashboard-Quick-Action (`fleamarket_admin` in `QuickActionManager`), Webhooks (`fleamarket.item_published`, `fleamarket.inquiry_received` in `WebhookManager`), DE/EN-Admin-Übersetzungen (`libs/lang/admin/de.json`, `en.json`).
  - **Ablauf-Automatik & Wartung:** `cron.php` + gedrosselter Lazy-Check (`runLifecycleMaintenance()`), Ablauf-Erinnerung mit 1-Klick-Verlängerung (`extendItemByToken()`), DSGVO-Löschung abgelaufener Gast-Anzeigen/Anfragen und verwaister Uploads (`cleanupOrphanedImages()`), JSON-/CSV-Export (mit Formula-Injection-Schutz) & Import sowie vollständige Sandbox-/Demo-Isolation.
- 🔧 **Audit-Fixes & Optimierungen (Phase 39 & 40):**
  - Checkbox-Persistenz über versteckte `0`-Felder korrigiert, Self-Service-Reaktivierung auf unbestätigten/`pending`-Anzeigen blockiert, PHP-8.5-Deprecation-Warnungen (`finfo_close`, `imagedestroy`) und ungeschützte Array-Zugriffe behoben, alle Inline-Event-Handler aus Frontend & Admin-Backend entfernt (`data-action` / `data-confirm` mit CSP-Nonce).
- 🧪 **Automatisierte Tests (`tests/`):** `test_shop_invoices.php` (7/7) und `test_fleamarket_plugin.php` (15/15).

---

## [v1.3.4.7] - 27. November 2026

### 📊 CMS-Umfragen (`weave-polls`), Forum-Umfragen (`weave-forum`), Kalender & Cloud-Sync (`weave-calendar`) & vollständige Share-URLs

- 🔗 **Vollständige `https://`-URLs für alle Teilen-Funktionen (`SecurityManager::getBaseUrl()`, Mediathek, Blog, Kurse, Downloads, Galerie & Slide-Ins):**
  - Teilen-Buttons und „Link kopieren“-Aktionen in der Mediathek (`admin/views/tab_media.php`), in `libs/js/main.js`, im Blog (`views/partials/blog_single.php`), bei Kursen (`views/sections/courses.php`), Downloads (`views/sections/downloads.php`), Galerie (`views/sections/gallery.php`), Kontakt/Impressum (`views/partials/slide_contact.php`, `slide_impressum.php`) und in der mobilen Navigation erzeugen nun durchgängig vollständige absolute URLs inkl. `http(s)://Host/Pfad`.
- 📊 **Phase 34 – Eigenständiges CMS-Umfrage-Plugin (`plugins/weave-polls/`):**
  - Multi-Poll-fähig in Seiten & Sektionen via Shortcodes (`[poll id="..."]`, `[polls]`, `[polls ids="..."]` mit `<code>`/`<pre>`/`<textarea>`/`<script>`-Schutz) sowie optionalem Sektions-Hook (`show_in_main_nav` Opt-In).
  - Admin-CRUD, Duplizieren, Sortieren, Single-/Multiple-Choice (`max_choices`), Zeitsteuerung (`starts_at`, `ends_at`, Status `draft`/`active`/`closed`/`archived`), Sichtbarkeitsmodi (`after_vote`, `live`, `after_end`), Mehrfachstimmenschutz, CSP-Nonce AJAX/POST-Abstimmung, CSV- (inkl. Formula-Injection-Schutz) und JSON-Exporte über `StorageManager`.
- 💬 **Phase 35 – Forum-Umfragen direkt in Themen & Beiträgen (`plugins/weave-forum/ForumPollManager.php`, `views/forum_poll_widget.php`):**
  - Strikt getrennt von `weave-polls` mit eigenen Tabellen `weave_forum_polls` und `weave_forum_poll_votes` (MySQL/SQLite) sowie JSON-Fallback & Kaskadenlöschung in `ForumManager`.
  - Einklappbarer Umfrage-Builder („Umfrage hinzufügen“) beim Erstellen von Themen und Antworten: Single-/Multiple-Choice, Stimmenänderung, öffentliche vs. anonyme Abstimmung, Rollenberechtigung, Ablaufdatum oder „Dauerhaft offen lassen“ sowie manuelles Schließen durch Ersteller/Moderatoren.
  - Serverseitige `403`-Sperre nach Ablauf/Schließung mit verbindlicher Ergebnis-Endanzeige für Besucher und Mitglieder.
- 📅 **Phase 36 – Hybrides Kalender- & Terminverwaltungs-Plugin (`plugins/weave-calendar/`, `libs/php/Mailer.php`):**
  - **Hybrid-Architektur:** Frontend-Einbettung (`[calendar]`, `?page=calendar`, Tag-/Woche-/Monat-/Agenda-Ansicht, öffentliche Buchungsanfragen, `.ics`/`webcal://`-Abo, DSGVO-Filter) und eigenständiger Admin-Arbeitsbereich mit Mitarbeiter-Ressourcen-Spalten, Konfliktwarnung, Kategorie-/Mitarbeiter-CRUD und RBAC.
  - **Termin- & Sync-Engine:** RFC-5545 Serientermine (`RRULE` + `EXDATE`), `.ics`-Parser/Generator (`CalendarIcs`), verschlüsselte Speicherung von OAuth-/CalDAV-Zugangsdaten via OpenSSL AES-256 (`CalendarCrypto`), Anbindung an Google Calendar API v3, Microsoft Graph (Outlook/365) & Apple iCloud/CalDAV mit SSRF-Schutz (`CalendarSync`).
  - **E-Mail-Erinnerungen mit `.ics`-Anhang:** Erweiterung von `SimpleMailer` um MIME-Dateianhänge (`buildMimeMessage()`), token-geschützter `cron.php` + gedrosselter Pseudo-Cron sowie Deduplizierung in `sent_reminders` (`CalendarReminderService`).
- 🧪 **Automatisierte Tests (`tests/`):** Neue Test-Suites `test_polls_plugin.php`, `test_forum_polls.php` (JSON & SQLite) und `test_calendar_plugin.php`.

---

## [v1.3.4.6] - 26. November 2026

### 🎮 Weave-Games Katalog & Galerie-Layouts, Globale Plugin-DB-Vererbung, Forum-Privatsphäre/PN & Helpdesk-Ausbau

- 🎮 **Weave Games – Dynamischer Spiele-/App-Katalog & Galerie-Startseite (`plugins/weave-games/` & `api/games.php`):**
  - **Vollständiger Katalog im Admin-Bereich (`admin/settings.php`, `GameRolloutManager.php`):** Spiele & Anwendungen frei anlegen, bearbeiten und löschen inkl. Laufzeit-Typen (`HTML5 / JS`, `WebAssembly (WASM)`, `Rust → WASM`, `C++ → Emscripten / WASM`, `Java → Web (CheerpJ / TeaVM)`, `Native Rust/C++/Java`, `Externe Web-App`).
  - **Sicherer ZIP- & Cover-Upload:** Externe JS-/HTML5-/WASM-/Java-Web-Pakete als `.zip` hochladen (Whitelist für statische Web-Assets, Blockierung von `.php` via `.htaccess`, automatische `index.html`-Erkennung) oder per URL einbinden.
  - **Isolierter COOP/COEP-Runner (`?page=games&runner=<slug>`):** Optionale `Cross-Origin-Opener-Policy` & `Cross-Origin-Embedder-Policy`-Header für WASM Multi-Threading (`SharedArrayBuffer`).
  - **Startseiten-Layouts wie in der Bildergalerie (`views/home_section.php`, `GameConfigManager.php`):** Wählbar zwischen *Ambient Blur*, *Karten-Raster* (2/3/4 Spalten), *Showcase* und *Kompakter Liste*, mit Kategorie-Filtern, Live-Server-Badge und Lightbox-Spieleplayer-Modal.
  - **Dynamisches Portal & Sicherheits-/Performance-Fixes:** Dynamische Darstellung aller Katalog-Spiele in `views/portal.php`, 30-Sekunden-Ping-Cache in `GameServerManager::refreshAllServerStatuses()`, `session_regenerate_id()` in `GameUserManager::login()` sowie geschützte Spieler-Rolle in `api/games.php` (`role=player`).
- 🗄️ **Globale Datenbank-Vererbung für ALLE Plugins (`libs/php/storage/StorageManager.php`, alle Plugins):**
  - Neue zentrale Plugin-Speicherschicht (`StorageManager::loadPluginData()` / `savePluginData()` mit Tabelle `{prefix}plugin_data` in MySQL und nahtlosem JSON-Fallback bzw. automatischer Erstübernahme bestehender JSON-Dateien).
  - `weave-forum`, `weave-forum-users`, `weave-helpdesk`, `weave-shop`, `weave-inventory`, `weave-games` und `universal-integrations` erben den bei der Installation gewählten Datenbanktreiber automatisch ohne manuelle Nachkonfiguration.
- 💬 **Forum – Mitgliederprofile, Privatsphäre, Private Nachrichten (PN), E-Mail-Kontakt & Unsichtbar-Modus (`plugins/weave-forum-users/`, `plugins/weave-forum/`):**
  - Geschützte Mitgliederprofile (`?page=forum&view=user&id=...`, strikt nur für angemeldete Mitglieder sichtbar) mit Wohnort, Interessen, Website und aktuellen Themen.
  - Granulare Privatsphäre-Schalter pro Feld (`show_email` als Opt-in, `show_location`, `show_interests`, `show_website`, `allow_pm`, `allow_email_contact`) sowie Admin-/Moderatoren-Unsichtbar-Modus (`hide_online_status` + `forum_online` Tracking).
  - **Private Nachrichten (`ForumMessageManager.php`, `?page=forum&view=messages`):** Posteingang, Gesendet, Antworten, Löschen, Zähler ungelesener Nachrichten und Direktformular im Profil.
  - **Kontaktaufnahme per E-Mail:** Kontaktformular im Mitgliederprofil über `SimpleMailer`, ohne die Empfänger-Adresse preiszugeben.
  - Einmalige „Zuletzt bearbeitet“-Anzeige unter bearbeiteten Beiträgen mit Auflösung des Admin-/Moderatoren-Alias-Namens (`ForumUserManager::getDisplayName()`).
- 🎧 **Weave Helpdesk – Audit, Gruppierung, Kritisch-Alarme & neue Status/Typen (`plugins/weave-helpdesk/`):**
  - **Sofort-Alarmierung bei Priorität „Kritisch“ (`HelpdeskAlertManager.php`):** Automatischer Versand dringender E-Mails sowie konfigurierbarer SMS (`Webhook`, `Twilio`, `seven.io`) und WhatsApp-Nachrichten (`Webhook/n8n/WAHA`, `Meta Cloud API`, `Twilio WA`, `CallMeBot`) inkl. Test-Alarm-Button im Admin-Bereich.
  - **Neue Status & Aufgabentypen (alphabetisch sortiert):** Status **`Termin gesetzt`** ergänzt (insgesamt 7 Status inkl. direkter Auswahl im Ticket); Aufgabentypen um **`Bestellung`**, **`Reklamation`** und **`Rückruf`** erweitert (`HelpdeskManager::getTicketTypes()`).
  - **Übersicht & Workflow:** Gruppierung nach *Firma / Benutzer*, geschlossene Tickets standardmäßig ausgeblendet mit Button *„Geschlossene Tickets“*, Sortierung nach Eingangsreihenfolge, automatische E-Mail-Benachrichtigung an Einsender bzw. Dienstleister sowie auswählbare Stille-/Interne-Antwort-Option je Beitrag für interne Helpdesk-User.
  - **Sicherheit & Fixes:** Rollen-Lock bei Selbstregistrierung (`customer`), Mandanten-Berechtigungsprüfung in `addActivity()` / `changeStatus()`, URL-Validierung für Webhooks, `session_regenerate_id()`, maskiertes `imap_pass`-Feld und Entfernen der Demo-Vertragshistorie.
- 💬 **Forum – WAF-Schutz & Git-inspirierte Aufzählungen (`plugins/weave-forum/`, `plugins/weave-forum-users/`):**
  - **WAF-sichere Formular-Übertragung (`views/forum_main.php`, `plugin.php`):** Themen, Antworten, Bearbeitungen, Meldungen, Private Nachrichten (PN) und Kontakt-E-Mails werden beim Absenden clientseitig in URL-safe Base64 (`A-Za-z0-9_-`) enkodiert und serverseitig via `weave_forum_read_post_field()` transparent dekodiert (inkl. Klartext-Fallback ohne JavaScript), damit Hoster-WAFs (`WS-403-WAF` / ModSecurity) technische Forenbeiträge nicht mehr fälschlich blockieren.
  - **Git-inspirierte Aufzählungen & Editor-Buttons:** Neue Toolbar-Buttons für Aufzählungen (`- Punkt`) und nummerierte Listen (`1. Punkt`) in allen Foren-Editoren inkl. Akzentlinien-Styling (`ul.forum-list`, `ol.forum-list-ordered`).
  - **Markdown- & CSS-Fixes (`ForumManager.php`, `views/forum_main.php`):** Einzeilen-Grenze für `**Fett**` und `*Kursiv*` verhindert Formatierungsfehler über Absatzgrenzen hinweg; ungeschlossene `@media (max-width: 860px)`-Klammer in `forum_main.php` geschlossen.
- 🛒 **Weave Shop – Zahlungs- & Sicherheits-Audit (`plugins/weave-shop/`, `api/shop.php`):**
  - **Zahlungs-Hardening (`ShopManager.php`):** Live-Zahlungen für Kreditkarte und PayPal ohne externen PSP-Hook (`shop_process_payment`) blockiert (Sandbox-Schutz gegen unbezahlte Bestellungen); WERO-Bestellungen starten sauber im Status `pending`; EPC-QR-Payload gegen Zeilenumbrüche/Überlängen bereinigt; `credit_card`-Referenzen kryptografisch sicher generiert; `expMonth`/`CVC` strikt geprüft.
  - **Konfigurations- & Bestandsfixes (`ShopManager.php`, `views/shop_section.php`):** Fix für `weave-shop`-Konfig-Schlüssel in `sendOrderConfirmationEmails()` (Bankdaten in Vorkasse-Mails) und `getApiKey()`; Checkout und Badges zeigen ausschließlich aktivierte Zahlungsarten; `calculateCart()` begrenzt Bestellmengen auf den verfügbaren Lagerbestand; XSS-Maskierung für Warenkorb-Titel.
  - **Datenschutz & Sandbox (`api/shop.php`, `plugin.php`):** `action=order_status` liefert ohne Admin-Session keine personenbezogenen Kundendaten mehr aus (IDOR-Fix); Admin-Mutationen im Sandbox-Modus blockiert.
- 🔗 **Universelle Integrationen – Sicherheits- & Stabilitäts-Audit (`plugins/universal-integrations/`):**
  - **SSRF- & XSS-Härtung (`IntegrationManager.php`, `views/inline_embed.php`):** `checkSsrfSafety()` löst IPv4/IPv6-Ziele externer URLs auf und blockiert private/lokale Netze konsequent; Inline-Abrufe deaktivieren HTTP-Redirects (`follow_location=0`) und bereinigen HTML via `sanitizeInlineHtml()`; `render()` prüft `validateTargetUrl()`.
  - **Stabilität & Sandbox (`plugin.php`, `views/iframe_embed.php`):** Cross-Origin-sicheres iFrame-Reload (`f.src = f.src`), Erhalt bestehender `params` beim Speichern, Whitelist für `embed_mode`/`access_level` sowie Sandbox-Mutation-Schutz.

---

## [v1.3.4.5] - 25. November 2026

### 🎮 Forum-DSGVO-Link, Weave-Games Theme-Anpassung & Space Orbit 5-Level-Ausbau

- 🛡️ **Forum-Neuregistrierung – Klickbare Datenschutzrichtlinien (`plugins/weave-forum-users/views/register.php`):**
  - *Datenschutzrichtlinien* in der DSGVO-Einwilligung (`Art. 6 Abs. 1 lit. a`) ist nun als klickbarer Link umgesetzt (ohne versehentliches Umschalten der Checkbox).
  - Neues `<dialog id="forumPrivacyModal">` zeigt direkt die im CMS hinterlegte Datenschutzerklärung (`privacy_policy_text` bzw. Standard-DSGVO-Vorlage per `MarkdownParser`) sowie einen Direkt-Button zum Slide-In-Menü *Impressum & Datenschutz*.
- 🔧 **Forum-Editor (Überschrift `H`), Zitieren/Bearbeiten & Shortcode-Schutz (`plugins/weave-forum/ForumManager.php`, `views/forum_new_topic.php`, `views/forum_topic.php`, `plugins/weave-games/plugin.php`):**
  - Neuer **Überschrift (`H`)**-Button direkt neben **Fett (`B`)** und **Kursiv (`I`)** in der Markdown-Formatierungsleiste (Neues Thema, Antwort-Editor & Inline-Beitragsbearbeitung) inkl. vollständiger Markdown-Überschriften-Unterstützung (`#`, `##`, `###`) in Live-Vorschau und Foren-Renderer.
  - **Inline-Beitragsbearbeitung, Bearbeitungs-Zeitstempel & Antwort-Abbrechen:** Beim Klick auf *Bearbeiten* schaltet der Beitrag nun direkt an Ort und Stelle in voller Breite auf den Editor inkl. Toolbar, Live-Vorschau und automatischer Höhenanpassung um; bearbeitete Beiträge zeigen deutlich sichtbar den Zeitstempel *„Zuletzt bearbeitet am TT.MM.JJJJ um HH:MM Uhr“* (inkl. Bearbeiter für angemeldete Mitglieder); der Antwort-Editor bietet nun zusätzlich einen *Abbrechen*-Button zum Leeren/Verwerfen (z. B. nach Zitieren).
  - *Zitieren*- und *Bearbeiten*-Buttons übergeben Beitragstexte nun sicher UTF-8-Base64-codiert über `data-*-b64`-Attribute statt roh im `onclick`-Attribut (behebt `Uncaught SyntaxError: Invalid or unexpected token` bei Sonderzeichen/Shortcodes).
  - Der `content_shortcodes`-Filter von `weave-games` überspringt nun `<code>`, `<pre>`, `<textarea>`, `<script>` sowie HTML-Tags/Attribute, sodass `` `[weave_games]` `` in Code-Spans oder Forenbeiträgen unverändert als Text bleibt.
- 🎨 **Weave Games – Automatische Design- & Theme-Anpassung (`plugins/weave-games/views/portal.php`, `assets/css/games.css`, `plugin.php`):**
  - Das Gaming-Portal übernimmt nun automatisch die aktiven WeaveCMS-Design-Variablen (`--bg-dark`, `--bg-card`, `--primary`, `--accent`, `--text-primary`, `--text-secondary`, `--border-color`, `--card-radius`, Schriftart `Outfit`) sowie den Besucher-Hell-/Dunkelmodus (`weave_user_theme`), sodass die Games-Seite nicht mehr fest dunkel bleibt, wenn die Website hell gestaltet ist.
  - Auch der Shortcode `[weave_games]` und die eingebettete Games-Sektion folgen nun den CMS-Farbvariablen.
- 🚀 **Space Orbit Arcade – Große 5-Level-Kampagnen-Erweiterung (`plugins/weave-games/assets/js/games.js`, `views/portal.php`):**
  - **5 Level mit wechselnden Hintergründen:** Tiefraum & Nebel-Orbit, Asteroiden-Canyon, Planeten-Oberfläche, Planeten-Basis (Bunkergraben) und Orbital-Zitadelle (Kern).
  - **Kurvige Seitenränder & zerstörbare Rand-Geschütztürme:** Dynamisch geschwungene Canyon-/Basiswände statt gerader Kanten sowie gegnerische Geschütztürme direkt an beiden Rändern mit eigenem HP-Balken und Power-Up-Drops.
  - **Volle 2D-Steuerung & kein Leertasten-Dauerfeuer:** Freier Flug in X & Y (`WASD` / Pfeiltasten / Maus / Touch, vergrößertes `800×460 px`-Spielfeld); gehaltene Leertaste löst kein Dauerfeuer mehr aus (Einzelschuss pro Tastendruck + Cooldown).
  - **4 einsammelbare Waffen-Stufen & schwerere 2-Phasen-Bosse:** Doppel-Laser → Dreifach-Streulaser → Plasma-Fächer → Hyper-Blaster sowie 5 deutlich anspruchsvollere Sektor-Bosse mit Enrage-Phase ab 50 % HP und Eskort-Drohnen.

---

## [v1.3.4.4] - 24. November 2026

### 🛡️ Workshop-Haftungsausschluss, Foren-Fixes & Mediathek/Download-Optimierungen

- ⚖️ **Konfigurierbarer Sicherheits- & Haftungshinweis für Kurse/Workshops (`AdminController.php`, `tab_courses.php`, `views/sections/courses.php`, `views/partials/slide_contact.php`, `libs/js/main.js`):**
  - Neuer Einstellungsbereich im Kurs-Tab (`update_course_safety`) mit allgemein gehaltenem, § 309 Nr. 7 BGB-konformem Standard-Hinweistext und optionaler Pflicht-Checkbox für Kursanfragen im Kontaktformular.
  - Inline-Detailansicht im Kontakt-Drawer verhindert versehentliches Schließen beim Klicken auf den Hinweis-Link.
- 💬 **Forum-Plugin (`weave-forum` & `weave-forum-users`):**
  - **MySQL-Abfrage-Fix (`ForumManager.php`):** `PDO::ATTR_EMULATE_PREPARES => false` sowie explizites `PDO::PARAM_INT`-Binding für `LIMIT ? OFFSET ?` in `getTopics()`, `getPosts()` und `getAuditLogs()`, sodass Themen und Beiträge auch bei MySQL-Treiber korrekt angezeigt werden.
  - **Registrierungs-Robustheit (`ForumUserManager.php`, `plugin.php`, `views/register.php`):** Fehler beim Versand der Bestätigungs-E-Mail räumen das unbestätigte Konto sauber wieder auf und melden den Fehler; `register.php` berücksichtigt `registration_mode` (`closed`, `direct_open`, `approval`, `email_verify`); CSRF-Fehler im Auth-Handler liefern nun eine klare Fehlermeldung.
- 🖼️ **Mediathek, Galerie & Downloads (`MediaManager.php`, `ImageUploader.php`, `views/sections/downloads.php`, `views/sections/gallery.php`, `tab_downloads.php`, `tab_media.php`, `tab_gallery.php`, `tab_past.php`):**
  - **Unterordner-Migration & Windows-ACL-Fix (`MediaManager::migrateLegacyVariants()`, `ImageUploader.php`):** Automatisches Verschieben von `_thumb.webp`/`_medium.webp` in `thumbs/`/`medium/` inkl. ACL-Bereinigung für Bestandsbilder unter Windows.
  - **Download-Screenshots & Lightbox (`views/sections/downloads.php`, `libs/js/main.js`):** `openLightbox()` unterstützt nun neben Galerie-Indizes auch direkte Bild-URLs; Screenshot-Vorschauen nutzen komprimierte Thumbnails und unterordner-sichere `./`-Pfade.
  - **Unterordner-Pfade & Performance (`MediaManager.php`, `views/sections/gallery.php`, `tab_downloads.php`, `tab_media.php`):** `renderPictureTag()` nutzt `./` statt `/` für Unterordner-Installationen; statischer In-Memory-Cache in `MediaManager::loadMeta()` verhindert wiederholte `media_meta.json`-Lesezugriffe pro Seite; `gallery.php` prüft Bilddimensionen bevorzugt auf der kleineren Variante und Admin-Picker/Modale laden Thumbnails/Medium-Varianten statt voller Originale.
  - **Galerie-Verwaltung (`tab_gallery.php`, `AdminController.php`):** Löschen von Galerie-Elementen direkt in „Galerie verwalten & sortieren“ integriert; Bugfix beim Umsortieren (`reorder_gallery`) und Löschen (`delete_gallery`): Richtungs-Tie-Breaker bei identischen Zielnummern (`nach oben` vor, `nach unten` nach dem unveränderten Eintrag), fehlendes `unset($item)` behoben und automatische lückenlose Neunummerierung (`1..N`) gegen doppelte `sort_order`-Nummern.
- 🔄 **Update-System & Voraussetzungsprüfung (`UpdateManager.php`, `CoreUpdater.php`, `tab_dashboard.php`, `tools/set_version.php`):**
  - `v1.3.4.4` als verbindliche Mindestvoraussetzung (`REQUIRED_BASELINE_VERSION`) für alle nachfolgenden Releases (`> 1.3.4.4`) hinterlegt; `UpdateManager::checkCoreUpdate()` bietet bei älteren Installationen automatisch `v1.3.4.4` als Zwischenschritt an und bevorzugt autoritative GitHub-Asset-Digests für die SHA-256-Prüfung.
  - `CoreUpdater::run()` blockiert direkte Sprünge über fehlende Mindestversionen; `tab_dashboard.php` zeigt Zwischenschritt- bzw. Blockierhinweise direkt im Update-Banner an.
- 🔒 **Sandbox-Härtung & Breakout-Prävention (`config.php`, `admin/index.php`, `AdminController.php`, `ImageUploader.php`, `MediaManager.php`, `SandboxManager.php`, Plugins):**
  - Backup-Downloads (`download_backup`), DB-Verbindungstests (`test_db_migration`), Revisions-Rollbacks (`rollback_revision`), `update_media_meta`, Plugin-Updates/-Synchronisation (`update_plugin`, `sync_missing_plugins`), API-Tokens/Webhooks sowie Verzeichnisanlagen (`upload_dir`) sind bei aktiver Sandbox hart blockiert.
  - Admin-Handler in `weave-games`, `weave-forum`, `weave-forum-users` und `weave-helpdesk` blockieren Admin-Mutationen im Sandbox-Modus; `ImageUploader::uploadDocument()` unterliegt dem Sandbox-Limit inkl. Bereinigung, `MediaManager::upload()` schreibt nicht in die produktive `media_meta.json`, und `thumbs/`/`medium/`-Varianten werden bei Reset/Stop/Löschen vollständig entfernt.
  - `config.php` lädt das Sandbox-Plugin im Flat-File-Modus nur noch, wenn `interactive-sandbox` in `data.json` aktiviert ist.

---

## [v1.3.4.3] - 23. November 2026

### ✨ Kursübersicht-UI, Optionale Kursbilder & Demo-Bild-Bereinigung

- 🎨 **Kursübersicht im Backend optisch verbessert (`admin/views/tab_courses.php`):**
  - Bestehende Kurse erhalten eine klare Kopfzeile mit Nummerierungs-Badge (`#1`, `#2`, …), Terminanzeige und Status-Badge (*Buchbar*, *Ausgebucht*, *Inaktiv* inkl. freier Plätze).
  - Farbiger `5px`-Akzentrand links, alternierende Karten-Hintergründe, verstärkte Rahmen und Schatten sorgen für eine deutliche visuelle Trennung zwischen einzelnen Kursen.
- 🖼️ **Optionales Kursbild aus der Mediathek (`AdminController.php`, `tab_courses.php`, `views/sections/courses.php`):**
  - Kurse können optional mit einem Bild aus der zentralen Mediathek verknüpft werden (inkl. Mediathek-Auswahl-Modal mit Suche und Direkt-Upload beim Anlegen und Bearbeiten).
  - Im Frontend wird das Bild kompakt (`118 × 92 px`, `object-fit: cover`, ohne Klick-/Lightbox-Aktion) in der Kurszeile dargestellt; relative Unterordner-Pfade (`/images/...` → `./images/...` bzw. `../images/...`) wurden korrigiert.
- 🧹 **1-Klick-Bereinigung für Demo-/Testbilder (`admin/views/tab_gallery.php`, `AdminController.php`):**
  - Neuer Button *„Demo-/Testbilder entfernen (N)“* in der Galerie-Verwaltung (`delete_demo_gallery`), der alle Standard-Testbilder aus `gallery` und `past_courses` auf einmal entfernt und eigene Uploads in `images/uploads/` unberührt lässt.
- 🖼️ **Mediathek-Auswahl für Impressionen vergangener Kurse (`admin/views/tab_past.php`, `AdminController.php`):**
  - Im Tab *„Impressionen & Rückblick“* können Bilder nun zusätzlich zum Direkt-Upload bequem aus der zentralen Mediathek ausgewählt werden (`past_media_url`), ohne beim Entfernen aus der Liste die Mediathek-Datei zu löschen.
  - Die Frontend-Sektion *„Impressionen vergangener Kurse“* (`views/sections/past_courses.php`) wird ausgeblendet, solange keine Bilder hinterlegt sind.
- ⚡ **Mediathek-Upload-Optimierung & Galerie-Thumbnails (`tab_media.php`, `MediaManager.php`, `views/sections/gallery.php`):**
  - Automatische clientseitige Bildverkleinerung großer Rasterbilder (`> 1,2 MB` oder `> 1600 px`) per HTML5-`<canvas>` vor dem Upload sowie sequenzieller Einzel-Upload verhindern `upload_max_filesize`/`post_max_size`-Fehler.
  - Doppelter Upload-Button entfernt, Live-`FileList`-Bug beim „Durchsuchen“-Dialog behoben und Filter-Zähler (*Alle*, *Bilder*, *Dokumente*, *Vektoren*) nach AJAX-Uploads/Löschungen live synchronisiert.
  - `MediaManager::getThumbUrl()` liefert für das Galerie-Raster komprimierte `medium`-Varianten (bevorzugt `.webp`), während das volle/große Bild erst beim Öffnen in der Lightbox geladen wird.

---

## [v1.3.4.2] - 14. November 2026

### 🌍 Vollständige Admin-Backend Internationalisierung (DE/EN)

- 🧭 **Admin-i18n-Audit & Sprachkatalog-Vervollständigung:**
  - Alle fehlenden `__a()`-Schlüssel in `libs/lang/admin/de.json` und `libs/lang/admin/en.json` ergänzt (aktuell 1.579 synchronisierte Schlüssel in beiden Sprachen).
  - Login-, CSRF-, Rate-Limit-, Revisions- und AJAX-Meldungen in `admin/index.php` vollständig lokalisiert.
- 🛡️ **AdminController & QuickActionManager:**
  - Alle 185 statischen `$success_msg`- und `$error_msg`-Zuweisungen in `libs/php/AdminController.php` auf `__a('admin.msg.*', ...)` umgestellt.
  - Alle 7 Kategorien, 30 Schnellaktionen, 4 Presets und Badges in `libs/php/QuickActionManager.php` via `__a('admin.qa.*', ...)` lokalisiert.
- 🧩 **Admin-Views & JavaScript (`window.WeaveI18n`):**
  - Zentrale Formular-Labels, Platzhalter, Tabellenköpfe, Buttons und Meldungen in `login.php`, `tab_security.php`, `tab_users.php`, `tab_downloads.php`, `tab_media.php`, `tab_settings.php` und `partials/api_webhooks.php` auf `__a()` umgestellt.
  - `window.WeaveI18n` in `admin/views/header.php` injiziert und `confirm()`/`alert()`-Dialoge in `libs/js/admin.js` sowie Inline-Skripten lokalisiert.

---

## [v1.3.4.1] - 10. November 2026

### 🚀 Autonomes 3rd-Party Plugin-Update-System & CoreUpdater-Fix

- 🧩 **Autonomes 1-Klick-Update-System für 3rd-Party Plugins (`PluginUpdater`):**
  - Jedes Plugin kann unabhängig vom CMS-Kern nach Updates suchen und sich per 1-Klick aktualisieren, ohne das gesamte CMS updaten zu müssen.
  - Deklaration via `"github_repo": "owner/repo"` oder `"update_url": "https://..."` in `plugin.json`.
  - **Sicherheit & Integrität:** HTTPS-Download (Native CA), Zip-Slip-Schutz, automatische Erkennung verschachtelter GitHub-Zipball-Verzeichnisse (`<owner>-<repo>-<sha>/`), optionale SHA-256 Validierung aus dem GitHub-Release-Body (`SHA256: <hash>`) und Core-Kompatibilitätsprüfung via `requires_core` (`PluginManager::isCoreCompatible`).
  - **Pre-Update-Backup & Rollback:** Automatisches ZIP-Backup unter `backups/plugins/plugin_<slug>_<datum>_v<alt>.zip` vor jedem Überschreiben mit sofortigem automatischem Rollback im Fehlerfall.
  - **Admin-UI:** Globaler Button *„Updates prüfen“*, *„Update prüfen“* je Plugin, Update-Banner mit Versionssprung, Changelog-Link und 1-Klick-Installationsbutton.
- 📚 **Umfassende Dokumentation für Plugin-Entwickler:**
  - Ausführlicher Leitfaden in [`libs/docs/PLUGINS.md`](libs/docs/PLUGINS.md) und [`plugins/README.md`](plugins/README.md) zu Manifest-Konfiguration, GitHub Releases, Assets, Prüfsummen und Update-Lifecycle.
- 🧪 **Neue Test-Suite für Plugin-Updates:**
  - Automatisierte Test-Suite [`tests/test_plugin_updater.php`](tests/test_plugin_updater.php) (28 von 28 Tests bestanden) für GitHub-Repo-Normalisierung, Zipball-Erkennung, Backup-Integrität, atomaren Dateiaustausch, Rollback und Core-Kompatibilität.
- 🐛 **CoreUpdater Pfad-Freigabe (`CORE_PATHS`):**
  - `'plugins/'` und `'.htaccess'` wurden in `CoreUpdater::CORE_PATHS` aufgenommen. Bei automatischen 1-Klick-Core-Updates wurden bisher fälschlicherweise alle Dateien im Ordner `plugins/` herausgefiltert, wodurch neue Plugins (wie `weave-games` und `weave-helpdesk`) nicht auf dem Server entpackt wurden.
- 🔄 **Automatische Synchronisation fehlender Plugins (`syncMissingOfficialPlugins`):**
  - Neue Methode `CoreUpdater::syncMissingOfficialPlugins()` stellt fehlende offizielle Plugins direkt aus dem Update-Paket wieder her.
  - Automatische Ausführung in `finishPendingUpdate()` nach jedem Core-Update.
  - Neuer Hinweis-Banner in der Plugin-Verwaltung (`admin/views/tab_plugins.php`) mit 1-Klick-Aktion *„Fehlende Plugins jetzt nachinstallieren“*.
- 🧪 **Test-Suite für Core-Updates:**
  - Automatisierte Test-Suite [`tests/test_core_updater.php`](tests/test_core_updater.php) mit 27 Prüfungen für Pfad-Whitelisting, Zip-Slip-Schutz und Schutz aller Nutzerdaten.

---

## [v1.3.4] - 09. November 2026

### 🎮 Weave Games, Weave Helpdesk, Plugin-Refactoring & Mehrsprachigkeits-Prüfung

- 🎮 **Neues Plugin: Weave Games (`weave-games`):**
  - **Online-Registrierung & Spieler-Accounts:** Webportal (`?page=games`) und REST-API (`api/games.php`) zur Registrierung und Anmeldung von Spielern mit kryptografischen Client-Authentifizierungs-Tokens (`auth_token`).
  - **Client-Update-Rollout & Patch-Verteilung:** Automatische Versionsprüfung für Spiel-Clients (Desktop Launcher & Binaries), SHA256-Prüfsummen-Verifikation, Pflicht-Updates (`mandatory = true`) und Plattform-Unterstützung (Windows x64, Linux x64, macOS, WebGL/Browser).
  - **Server-Verwaltung & Live-Cluster-Monitor:** Starten, Stoppen und Neustarten von Spieleservern lokal (Windows Task / Linux Daemon) oder remote via SSH (Passwort- und Key-Authentifizierung).
  - **Parameterübergabe:** Flexible Übergabe von Startargumenten für Windows und Linux (Ports, Welten, max. Spieler, Tickrate).
  - **Multi-Game-Support:** Konzipiert für Server/Client-Spiele (wie Voxel- und Multiplayer-RPGs), Dedicated Game-Servers sowie direkte Browsergames (inkl. nativ spielbarem Space Orbit HTML5 Canvas Mini-Game).

- 🛡️ **Neues Plugin: Weave Helpdesk (`weave-helpdesk`):**
  - **Autonome Web-App & Portal (`?page=games`):** Vollständiges Service-Desk- und Ticketsystem im responsiven Petrol/Teal-Design mit Rücksprungmöglichkeit zur Hauptwebsite.
  - **Ticket- und Aufgabenmanagement:** Formatierte Ticketnummern (`YY` + 6 Ziffern), Status-Workflow und Tätigkeitserfassung mit Minutenprotokoll.
  - **Wartungsverträge & Inklusivminuten:** Automatische Verrechnung von Arbeitszeiten gegen vertragliche Inklusivminuten (`Verfügbar - Verbraucht = Differenz`).
  - **Buchhaltungssperre:** Der Status *„Abgerechnet“* sperrt Tickets revisionssicher gegen erneutes Öffnen oder Bearbeiten.
  - **Menüsteuerung & Mobile UI:** Im Backend frei wählbare Menüsichtbarkeit und optimierte Ansichten für Smartphones und Tablets.

- 🛍️ **Plugin-Refactoring & Umbenennung:**
  - `shop` umbenannt in **Weave Shop** (`weave-shop`).
  - `inventory` umbenannt in **Weave Inventory** (`weave-inventory`).
  - Vollständige Aktualisierung aller Hooks, REST-APIs und Konfigurationsschlüssel unter Beibehaltung nahtloser Abwärtskompatibilität.
  - Neue automatisierte Test-Suite [`tests/test_shop.php`](tests/test_shop.php) prüft Katalog, Warenkorb mit 19 % MwSt., steuerfreie Kleinunternehmer (§ 19 UStG), Versandkostenfreigrenzen und Zahlungs-Gateways (Kreditkarte mit Luhn-Prüfung, PayPal, WERO, Vorkasse).

- 🌐 **Mehrsprachigkeits-Audit (Frontend & Backend i18n):**
  - Vollständige Prüfung aller 12 europäischen Sprachkataloge (DE, EN, FR, IT, NL, ES, PT, EL, DA, NO, SV, FI) auf JSON-Validität und strikte UTF-8-Codierung (ohne BOM).
  - Sämtliche Navigations- und Interaktions-Schlüssel für alle neuen und refaktorierten Plugins (`nav.shop`, `nav.helpdesk`, `nav.games`, `btn.play_now`, `btn.download_client`) in allen 12 Sprachen nachgepflegt.

- 📚 **Dedizierte Plugin-Dokumentation:**
  - Neues Handbuch [`docs/PLUGINS.md`](docs/PLUGINS.md) mit detaillierter Übersicht über alle WeaveCMS-Plugins, Kernfeatures, REST-APIs, Parameter und Hook-Events.

---

## [v1.3.3.1] - 03. November 2026

### 🛡️ Sicherheits-Härtung, Sandbox-Isolation & Fehlerbehebungen

- 🌿 **Sandbox-Modus & Session-Isolation:**
  - **Reale Admin-Session-Sicherung:** Bei Beginn einer Sandbox-Sitzung (`?demo=start` / `?demo=1`) wird eine bestehende Administrator-Sitzung in `$_SESSION['weave_real_admin_backup']` gesichert. Beim Pausieren oder Beenden der Demo wird der reale Admin-Login nahtlos und ohne Datenverlust wiederhergestellt.
  - **Modus-Umschaltung & Pausieren:** Neuer Modus „Normaler Bereich“ (`?demo=pause` / `?demo=0`) erlaubt das Inspizieren der echten Website und des regulären Administrationsbereichs, ohne die temporäre Demo-Sitzung verwerfen zu müssen.
  - **Zustands-Banner:** Elegantes Top-Banner im Frontend und Backend zeigt im Normalmodus bei pausierter Demo Optionen für *„Demo fortsetzen“* (`?demo=resume`) und *„Demo verwerfen“* (`?demo=stop`).
  - **Vorausgefüllter & Gesperrter Demo-Login:** Im Anmeldedialog (`admin/views/login.php`) sind Benutzername (`admin`), Passwort (`demo-weave-2026`) und PIN (`0000`) schreibgeschützt vorausgefüllt (`readonly`). 2FA-Eingaben werden im Demo-Modus automatisch übersprungen.
  - **Anonymisiertes Kontaktpostfach (Nachrichten):** Reale Kundenanfragen und persönliche E-Mail-Adressen in `data/contacts.json` werden im Demo-Modus vollständig verborgen. Es wird strikt genau eine einzige anonyme Testnachricht mit der Absenderadresse `testmail@test.de` angezeigt, selbst wenn mehrere reale Nachrichten im Postfach existieren. Statusänderungen und Löschungen bleiben rein flüchtig in der Session.
  - **Vollständige Anonymisierung personenbezogener Daten (Impressum, Kontakt & Kurse):** Der `EphemeralSessionDriver` erzwingt im Sandbox-Modus zwingend neutralisierte Musterdaten (*Max Mustermann*, *Musterstraße 12, 12345 Musterstadt*, E-Mail `testmail@test.de`, Telefon `+49 123 4567890`) für Impressum, Kontaktbereich, Begrüßungen, System-Platzhalter und Kursorte. Sämtliche SMTP-Zugangsdaten und Sicherheits-Alert-E-Mails werden im Demo-Modus sicher neutralisiert.
  - **Vollständiges Zurücksetzen:** Beim Beenden der Demo werden nicht nur flüchtige JSON-Daten (`data/sandbox/*.json`), sondern auch sämtliche während der Sitzung hochgeladenen Originalbilder und abgeleiteten WebP/AVIF-Varianten (`_thumb`, `_medium`, `_large`) restlos vom Dateisystem entfernt.

- 🔒 **Sicherheits-Audit & Sandbox-Breakout-Prävention:**
  - **Backup & Restore gesperrt:** Wiederherstellung von ZIP-Backups (`restore_backup`, `upload_restore`), Erstellung und Löschung von Backups sowie Release-Packaging sind im Demo-Modus hart blockiert.
  - **Core-Updates & Migrationen gesperrt:** `CoreUpdater::run()` und Datenbank-Migrationen (SQLite, MySQL, PostgreSQL) können im Demo-Modus nicht ausgeführt werden.
  - **Schutz echter Produktivmedien:** `MediaManager::delete()` verweigert das Löschen von Produktivdateien im Demo-Modus; nur innerhalb der aktuellen Demo-Sitzung hochgeladene Dateien dürfen entfernt werden.
  - **E-Mail-Schutz:** Kontaktformular (`send_mail.php`) und SMTP-Tests simulieren den Erfolg im Demo-Modus, ohne echte E-Mails über das Netzwerk zu versenden.

- 🌐 **Behebung des Sprachkatalog-Bugs (UTF-8 BOM Hotfix):**
  - **BOM-Bereinigung:** Unsichtbare UTF-8 Byte Order Marks (`\xEF\xBB\xBF`) aus `libs/lang/admin/de.json` und `libs/lang/admin/en.json` entfernt, die zuvor `json_decode()` fehlschlagen ließen und dazu führten, dass im Dashboard nur Rohschlüssel angezeigt wurden.
  - **PHP-Header-Warnungen behoben:** BOMs aus `libs/php/AuthManager.php` und `admin/views/login.php` entfernt, die zu vorzeitigen HTTP-Headern führten.
  - **LanguageManager gehärtet:** `LanguageManager::loadTranslationFile()` und `loadAdminTranslationFile()` filtern BOM-Sequenzen am Dateianfang nun automatisch und transparent heraus. Alle 1.248 Übersetzungsschlüssel laden wieder zu 100 %.

---

## [v1.3.3] - 31. Oktober 2026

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

---

## [v1.3.2] - 29. Oktober 2026

- 🏷️ **Globale Taxonomien & Modulübergreifendes Tagging (Phase 28.1):**
  - **Zentrale Schlagwort-Engine (`TaxonomyManager`):** Aggregiert und normalisiert Tags modulübergreifend aus Blogartikeln, Einzelseiten, Kursen, Galerie-Einträgen und Downloads mit konsistentem Slugify-Verfahren.
  - **Responsive Tag-Archivseiten im Frontend (`?tag={slug}`):** Strukturierte Archivansicht mit Trefferzähler, Modul-Kategorisierung, Schnellfilter-Cloud und dynamischer Lokalisierung.
  - **Interaktives Tagging im Adminbereich:** HTML5 Datalists und Klick-Badges in Blog- und Einzelseiten-Formularen für Vorschläge und Autovervollständigung.
- ⚙️ **Custom Fields Manager (Phase 28.2 & 28.3):**
  - **Frei definierbare Zusatzfelder:** Konfiguration individueller Datenfelder für Seiten, Blog, Kurse und Downloads direkt im Administrationsbereich unter *Darstellung & Design*.
  - **7 flexible Datentypen:** `text`, `textarea`, `number`, `boolean`, `url`, `date`, `file`.
- 📐 **Visueller Spalten- & Grid-Builder (Phase 27):**
  - Grid-Shortcodes (`[grid]` / `[col]`), Preset-Vorlagen & Shortcode-Boxen sowie Responsive Breakpoint-Vorschau.

---

## [v1.3.1] - 28. Oktober 2026

- 🌐 **Vollständige Backend-Mehrsprachigkeit (DE & EN):**
  - Lückenlose Lokalisierungskataloge mit über 1.050 synchronisierten Schlüsseln, Login-Sprachumschalter und intelligenter Fallback-Engine.
  - Benutzerdefinierte Default-Sprache im Backend (`admin_lang`).
- ⚡ **Custom Action-Hub & Dashboard-Schnellzugriffe (Phase 26):**
  - Frei konfigurierbare Schnellzugriffe mit Rollenprüfung (RBAC) und Zähler-Badges.

---

## [v1.3.0] - 27. Oktober 2026

- 🖼️ **Zentrale Medienverwaltung & Asset-Manager (Phase 22):**
  - Neuer Hauptreiter „Mediathek“, Kachel- und Listenansicht, Detail- und Barrierefreiheits-Modal.
- ⚡ **Moderne Bild-Pipeline mit WebP & AVIF:**
  - Automatische Next-Gen-Konvertierung, responsive Standardgrößen und HTML5 `<picture>`-Helfer.
