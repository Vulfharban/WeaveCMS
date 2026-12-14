<?php
/**
 * Darstellungs-, Design-, Einstellungs-, SEO-, Sicherheits- und Custom-Fields-Aktionen für AdminController.
 */
trait AdminSettingsTrait {

    /**
     * Verarbeitet Darstellungseinstellungen (Galerie-Layout, Kacheln, Menü-Platzierung, Architektur, Menü-Stil, Barrierefreiheit, Sprachen).
     */
    protected static function handleDisplaySettings(string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        $gallery_layout = $_POST['gallery_layout'] ?? ($data['settings']['gallery_layout'] ?? 'ambient_blur');
        if (!in_array($gallery_layout, ['ambient_blur', 'masonry', 'editorial', 'classic'])) {
            $gallery_layout = 'ambient_blur';
        }
        $data['settings']['gallery_layout'] = $gallery_layout;
        $data['settings']['gallery_lightbox'] = !empty($_POST['gallery_lightbox']);

        $card_radius = $_POST['card_radius'] ?? ($data['settings']['card_radius'] ?? '20px');
        if (!in_array($card_radius, ['10px', '20px', '28px'])) {
            $card_radius = '20px';
        }
        $data['settings']['card_radius'] = $card_radius;

        $gallery_gap = $_POST['gallery_gap'] ?? ($data['settings']['gallery_gap'] ?? '2rem');
        if (!in_array($gallery_gap, ['1.25rem', '2rem', '2.75rem'])) {
            $gallery_gap = '2rem';
        }
        $data['settings']['gallery_gap'] = $gallery_gap;

        // Platzierung von Kontakt und Impressum (Header / Footer / Beides)
        $contact_placement = $_POST['contact_placement'] ?? ($data['settings']['contact_placement'] ?? 'both');
        if (!in_array($contact_placement, ['header', 'footer', 'both'], true)) {
            $contact_placement = 'both';
        }
        $data['settings']['contact_placement'] = $contact_placement;

        $impressum_placement = $_POST['impressum_placement'] ?? ($data['settings']['impressum_placement'] ?? 'both');
        if (!in_array($impressum_placement, ['header', 'footer', 'both'], true)) {
            $impressum_placement = 'both';
        }
        $data['settings']['impressum_placement'] = $impressum_placement;

        // Phase 18: Globaler Website-Architektur-Wahlschalter
        $site_architecture = $_POST['site_architecture'] ?? ($data['settings']['site_architecture'] ?? SectionManager::ARCHITECTURE_ONEPAGE);
        if (!in_array($site_architecture, [SectionManager::ARCHITECTURE_ONEPAGE, SectionManager::ARCHITECTURE_MULTIPAGE, SectionManager::ARCHITECTURE_HYBRID], true)) {
            $site_architecture = SectionManager::ARCHITECTURE_ONEPAGE;
        }
        $data['settings']['site_architecture'] = $site_architecture;

        // Phase 19: Menü-Stil & Sidebar-Position
        $cur_menu_types = ThemeManager::getMenuTypes($data);
        $menu_style = $_POST['menu_style'] ?? ($data['settings']['menu_style'] ?? ThemeManager::MENU_HORIZONTAL_MINIMAL);
        if (!isset($cur_menu_types[$menu_style])) {
            $menu_style = ThemeManager::MENU_HORIZONTAL_MINIMAL;
        }
        $data['settings']['menu_style'] = $menu_style;

        $sidebar_position = $_POST['sidebar_position'] ?? ($data['settings']['sidebar_position'] ?? ThemeManager::SIDEBAR_LEFT);
        if (!in_array($sidebar_position, [ThemeManager::SIDEBAR_LEFT, ThemeManager::SIDEBAR_RIGHT], true)) {
            $sidebar_position = ThemeManager::SIDEBAR_LEFT;
        }
        $data['settings']['sidebar_position'] = $sidebar_position;

        // Besucher-Barrierefreiheitsleiste (Phase 16)
        $data['settings']['accessibility_bar_enabled'] = !empty($_POST['accessibility_bar_enabled']);

        // Mehrsprachigkeit (Phase 8): Primärsprache & aktive Sprachen
        $supported = LanguageManager::getSupportedLanguages();
        $primary_lang = trim($_POST['primary_language'] ?? ($data['settings']['primary_language'] ?? 'de'));
        if (!isset($supported[$primary_lang])) {
            $primary_lang = 'de';
        }
        $data['settings']['primary_language'] = $primary_lang;

        $posted_active = $_POST['active_languages'] ?? null;
        $active_langs = [];
        if (is_array($posted_active)) {
            foreach ($posted_active as $code) {
                if (isset($supported[$code]) && !in_array($code, $active_langs, true)) {
                    $active_langs[] = $code;
                }
            }
        }
        if (!in_array($primary_lang, $active_langs, true)) {
            array_unshift($active_langs, $primary_lang);
        }
        $data['settings']['active_languages'] = $active_langs;

        if (save_data($dataFile, $data)) {
            $success_msg = __a('admin.msg.display_saved', 'Darstellungseinstellungen erfolgreich gespeichert!');
        } else {
            $error_msg = __a('admin.msg.display_save_error', 'Fehler beim Speichern der Darstellungseinstellungen.');
        }
    }

    /**
     * Verarbeitet Design-, Farbschema- und Branding-Aktualisierungen.
     */
    protected static function handleDesignSettings(string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        // Phase 11: Logo- & Branding-Verwaltung
        $logo_type = $_POST['logo_type'] ?? ($data['settings']['logo_type'] ?? 'text');
        if (!in_array($logo_type, ['text', 'image', 'icon_text', 'motif'], true)) {
            $logo_type = 'text';
        }
        $data['settings']['logo_type'] = $logo_type;

        $logo_max_height = (int)($_POST['logo_max_height'] ?? ($data['settings']['logo_max_height'] ?? 44));
        if ($logo_max_height < 24 || $logo_max_height > 120) {
            $logo_max_height = 44;
        }
        $data['settings']['logo_max_height'] = $logo_max_height;

        // Logo Upload oder Mediathek-Auswahl
        $logo_media_url = trim((string)($_POST['logo_media_url'] ?? ''));
        $logo_media_ext = strtolower(pathinfo($logo_media_url, PATHINFO_EXTENSION));
        if (!empty($_FILES['logo_file']['name'])) {
            $uploadedLogo = ImageUploader::uploadLogo('logo_file');
            if ($uploadedLogo) {
                $data['settings']['logo_image'] = $uploadedLogo;
            } else {
                $error_msg = __a('admin.msg.logo_upload_error', 'Fehler beim Hochladen des Logos (nur SVG, PNG, WebP, JPG erlaubt).');
            }
        } elseif ($logo_media_url !== '' && strpos($logo_media_url, '..') === false && (strpos($logo_media_url, '/images/') === 0 || strpos($logo_media_url, 'images/') === 0) && in_array($logo_media_ext, ['svg', 'png', 'jpg', 'jpeg', 'webp', 'gif'], true)) {
            $data['settings']['logo_image'] = ltrim($logo_media_url, '/');
        } elseif (!empty($_POST['delete_logo'])) {
            $data['settings']['logo_image'] = '';
        }

        // Favicon Upload
        if (!empty($_FILES['favicon_file']['name'])) {
            $uploadedFav = ImageUploader::uploadFavicon('favicon_file');
            if ($uploadedFav) {
                $data['settings']['favicon'] = $uploadedFav;
            } else {
                $error_msg = __a('admin.msg.favicon_upload_error', 'Fehler beim Hochladen des Favicons (nur ICO, SVG, PNG erlaubt).');
            }
        } elseif (!empty($_POST['delete_favicon'])) {
            $data['settings']['favicon'] = '';
        }

        $hero_logo_motif = $_POST['hero_logo_motif'] ?? ($data['settings']['hero_logo_motif'] ?? 'paw_simple');
        if (!in_array($hero_logo_motif, ['paw_simple', 'paw_beach', 'paw_willow', 'none'])) {
            $hero_logo_motif = 'paw_simple';
        }
        $data['settings']['hero_logo_motif'] = $hero_logo_motif;

        $hero_logo_color = trim($_POST['hero_logo_color'] ?? ($data['settings']['hero_logo_color'] ?? '#b26c39'));
        if (!preg_match('/^#[a-fA-F0-9]{3,6}$/', $hero_logo_color)) {
            $hero_logo_color = '#b26c39';
        }
        $data['settings']['hero_logo_color'] = $hero_logo_color;

        $logo_position = $_POST['logo_position'] ?? ($data['settings']['logo_position'] ?? 'header_before');
        if (!in_array($logo_position, ['header_before', 'header_after', 'hero_before', 'hero_after'])) {
            $logo_position = 'header_before';
        }
        $data['settings']['logo_position'] = $logo_position;

        $design_theme = $_POST['design_theme'] ?? ($data['settings']['design_theme'] ?? 'nature_classic');
        if (!in_array($design_theme, ['nature_classic', 'moor_amber', 'nordic_sage', 'terracotta_atelier', 'custom'])) {
            $design_theme = 'nature_classic';
        }
        $data['settings']['design_theme'] = $design_theme;

        $container_width = $_POST['container_width'] ?? ($data['settings']['container_width'] ?? '1200px');
        if (!in_array($container_width, ['1050px', '1200px', '1400px'])) {
            $container_width = '1200px';
        }
        $data['settings']['container_width'] = $container_width;

        $primary_color = trim($_POST['primary_color'] ?? ($data['settings']['primary_color'] ?? '#2e6248'));
        if (!preg_match('/^#[a-fA-F0-9]{3,6}$/', $primary_color)) {
            $primary_color = '#2e6248';
        }
        $data['settings']['primary_color'] = $primary_color;

        $accent_color = trim($_POST['accent_color'] ?? ($data['settings']['accent_color'] ?? '#b26c39'));
        if (!preg_match('/^#[a-fA-F0-9]{3,6}$/', $accent_color)) {
            $accent_color = '#b26c39';
        }
        $data['settings']['accent_color'] = $accent_color;

        $bg_color = trim($_POST['bg_color'] ?? ($data['settings']['bg_color'] ?? '#fbf9f6'));
        if (!preg_match('/^#[a-fA-F0-9]{3,6}$/', $bg_color)) {
            $bg_color = '#fbf9f6';
        }
        $data['settings']['bg_color'] = $bg_color;

        $font_scale = $_POST['font_scale'] ?? ($data['settings']['font_scale'] ?? '100%');
        if (!in_array($font_scale, ['95%', '100%', '108%'])) {
            $font_scale = '100%';
        }
        $data['settings']['font_scale'] = $font_scale;

        if (save_data($dataFile, $data)) {
            $success_msg = __a('admin.msg.design_saved', 'Design &amp; Farbschema erfolgreich gespeichert!');
        } else {
            $error_msg = __a('admin.msg.design_save_error', 'Fehler beim Speichern des Designs.');
        }
    }

    /**
     * Verarbeitet Design-, Farbschema- und Darstellungsaktualisierungen.
     */
    protected static function handleSettings(string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        $gallery_layout = $_POST['gallery_layout'] ?? 'ambient_blur';
        if (!in_array($gallery_layout, ['ambient_blur', 'masonry', 'editorial', 'classic'])) {
            $gallery_layout = 'ambient_blur';
        }
        $data['settings']['gallery_layout'] = $gallery_layout;
        $data['settings']['gallery_lightbox'] = !empty($_POST['gallery_lightbox']);

        // Phase 11: Logo- & Branding-Verwaltung
        $logo_type = $_POST['logo_type'] ?? 'text';
        if (!in_array($logo_type, ['text', 'image', 'icon_text', 'motif'], true)) {
            $logo_type = 'text';
        }
        $data['settings']['logo_type'] = $logo_type;

        $logo_max_height = (int)($_POST['logo_max_height'] ?? 44);
        if ($logo_max_height < 24 || $logo_max_height > 120) {
            $logo_max_height = 44;
        }
        $data['settings']['logo_max_height'] = $logo_max_height;

        // Logo Upload oder Mediathek-Auswahl
        $logo_media_url = trim((string)($_POST['logo_media_url'] ?? ''));
        $logo_media_ext = strtolower(pathinfo($logo_media_url, PATHINFO_EXTENSION));
        if (!empty($_FILES['logo_file']['name'])) {
            $uploadedLogo = ImageUploader::uploadLogo('logo_file');
            if ($uploadedLogo) {
                $data['settings']['logo_image'] = $uploadedLogo;
            } else {
                $error_msg = __a('admin.msg.logo_upload_error', 'Fehler beim Hochladen des Logos (nur SVG, PNG, WebP, JPG erlaubt).');
            }
        } elseif ($logo_media_url !== '' && strpos($logo_media_url, '..') === false && (strpos($logo_media_url, '/images/') === 0 || strpos($logo_media_url, 'images/') === 0) && in_array($logo_media_ext, ['svg', 'png', 'jpg', 'jpeg', 'webp', 'gif'], true)) {
            $data['settings']['logo_image'] = ltrim($logo_media_url, '/');
        } elseif (!empty($_POST['delete_logo'])) {
            $data['settings']['logo_image'] = '';
        }

        // Favicon Upload
        if (!empty($_FILES['favicon_file']['name'])) {
            $uploadedFav = ImageUploader::uploadFavicon('favicon_file');
            if ($uploadedFav) {
                $data['settings']['favicon'] = $uploadedFav;
            } else {
                $error_msg = __a('admin.msg.favicon_upload_error', 'Fehler beim Hochladen des Favicons (nur ICO, SVG, PNG erlaubt).');
            }
        } elseif (!empty($_POST['delete_favicon'])) {
            $data['settings']['favicon'] = '';
        }

        $hero_logo_motif = $_POST['hero_logo_motif'] ?? 'paw_simple';
        if (!in_array($hero_logo_motif, ['paw_simple', 'paw_beach', 'paw_willow', 'none'])) {
            $hero_logo_motif = 'paw_simple';
        }
        $data['settings']['hero_logo_motif'] = $hero_logo_motif;

        $hero_logo_color = trim($_POST['hero_logo_color'] ?? '#b26c39');
        if (!preg_match('/^#[a-fA-F0-9]{3,6}$/', $hero_logo_color)) {
            $hero_logo_color = '#b26c39';
        }
        $data['settings']['hero_logo_color'] = $hero_logo_color;

        $logo_position = $_POST['logo_position'] ?? 'header_before';
        if (!in_array($logo_position, ['header_before', 'header_after', 'hero_before', 'hero_after'])) {
            $logo_position = 'header_before';
        }
        $data['settings']['logo_position'] = $logo_position;

        $design_theme = $_POST['design_theme'] ?? 'nature_classic';
        if (!in_array($design_theme, ['nature_classic', 'moor_amber', 'nordic_sage', 'terracotta_atelier', 'custom'])) {
            $design_theme = 'nature_classic';
        }
        $data['settings']['design_theme'] = $design_theme;

        $container_width = $_POST['container_width'] ?? '1200px';
        if (!in_array($container_width, ['1050px', '1200px', '1400px'])) {
            $container_width = '1200px';
        }
        $data['settings']['container_width'] = $container_width;

        $primary_color = trim($_POST['primary_color'] ?? '#2e6248');
        if (!preg_match('/^#[a-fA-F0-9]{3,6}$/', $primary_color)) {
            $primary_color = '#2e6248';
        }
        $data['settings']['primary_color'] = $primary_color;

        $accent_color = trim($_POST['accent_color'] ?? '#b26c39');
        if (!preg_match('/^#[a-fA-F0-9]{3,6}$/', $accent_color)) {
            $accent_color = '#b26c39';
        }
        $data['settings']['accent_color'] = $accent_color;

        $bg_color = trim($_POST['bg_color'] ?? '#fbf9f6');
        if (!preg_match('/^#[a-fA-F0-9]{3,6}$/', $bg_color)) {
            $bg_color = '#fbf9f6';
        }
        $data['settings']['bg_color'] = $bg_color;

        $font_scale = $_POST['font_scale'] ?? '100%';
        if (!in_array($font_scale, ['95%', '100%', '108%'])) {
            $font_scale = '100%';
        }
        $data['settings']['font_scale'] = $font_scale;

        $card_radius = $_POST['card_radius'] ?? '20px';
        if (!in_array($card_radius, ['10px', '20px', '28px'])) {
            $card_radius = '20px';
        }
        $data['settings']['card_radius'] = $card_radius;

        $gallery_gap = $_POST['gallery_gap'] ?? '2rem';
        if (!in_array($gallery_gap, ['1.25rem', '2rem', '2.75rem'])) {
            $gallery_gap = '2rem';
        }
        $data['settings']['gallery_gap'] = $gallery_gap;

        // Platzierung von Kontakt und Impressum (Header / Footer / Beides)
        $contact_placement = $_POST['contact_placement'] ?? 'both';
        if (!in_array($contact_placement, ['header', 'footer', 'both'], true)) {
            $contact_placement = 'both';
        }
        $data['settings']['contact_placement'] = $contact_placement;

        $impressum_placement = $_POST['impressum_placement'] ?? 'both';
        if (!in_array($impressum_placement, ['header', 'footer', 'both'], true)) {
            $impressum_placement = 'both';
        }
        $data['settings']['impressum_placement'] = $impressum_placement;

        // Phase 18: Globaler Website-Architektur-Wahlschalter
        $site_architecture = $_POST['site_architecture'] ?? SectionManager::ARCHITECTURE_ONEPAGE;
        if (!in_array($site_architecture, [SectionManager::ARCHITECTURE_ONEPAGE, SectionManager::ARCHITECTURE_MULTIPAGE, SectionManager::ARCHITECTURE_HYBRID], true)) {
            $site_architecture = SectionManager::ARCHITECTURE_ONEPAGE;
        }
        $data['settings']['site_architecture'] = $site_architecture;

        // Phase 19: Menü-Stil & Sidebar-Position
        $cur_menu_types = ThemeManager::getMenuTypes($data);
        $menu_style = $_POST['menu_style'] ?? ThemeManager::MENU_HORIZONTAL_MINIMAL;
        if (!isset($cur_menu_types[$menu_style])) {
            $menu_style = ThemeManager::MENU_HORIZONTAL_MINIMAL;
        }
        $data['settings']['menu_style'] = $menu_style;

        $sidebar_position = $_POST['sidebar_position'] ?? ThemeManager::SIDEBAR_LEFT;
        if (!in_array($sidebar_position, [ThemeManager::SIDEBAR_LEFT, ThemeManager::SIDEBAR_RIGHT], true)) {
            $sidebar_position = ThemeManager::SIDEBAR_LEFT;
        }
        $data['settings']['sidebar_position'] = $sidebar_position;

        // Besucher-Barrierefreiheitsleiste (Phase 16)
        $data['settings']['accessibility_bar_enabled'] = !empty($_POST['accessibility_bar_enabled']);

        // Mehrsprachigkeit (Phase 8): Primärsprache & aktive Sprachen
        $supported = LanguageManager::getSupportedLanguages();
        $primary_lang = trim($_POST['primary_language'] ?? ($data['settings']['primary_language'] ?? 'de'));
        if (!isset($supported[$primary_lang])) {
            $primary_lang = 'de';
        }
        $data['settings']['primary_language'] = $primary_lang;

        $posted_active = $_POST['active_languages'] ?? null;
        $active_langs = [];
        if (is_array($posted_active)) {
            foreach ($posted_active as $code) {
                if (isset($supported[$code]) && !in_array($code, $active_langs, true)) {
                    $active_langs[] = $code;
                }
            }
        }
        if (!in_array($primary_lang, $active_langs, true)) {
            array_unshift($active_langs, $primary_lang);
        }
        $data['settings']['active_languages'] = $active_langs;

        if (save_data($dataFile, $data)) {
            $success_msg = __a('admin.msg.display_design_lang_saved', 'Darstellung, Design &amp; Spracheinstellungen erfolgreich gespeichert!');
        } else {
            $error_msg = __a('admin.msg.display_save_error', 'Fehler beim Speichern der Darstellungseinstellungen.');
        }
    }


    /**
     * Verarbeitet SEO- und Social-Sharing-Einstellungen inklusive OG-Bild.
     */
    protected static function handleSeo(string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        if (!isset($data['seo']) || !is_array($data['seo'])) {
            $data['seo'] = [];
        }

        $data['seo']['meta_title'] = trim($_POST['meta_title'] ?? '');
        $data['seo']['meta_description'] = trim($_POST['meta_description'] ?? '');
        $data['seo']['meta_keywords'] = trim($_POST['meta_keywords'] ?? '');

        $robots = $_POST['robots'] ?? 'index, follow';
        $valid_robots = ['index, follow', 'noindex, follow', 'noindex, nofollow', 'index, nofollow'];
        $data['seo']['robots'] = in_array($robots, $valid_robots) ? $robots : 'index, follow';

        $data['seo']['canonical_url'] = trim($_POST['canonical_url'] ?? '');

        $uploaded_og = ImageUploader::upload('og_image_file', $data);
        if ($uploaded_og) {
            $data['seo']['og_image'] = $uploaded_og;
        } elseif (!empty($_POST['remove_og_image'])) {
            $data['seo']['og_image'] = '';
        }

        if (save_data($dataFile, $data)) {
            $success_msg = __a('admin.msg.seo_saved', 'SEO- &amp; Social-Sharing-Einstellungen erfolgreich gespeichert!');
        } else {
            $error_msg = __a('admin.msg.seo_save_error', 'Fehler beim Speichern der SEO-Einstellungen.');
        }
    }

    /**
     * Aktualisiert Administrator-Zugangsdaten (Passwort und PIN mit PIN-Bestätigung).
     */
    protected static function handleCredentials(string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        $current_pin = trim($_POST['current_pin'] ?? '');
        $new_password = trim($_POST['new_password'] ?? '');
        $new_pin = trim($_POST['new_pin'] ?? '');

        if (empty($new_password) && empty($new_pin)) {
            $error_msg = __a('admin.msg.enter_new_pw_or_pin', 'Bitte gib ein neues Passwort oder eine neue PIN ein, die du setzen möchtest.');
        } elseif (empty($current_pin)) {
            $error_msg = __a('admin.msg.current_pin_required', 'Sicherheitsabfrage erforderlich: Bitte gib deine aktuell noch gültige PIN ein, um Passwort oder PIN zu ändern!');
        } elseif (!AuthManager::verifyAdminPin($current_pin, $data)) {
            $error_msg = __a('admin.msg.current_pin_invalid', 'Sicherheitsabfrage fehlgeschlagen: Die eingegebene aktuelle PIN ist nicht korrekt! Die Zugangsdaten wurden NICHT geändert.');
        } else {
            $credentials_changed = false;
            if (!empty($new_password)) {
                $data['settings']['admin_password_hash'] = password_hash($new_password, PASSWORD_DEFAULT);
                $credentials_changed = true;
            }
            if (!empty($new_pin)) {
                $data['settings']['admin_pin_hash'] = password_hash($new_pin, PASSWORD_DEFAULT);
                $credentials_changed = true;
            }

            if ($credentials_changed && save_data($dataFile, $data)) {
                $auth_hash = AuthManager::getAuthHash($data);
                setcookie('admin_auth', $auth_hash, time() + 86400 * 30, '/');
                $success_msg = __a('admin.msg.credentials_changed', '✓ Admin-Zugangsdaten (Passwort / PIN) wurden erfolgreich geändert!');
            } else {
                $error_msg = __a('admin.msg.credentials_save_error', 'Fehler beim Speichern der neuen Zugangsdaten.');
            }
        }
    }

    /**
     * Verarbeitet Sicherheits- und E-Mail-Konfigurationen (Upload-Pfad, SMTP, Captcha-Icons).
     */
    protected static function handleSecurity(string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        $isSandbox = class_exists('SandboxManager') && SandboxManager::isDemoActive();
        $upload_dir = trim($_POST['upload_dir'] ?? 'images/uploads');
        if (empty($upload_dir)) {
            $upload_dir = 'images/uploads';
        }
        $data['settings']['upload_dir'] = $upload_dir;

        if (!$isSandbox) {
            $target_abs = self::rootPath() . '/' . trim($upload_dir, '/\\');
            if (!is_dir($target_abs)) {
                @mkdir($target_abs, 0755, true);
            }
        }

        $smtp_enabled = !empty($_POST['smtp_enabled']);
        $smtp_host = trim($_POST['smtp_host'] ?? '');
        $smtp_port = (int)($_POST['smtp_port'] ?? 587);
        $smtp_secure = trim($_POST['smtp_secure'] ?? 'tls');
        $smtp_user = trim($_POST['smtp_user'] ?? '');
        $smtp_pass_new = $_POST['smtp_pass'] ?? '';
        $smtp_from_email = trim($_POST['smtp_from_email'] ?? '');
        $smtp_from_name = trim($_POST['smtp_from_name'] ?? 'Atelier Musterfrau');

        if (!isset($data['settings']['smtp']) || !is_array($data['settings']['smtp'])) {
            $data['settings']['smtp'] = [];
        }

        $data['settings']['smtp']['enabled'] = $smtp_enabled;
        $data['settings']['smtp']['host'] = $smtp_host;
        $data['settings']['smtp']['port'] = ($smtp_port > 0) ? $smtp_port : 587;
        $data['settings']['smtp']['secure'] = in_array($smtp_secure, ['tls', 'ssl', 'none']) ? $smtp_secure : 'tls';
        $data['settings']['smtp']['user'] = $smtp_user;
        if (!empty($smtp_pass_new)) {
            $data['settings']['smtp']['pass'] = $smtp_pass_new;
        }
        $data['settings']['smtp']['from_email'] = $smtp_from_email;
        $data['settings']['smtp']['from_name'] = $smtp_from_name;

        // Modulare Captcha-Auswahl-Engine (Phase 16)
        $captcha_mode = trim($_POST['captcha_mode'] ?? CaptchaManager::MODE_ICONS);
        if (in_array($captcha_mode, [CaptchaManager::MODE_ICONS, CaptchaManager::MODE_MATH, CaptchaManager::MODE_CANVAS, CaptchaManager::MODE_HONEYPOT], true)) {
            $data['settings']['captcha_mode'] = $captcha_mode;
        }

        $data['settings']['impressum_email_captcha'] = !empty($_POST['impressum_email_captcha']);
        $data['settings']['contact_email_captcha'] = !empty($_POST['contact_email_captcha']);

        $submitted_captcha = $_POST['captcha_icons'] ?? [];
        $captcha_error = false;
        if (is_array($submitted_captcha) && !empty($submitted_captcha)) {
            $all_available_icons = CaptchaManager::getAllIcons();
            $valid_captcha_icons = [];
            foreach ($submitted_captcha as $c_id) {
                if (isset($all_available_icons[$c_id]) && !in_array($c_id, $valid_captcha_icons, true)) {
                    $valid_captcha_icons[] = $c_id;
                }
            }
            if (count($valid_captcha_icons) === 4) {
                $data['settings']['captcha_icons'] = $valid_captcha_icons;
            } elseif ($captcha_mode === CaptchaManager::MODE_ICONS) {
                $captcha_error = true;
                $error_msg = __a('admin.msg.captcha_4_icons', 'Bitte wähle genau 4 Symbole für den Spamschutz im Kontaktformular aus (aktuell ausgewählt: {count}).', null, ['count' => count($valid_captcha_icons)]);
            }
        } elseif ($captcha_mode === CaptchaManager::MODE_ICONS && empty($data['settings']['captcha_icons'])) {
            $data['settings']['captcha_icons'] = ['basket', 'branch', 'paw', 'sun'];
        }

        if (!isset($data['settings']['prod_security']) || !is_array($data['settings']['prod_security'])) {
            $data['settings']['prod_security'] = [];
        }

        // Phase 17: Live-Server-Deployment, SSL/HSTS-Härtung & Produktions-Sicherheit
        $hsts_mode = trim($_POST['prod_hsts_mode'] ?? '');
        if (!in_array($hsts_mode, ['server', 'preload', 'subdomains', 'standard', 'off'], true)) {
            $hsts_mode = !empty($_POST['prod_hsts_preload']) ? 'preload' : 'server';
        }
        $data['settings']['prod_security']['hsts_mode'] = $hsts_mode;
        $data['settings']['prod_security']['hsts_preload'] = ($hsts_mode === 'preload');
        $data['settings']['prod_security']['production_csp'] = !empty($_POST['prod_production_csp']);
        $data['settings']['prod_security']['trusted_proxies'] = trim($_POST['prod_trusted_proxies'] ?? '127.0.0.1, ::1');
        $data['settings']['prod_security']['alert_email'] = trim($_POST['prod_alert_email'] ?? '');
        $data['settings']['prod_security']['alert_on_bruteforce'] = !empty($_POST['prod_alert_on_bruteforce']);
        $data['settings']['prod_security']['alert_cooldown_minutes'] = max(5, (int)($_POST['prod_alert_cooldown_minutes'] ?? 15));

        SecurityManager::setProductionSettings($data['settings']['prod_security']);

        if (!$captcha_error) {
            if (save_data($dataFile, $data)) {
                $success_msg = __a('admin.msg.security_settings_saved', '✓ Spamschutz-, SMTP-, Upload- und Produktions-Sicherheitseinstellungen erfolgreich gespeichert.');
            } else {
                $reason = StorageManager::getLastError();
                $error_msg = 'Fehler beim Speichern der Einstellungen: ' . $reason;
            }
        }
    }

    /**
     * Sendet eine Test-E-Mail über den konfigurierten SMTP-Server.
     */
    protected static function handleSmtpTest(array $data, string &$success_msg, string &$error_msg): void {
        if (class_exists('SandboxManager') && SandboxManager::isDemoActive()) {
            $success_msg = __a('admin.msg.smtp_demo_ok', '✓ Demo-Modus: SMTP-Verbindungstest wurde erfolgreich simuliert (keine reale E-Mail versendet).');
            return;
        }

        $test_to = trim($_POST['test_to_email'] ?? ($data['texts']['contact_email'] ?? ''));
        if (empty($test_to) || !filter_var($test_to, FILTER_VALIDATE_EMAIL)) {
            $error_msg = __a('admin.msg.smtp_invalid_email', 'Bitte gib eine gültige Ziel-E-Mail-Adresse für den SMTP-Test an.');
            return;
        }

        $cur_smtp = $data['settings']['smtp'] ?? [];
        if (empty($cur_smtp['enabled']) || empty($cur_smtp['host'])) {
            $error_msg = __a('admin.msg.smtp_not_configured', 'SMTP ist nicht aktiviert oder es ist kein SMTP-Host eingetragen. Bitte aktiviere SMTP und speichere die Einstellungen zuerst.');
            return;
        }

        $test_subject = 'SMTP-Verbindungstest | WeaveCMS';
        $test_html = '<div style="font-family:sans-serif; padding:20px; color:#2e6248; background:#fbf9f6; border:1px solid #e7dfd5; border-radius:12px;">'
                   . '<h2>🌿 SMTP-Verbindungstest erfolgreich!</h2>'
                   . '<p>Die E-Mail-Konfiguration für das Kontaktformular auf deiner Website funktioniert einwandfrei.</p>'
                   . '<p><b>Zeitpunkt:</b> ' . date('d.m.Y H:i:s') . '</p>'
                   . '<p><b>Host:</b> ' . htmlspecialchars($cur_smtp['host']) . ':' . (int)($cur_smtp['port'] ?? 587) . ' (' . htmlspecialchars($cur_smtp['secure'] ?? 'tls') . ')</p>'
                   . '</div>';
        $test_text = "SMTP-Test erfolgreich!\nZeitpunkt: " . date('d.m.Y H:i:s') . "\nServer: " . ($cur_smtp['host'] ?? '');

        $test_res = SimpleMailer::sendViaSmtp(
            $test_to,
            $test_subject,
            $test_html,
            $test_text,
            $test_to,
            'Admin Test',
            $cur_smtp
        );

        if ($test_res['success']) {
            $success_msg = __a('admin.msg.smtp_test_sent', '✓ SMTP-Verbindungstest erfolgreich! Eine Test-E-Mail wurde an {email} gesendet.', null, ['email' => htmlspecialchars($test_to)]);
        } else {
            $error_msg = 'SMTP-Verbindungstest fehlgeschlagen: ' . htmlspecialchars($test_res['error']);
        }
    }


    /**
     * Wendet ein ausgewähltes Projekt-Starter-Profil an (Phase: Backend-Vereinfachung).
     */
    protected static function handleApplyPreset(string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        $presetKey = trim($_POST['project_preset'] ?? '');
        if (empty($presetKey)) {
            $error_msg = __a('admin.msg.profile_invalid', 'Ungültiges Projekt-Profil ausgewählt.');
            return;
        }

        if (class_exists('SectionManager') && SectionManager::applyPreset($presetKey, $data)) {
            save_data($dataFile, $data);
            $presets = SectionManager::getPresets();
            $pName = $presets[$presetKey]['name'] ?? $presetKey;
            
            $missing = class_exists('PluginManager') ? PluginManager::getAllMissingSettings($data) : [];
            $missingCount = count($missing);
            if ($missingCount > 0) {
                $missingNames = array_map(fn($m) => $m['plugin_name'], $missing);
                $success_msg = __a('admin.msg.profile_activated_missing', 'Projekt-Profil „{name}“ erfolgreich aktiviert! Die sichtbaren Module und Menüs wurden angepasst. Hinweis: Bei {missing} fehlen noch erforderliche Einstellungen (siehe Hinweis unten).', null, ['name' => $pName, 'missing' => implode(', ', $missingNames)]);
            } else {
                $success_msg = __a('admin.msg.profile_activated', 'Projekt-Profil „{name}“ erfolgreich aktiviert! Die sichtbaren Sektionen und Module wurden angepasst.', null, ['name' => $pName]);
            }
        } else {
            $error_msg = __a('admin.msg.profile_apply_error', 'Das ausgewählte Profil konnte nicht angewendet werden.');
        }
    }

    /**
     * Speichert die Felddefinitionen für Custom Fields eines Moduls (Phase 28.2).
     */
    protected static function handleCustomFieldsDefAction(string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        $module = trim((string)($_POST['cf_module'] ?? ''));
        $allowed = ['pages', 'blog', 'courses', 'downloads'];
        if (!in_array($module, $allowed, true)) {
            $error_msg = __a('admin.msg.cf_invalid_module', 'Ungültiges Modul für Zusatzfelder.');
            return;
        }

        $raw_json = trim((string)($_POST['cf_definitions_json'] ?? ''));
        $defs = json_decode($raw_json, true);
        if (!is_array($defs)) {
            $error_msg = __a('admin.msg.cf_invalid_format', 'Fehler beim Verarbeiten der Felddefinitionen (ungültiges Format).');
            return;
        }

        if (CustomFieldManager::saveDefinitions($dataFile, $data, $module, $defs)) {
            $success_msg = __a('admin.msg.cf_updated', 'Zusatzfelder für Modul „{module}“ erfolgreich aktualisiert!', null, ['module' => htmlspecialchars($module)]);
        } else {
            $error_msg = __a('admin.msg.cf_save_error', 'Fehler beim Speichern der Zusatzfelder.');
        }
    }

}
