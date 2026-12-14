<?php
/**
 * Aktionskatalog, Kategorien & Presets für QuickActionManager.
 */
trait QuickActionCatalogTrait {

    /**
     * Liefert alle thematischen Kategorien des Aktionskatalogs.
     * @return array
     */
    public static function getCategories(): array {
        return [
            'content' => [
                'id'    => 'content',
                'name'  => (function_exists('__a') ? __a('admin.qa.cat_content', 'Inhalte & Redaktion') : 'Inhalte & Redaktion'),
                'icon'  => 'article',
                'color' => '#2563eb'
            ],
            'media' => [
                'id'    => 'media',
                'name'  => (function_exists('__a') ? __a('admin.qa.cat_media', 'Medien & Assets') : 'Medien & Assets'),
                'icon'  => 'perm_media',
                'color' => '#7c3aed'
            ],
            'communication' => [
                'id'    => 'communication',
                'name'  => (function_exists('__a') ? __a('admin.qa.cat_communication', 'Kommunikation & Postfach') : 'Kommunikation & Postfach'),
                'icon'  => 'inbox',
                'color' => '#d97706'
            ],
            'design' => [
                'id'    => 'design',
                'name'  => (function_exists('__a') ? __a('admin.qa.cat_design', 'Design & Layout') : 'Design & Layout'),
                'icon'  => 'palette',
                'color' => '#db2777'
            ],
            'system' => [
                'id'    => 'system',
                'name'  => (function_exists('__a') ? __a('admin.qa.cat_system', 'System, Sicherheit & Wartung') : 'System, Sicherheit & Wartung'),
                'icon'  => 'security',
                'color' => '#16a34a'
            ],
            'plugins' => [
                'id'    => 'plugins',
                'name'  => (function_exists('__a') ? __a('admin.qa.cat_plugins', 'Plugins & Integrationen') : 'Plugins & Integrationen'),
                'icon'  => 'extension',
                'color' => '#8b5cf6'
            ],
            'general' => [
                'id'    => 'general',
                'name'  => (function_exists('__a') ? __a('admin.qa.cat_general', 'Allgemein & Navigation') : 'Allgemein & Navigation'),
                'icon'  => 'public',
                'color' => '#2e6248'
            ]
        ];
    }

    /**
     * Liefert den vollständigen System-Aktionskatalog.
     * @return array
     */
    public static function getCatalog(): array {
        return [
            // ──────────────── INHALTE & REDAKTION ────────────────
            'new_blog_post' => [
                'id'          => 'new_blog_post',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_new_blog_post_title', 'Neuer Blogbeitrag') : 'Neuer Blogbeitrag'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_new_blog_post_desc', 'Neuen Artikel für das Journal verfassen') : 'Neuen Artikel für das Journal verfassen'),
                'category'    => 'content',
                'icon'        => 'article',
                'color'       => '#2563eb',
                'action_type' => 'tab',
                'target'      => 'tab-blog',
                'min_role'    => UserManager::ROLE_EDITOR
            ],
            'new_page' => [
                'id'          => 'new_page',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_new_page_title', 'Neue Einzelseite') : 'Neue Einzelseite'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_new_page_desc', 'Eigene Unterseite mit Seiteneditor erstellen') : 'Eigene Unterseite mit Seiteneditor erstellen'),
                'category'    => 'content',
                'icon'        => 'post_add',
                'color'       => '#0d9488',
                'action_type' => 'tab',
                'target'      => 'tab-pages',
                'min_role'    => UserManager::ROLE_EDITOR
            ],
            'edit_texts' => [
                'id'          => 'edit_texts',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_edit_texts_title', 'Texte bearbeiten') : 'Texte bearbeiten'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_edit_texts_desc', 'Startseiten- und Sektionstexte pflegen') : 'Startseiten- und Sektionstexte pflegen'),
                'category'    => 'content',
                'icon'        => 'edit_note',
                'color'       => '#16a34a',
                'action_type' => 'tab',
                'target'      => 'tab-texts',
                'min_role'    => UserManager::ROLE_EDITOR
            ],
            'manage_gallery' => [
                'id'          => 'manage_gallery',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_manage_gallery_title', 'Galerie pflegen') : 'Galerie pflegen'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_manage_gallery_desc', 'Galeriebilder, Filter und Kategorien verwalten') : 'Galeriebilder, Filter und Kategorien verwalten'),
                'category'    => 'content',
                'icon'        => 'add_photo_alternate',
                'color'       => '#8b5cf6',
                'action_type' => 'tab',
                'target'      => 'tab-gallery',
                'min_role'    => UserManager::ROLE_EDITOR
            ],
            'manage_courses' => [
                'id'          => 'manage_courses',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_manage_courses_title', 'Kurse & Workshops') : 'Kurse & Workshops'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_manage_courses_desc', 'Termine, Kursdaten und Teilnehmer verwalten') : 'Termine, Kursdaten und Teilnehmer verwalten'),
                'category'    => 'content',
                'icon'        => 'school',
                'color'       => '#ea580c',
                'action_type' => 'tab',
                'target'      => 'tab-courses',
                'min_role'    => UserManager::ROLE_EDITOR
            ],
            'manage_faqs' => [
                'id'          => 'manage_faqs',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_manage_faqs_title', 'FAQ-Einträge') : 'FAQ-Einträge'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_manage_faqs_desc', 'Häufig gestellte Fragen und Antworten pflegen') : 'Häufig gestellte Fragen und Antworten pflegen'),
                'category'    => 'content',
                'icon'        => 'quiz',
                'color'       => '#0284c7',
                'action_type' => 'tab',
                'target'      => 'tab-faqs',
                'min_role'    => UserManager::ROLE_EDITOR
            ],
            'manage_team' => [
                'id'          => 'manage_team',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_manage_team_title', 'Team & Profile') : 'Team & Profile'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_manage_team_desc', 'Teammitglieder und Ansprechpartner verwalten') : 'Teammitglieder und Ansprechpartner verwalten'),
                'category'    => 'content',
                'icon'        => 'badge',
                'color'       => '#4f46e5',
                'action_type' => 'tab',
                'target'      => 'tab-team',
                'min_role'    => UserManager::ROLE_EDITOR
            ],
            'manage_pricing' => [
                'id'          => 'manage_pricing',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_manage_pricing_title', 'Preistabellen') : 'Preistabellen'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_manage_pricing_desc', 'Leistungspakete und Konditionen konfigurieren') : 'Leistungspakete und Konditionen konfigurieren'),
                'category'    => 'content',
                'icon'        => 'payments',
                'color'       => '#059669',
                'action_type' => 'tab',
                'target'      => 'tab-pricing',
                'min_role'    => UserManager::ROLE_EDITOR
            ],
            'manage_downloads' => [
                'id'          => 'manage_downloads',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_manage_downloads_title', 'Downloads & Software') : 'Downloads & Software'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_manage_downloads_desc', 'Dateien, Versionen und Downloads verwalten') : 'Dateien, Versionen und Downloads verwalten'),
                'category'    => 'content',
                'icon'        => 'file_download',
                'color'       => '#0891b2',
                'action_type' => 'tab',
                'target'      => 'tab-downloads',
                'min_role'    => UserManager::ROLE_EDITOR
            ],
            'view_revisions' => [
                'id'          => 'view_revisions',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_view_revisions_title', 'Revisionshistorie') : 'Revisionshistorie'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_view_revisions_desc', 'Änderungsverlauf und Versionen einsehen') : 'Änderungsverlauf und Versionen einsehen'),
                'category'    => 'content',
                'icon'        => 'history',
                'color'       => '#64748b',
                'action_type' => 'tab',
                'target'      => 'tab-texts',
                'min_role'    => UserManager::ROLE_EDITOR
            ],

            // ──────────────── MEDIEN & ASSETS ────────────────
            'upload_media' => [
                'id'          => 'upload_media',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_upload_media_title', 'Datei hochladen') : 'Datei hochladen'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_upload_media_desc', 'Bilder, PDFs oder Archive direkt hochladen') : 'Bilder, PDFs oder Archive direkt hochladen'),
                'category'    => 'media',
                'icon'        => 'cloud_upload',
                'color'       => '#0284c7',
                'action_type' => 'tab',
                'target'      => 'tab-media',
                'trigger_js'  => 'focusMediaUpload',
                'min_role'    => UserManager::ROLE_EDITOR
            ],
            'media_library' => [
                'id'          => 'media_library',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_media_library_title', 'Mediathek öffnen') : 'Mediathek öffnen'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_media_library_desc', 'Dateien organisieren, filtern und Alt-Texte pflegen') : 'Dateien organisieren, filtern und Alt-Texte pflegen'),
                'category'    => 'media',
                'icon'        => 'perm_media',
                'color'       => '#7c3aed',
                'action_type' => 'tab',
                'target'      => 'tab-media',
                'min_role'    => UserManager::ROLE_EDITOR
            ],

            // ──────────────── KOMMUNIKATION & POSTFACH ────────────────
            'inbox' => [
                'id'          => 'inbox',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_inbox_title', 'Kontaktpostfach') : 'Kontaktpostfach'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_inbox_desc', 'Eingehende Nachrichten und Anfragen einsehen') : 'Eingehende Nachrichten und Anfragen einsehen'),
                'category'    => 'communication',
                'icon'        => 'inbox',
                'color'       => '#d97706',
                'action_type' => 'tab',
                'target'      => 'tab-inbox',
                'min_role'    => UserManager::ROLE_MODERATOR,
                'badge_key'   => 'inbox_unread'
            ],
            'smtp_settings' => [
                'id'          => 'smtp_settings',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_smtp_settings_title', 'SMTP- & Mail-Setup') : 'SMTP- & Mail-Setup'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_smtp_settings_desc', 'E-Mail-Server und Benachrichtigungen einrichten') : 'E-Mail-Server und Benachrichtigungen einrichten'),
                'category'    => 'communication',
                'icon'        => 'mark_email_read',
                'color'       => '#2563eb',
                'action_type' => 'tab',
                'target'      => 'tab-settings',
                'min_role'    => UserManager::ROLE_ADMIN
            ],
            'edit_impressum' => [
                'id'          => 'edit_impressum',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_edit_impressum_title', 'Impressum & Kontakt') : 'Impressum & Kontakt'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_edit_impressum_desc', 'Kontaktdaten, Anschrift und Rechtstexte pflegen') : 'Kontaktdaten, Anschrift und Rechtstexte pflegen'),
                'category'    => 'communication',
                'icon'        => 'contact_mail',
                'color'       => '#4b5563',
                'action_type' => 'tab',
                'target'      => 'tab-impressum',
                'min_role'    => UserManager::ROLE_EDITOR
            ],

            // ──────────────── DESIGN & LAYOUT ────────────────
            'theme_colors' => [
                'id'          => 'theme_colors',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_theme_colors_title', 'Design & Farben') : 'Design & Farben'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_theme_colors_desc', 'Farben, Typografie und Farbmodus anpassen') : 'Farben, Typografie und Farbmodus anpassen'),
                'category'    => 'design',
                'icon'        => 'palette',
                'color'       => '#db2777',
                'action_type' => 'tab',
                'target'      => 'tab-design',
                'min_role'    => UserManager::ROLE_ADMIN
            ],
            'menu_styles' => [
                'id'          => 'menu_styles',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_menu_styles_title', 'Menüstil & Navigation') : 'Menüstil & Navigation'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_menu_styles_desc', 'Navigationsleiste, Menüstil und Optionen wählen') : 'Navigationsleiste, Menüstil und Optionen wählen'),
                'category'    => 'design',
                'icon'        => 'menu_open',
                'color'       => '#9333ea',
                'action_type' => 'tab',
                'target'      => 'tab-display',
                'min_role'    => UserManager::ROLE_ADMIN
            ],
            'manage_logo' => [
                'id'          => 'manage_logo',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_manage_logo_title', 'Logo & Favicon') : 'Logo & Favicon'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_manage_logo_desc', 'Website-Logo, Motiv und Favicon austauschen') : 'Website-Logo, Motiv und Favicon austauschen'),
                'category'    => 'design',
                'icon'        => 'image',
                'color'       => '#059669',
                'action_type' => 'tab',
                'target'      => 'tab-display',
                'min_role'    => UserManager::ROLE_ADMIN
            ],
            'section_order' => [
                'id'          => 'section_order',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_section_order_title', 'Sektionen-Reihenfolge') : 'Sektionen-Reihenfolge'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_section_order_desc', 'Sektionen der Startseite per Kanban ordnen') : 'Sektionen der Startseite per Kanban ordnen'),
                'category'    => 'design',
                'icon'        => 'view_kanban',
                'color'       => '#ea580c',
                'action_type' => 'tab',
                'target'      => 'tab-display',
                'min_role'    => UserManager::ROLE_ADMIN
            ],
            'seo_settings' => [
                'id'          => 'seo_settings',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_seo_settings_title', 'SEO & Social Media') : 'SEO & Social Media'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_seo_settings_desc', 'Suchmaschinen-Titel, Meta-Tags und OpenGraph') : 'Suchmaschinen-Titel, Meta-Tags und OpenGraph'),
                'category'    => 'design',
                'icon'        => 'travel_explore',
                'color'       => '#0284c7',
                'action_type' => 'tab',
                'target'      => 'tab-seo',
                'min_role'    => UserManager::ROLE_ADMIN
            ],

            // ──────────────── SYSTEM, SICHERHEIT & WARTUNG ────────────────
            'create_backup' => [
                'id'          => 'create_backup',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_create_backup_title', '1-Klick-Sicherung') : '1-Klick-Sicherung'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_create_backup_desc', 'Vollständiges ZIP-Backup des Systems erstellen') : 'Vollständiges ZIP-Backup des Systems erstellen'),
                'category'    => 'system',
                'icon'        => 'folder_zip',
                'color'       => '#16a34a',
                'action_type' => 'tab',
                'target'      => 'tab-security',
                'min_role'    => UserManager::ROLE_ADMIN
            ],
            'system_logs' => [
                'id'          => 'system_logs',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_system_logs_title', 'Sicherheits-Logs') : 'Sicherheits-Logs'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_system_logs_desc', 'Ereignis- und Login-Protokolle einsehen') : 'Ereignis- und Login-Protokolle einsehen'),
                'category'    => 'system',
                'icon'        => 'receipt_long',
                'color'       => '#dc2626',
                'action_type' => 'tab',
                'target'      => 'tab-security',
                'min_role'    => UserManager::ROLE_ADMIN
            ],
            'database_status' => [
                'id'          => 'database_status',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_database_status_title', 'Datenbank & Storage') : 'Datenbank & Storage'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_database_status_desc', 'Speicher-Engine prüfen (JSON / MySQL)') : 'Speicher-Engine prüfen (JSON / MySQL)'),
                'category'    => 'system',
                'icon'        => 'storage',
                'color'       => '#4f46e5',
                'action_type' => 'tab',
                'target'      => 'tab-settings',
                'min_role'    => UserManager::ROLE_ADMIN
            ],
            'user_management' => [
                'id'          => 'user_management',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_user_management_title', 'Benutzerverwaltung') : 'Benutzerverwaltung'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_user_management_desc', 'Admin-, Moderator- und Redakteurkonten verwalten') : 'Admin-, Moderator- und Redakteurkonten verwalten'),
                'category'    => 'system',
                'icon'        => 'group',
                'color'       => '#6366f1',
                'action_type' => 'tab',
                'target'      => 'tab-users',
                'min_role'    => UserManager::ROLE_ADMIN
            ],
            'check_updates' => [
                'id'          => 'check_updates',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_check_updates_title', 'Updates prüfen') : 'Updates prüfen'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_check_updates_desc', 'Online auf neue Core- und Plugin-Updates prüfen') : 'Online auf neue Core- und Plugin-Updates prüfen'),
                'category'    => 'system',
                'icon'        => 'system_update',
                'color'       => '#2563eb',
                'action_type' => 'url',
                'target'      => '?tab=tab-dashboard&check_updates=1',
                'min_role'    => UserManager::ROLE_ADMIN
            ],

            // ──────────────── PLUGINS & INTEGRATIONEN ────────────────
            'plugin_manager' => [
                'id'          => 'plugin_manager',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_plugin_manager_title', 'Plugin-Manager') : 'Plugin-Manager'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_plugin_manager_desc', 'Erweiterungen verwalten, aktivieren und updaten') : 'Erweiterungen verwalten, aktivieren und updaten'),
                'category'    => 'plugins',
                'icon'        => 'extension',
                'color'       => '#8b5cf6',
                'action_type' => 'tab',
                'target'      => 'tab-plugins',
                'min_role'    => UserManager::ROLE_ADMIN
            ],
            'forum_admin' => [
                'id'          => 'forum_admin',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_forum_admin_title', 'Forum administrieren') : 'Forum administrieren'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_forum_admin_desc', 'Kategorien, Forenbeiträge und Moderation') : 'Kategorien, Forenbeiträge und Moderation'),
                'category'    => 'plugins',
                'icon'        => 'forum',
                'color'       => '#0d9488',
                'action_type' => 'tab',
                'target'      => 'tab-plugins',
                'min_role'    => UserManager::ROLE_ADMIN,
                'condition'   => 'plugin_forum'
            ],
            'shop_admin' => [
                'id'          => 'shop_admin',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_shop_admin_title', 'Shop & Bestellungen') : 'Shop & Bestellungen'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_shop_admin_desc', 'Artikel, Bestellungen und Zahlungen verwalten') : 'Artikel, Bestellungen und Zahlungen verwalten'),
                'category'    => 'plugins',
                'icon'        => 'shopping_bag',
                'color'       => '#ea580c',
                'action_type' => 'tab',
                'target'      => 'tab-plugins',
                'min_role'    => UserManager::ROLE_ADMIN,
                'condition'   => 'plugin_shop'
            ],
            'inventory_admin' => [
                'id'          => 'inventory_admin',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_inventory_admin_title', 'Warenwirtschaft') : 'Warenwirtschaft'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_inventory_admin_desc', 'Lagerbestände und Artikelkatalog öffnen') : 'Lagerbestände und Artikelkatalog öffnen'),
                'category'    => 'plugins',
                'icon'        => 'inventory_2',
                'color'       => '#7c3aed',
                'action_type' => 'tab',
                'target'      => 'tab-plugins',
                'min_role'    => UserManager::ROLE_ADMIN,
                'condition'   => 'plugin_inventory'
            ],
            'fleamarket_admin' => [
                'id'          => 'fleamarket_admin',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_fleamarket_admin_title', 'Flohmarkt verwalten') : 'Flohmarkt verwalten'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_fleamarket_admin_desc', 'Kleinanzeigen, Freigaben & Vor-Ort-Stände öffnen') : 'Kleinanzeigen, Freigaben & Vor-Ort-Stände öffnen'),
                'category'    => 'plugins',
                'icon'        => 'local_offer',
                'color'       => '#b45309',
                'action_type' => 'url',
                'target'      => '?tab=tab-plugins&plugin_settings=weave-fleamarket#tab-plugins',
                'min_role'    => UserManager::ROLE_EDITOR,
                'condition'   => 'plugin_fleamarket'
            ],

            // ──────────────── ALLGEMEIN ────────────────
            'live_website' => [
                'id'          => 'live_website',
                'title'       => (function_exists('__a') ? __a('admin.qa.act_live_website_title', 'Live-Website') : 'Live-Website'),
                'description' => (function_exists('__a') ? __a('admin.qa.act_live_website_desc', 'Öffentliche Website im neuen Browser-Tab öffnen') : 'Öffentliche Website im neuen Browser-Tab öffnen'),
                'category'    => 'general',
                'icon'        => 'open_in_new',
                'color'       => '#2e6248',
                'action_type' => 'url',
                'target'      => '../',
                'open_blank'  => true,
                'min_role'    => UserManager::ROLE_EDITOR
            ]
        ];
    }

    /**
     * Vordefinierte Workflow-Profile (Presets) für die 1-Klick-Auswahl.
     * @return array
     */
    public static function getPresets(): array {
        return [
            'preset_allrounder' => [
                'id'          => 'preset_allrounder',
                'name'        => (function_exists('__a') ? __a('admin.qa.preset_allrounder_name', 'Allrounder / Standard') : 'Allrounder / Standard'),
                'description' => (function_exists('__a') ? __a('admin.qa.preset_allrounder_desc', 'Ausgewogene Mischung der wichtigsten täglichen Handgriffe für Admins & Teams.') : 'Ausgewogene Mischung der wichtigsten täglichen Handgriffe für Admins & Teams.'),
                'icon'        => 'tune',
                'actions'     => [
                    'new_blog_post', 'manage_gallery', 'upload_media', 'inbox',
                    'create_backup', 'theme_colors', 'live_website'
                ]
            ],
            'preset_editor' => [
                'id'          => 'preset_editor',
                'name'        => (function_exists('__a') ? __a('admin.qa.preset_editor_name', 'Redakteur / Content-Fokus') : 'Redakteur / Content-Fokus'),
                'description' => (function_exists('__a') ? __a('admin.qa.preset_editor_desc', 'Fokus auf Beiträge, neue Seiten, Medien-Upload und Bildgalerien.') : 'Fokus auf Beiträge, neue Seiten, Medien-Upload und Bildgalerien.'),
                'icon'        => 'edit',
                'actions'     => [
                    'new_blog_post', 'new_page', 'edit_texts', 'manage_gallery',
                    'upload_media', 'media_library', 'edit_impressum', 'live_website'
                ]
            ],
            'preset_admin' => [
                'id'          => 'preset_admin',
                'name'        => (function_exists('__a') ? __a('admin.qa.preset_admin_name', 'Administrator / Wartung') : 'Administrator / Wartung'),
                'description' => (function_exists('__a') ? __a('admin.qa.preset_admin_desc', 'Fokus auf Backups, Logs, User-Management, System-Audit und Updates.') : 'Fokus auf Backups, Logs, User-Management, System-Audit und Updates.'),
                'icon'        => 'admin_panel_settings',
                'actions'     => [
                    'create_backup', 'user_management', 'system_logs', 'database_status',
                    'check_updates', 'plugin_manager', 'seo_settings', 'live_website'
                ]
            ],
            'preset_minimal' => [
                'id'          => 'preset_minimal',
                'name'        => (function_exists('__a') ? __a('admin.qa.preset_minimal_name', 'Minimalist') : 'Minimalist'),
                'description' => (function_exists('__a') ? __a('admin.qa.preset_minimal_desc', 'Nur 4 essenzielle Kern-Aktionen für maximale Übersicht und schnelles Arbeiten.') : 'Nur 4 essenzielle Kern-Aktionen für maximale Übersicht und schnelles Arbeiten.'),
                'icon'        => 'crop_portrait',
                'actions'     => [
                    'new_blog_post', 'manage_gallery', 'inbox', 'live_website'
                ]
            ]
        ];
    }

    /**
     * Ermittelt die Standard-Aktionen abhängig von der Rolle des Benutzers.
     * @param string|null $role
     * @return array
     */
    public static function getDefaultActionIds(?string $role = null): array {
        if ($role === UserManager::ROLE_EDITOR) {
            return self::getPresets()['preset_editor']['actions'];
        }
        return self::getPresets()['preset_allrounder']['actions'];
    }
}
