<?php
/**
 * ============================================================================
 * WeaveCMS Section Manager (Phase 6: Modulare Sektionen & Seiten-Manager)
 * ============================================================================
 * Verwaltet modulare Seitenbereiche, Reihenfolge, Sichtbarkeit und Menü-Sync.
 */

class SectionManager {
    /**
     * Unterstützte Sektions-Typen.
     */
    const TYPE_HERO = 'hero';
    const TYPE_GALLERY = 'gallery';
    const TYPE_COURSES = 'courses';
    const TYPE_ABOUT = 'about';
    const TYPE_PAST_COURSES = 'past_courses';
    const TYPE_CUSTOM_TEXT = 'custom_text';
    const TYPE_BLOG = 'blog';
    const TYPE_FAQ = 'faq';
    const TYPE_TEAM = 'team';
    const TYPE_DOWNLOADS = 'downloads';
    const TYPE_PRICING = 'pricing';

    /**
     * Phase 18: Website-Architektur-Modi.
     */
    const ARCHITECTURE_ONEPAGE = 'onepage';
    const ARCHITECTURE_MULTIPAGE = 'multipage';
    const ARCHITECTURE_HYBRID = 'hybrid';

    /**
     * Phase 19: Menü-Stile & Positionen.
     */
    const MENU_STYLE_HORIZONTAL_MINIMAL = 'horizontal_minimal';
    const MENU_STYLE_HORIZONTAL_ICONS   = 'horizontal_icons';
    const MENU_STYLE_VERTICAL_SIDEBAR   = 'vertical_sidebar';
    const SIDEBAR_POS_LEFT  = 'left';
    const SIDEBAR_POS_RIGHT = 'right';

    /**
     * Sektions-Platzierung (Startseite vs. Unterseite vs. Beides).
     */
    const PLACEMENT_BOTH = 'both';
    const PLACEMENT_HOME = 'home';
    const PLACEMENT_PAGE = 'page';

    /**
     * Registrierte externe/Plugin-Sektionstypen.
     * @var array<string, array>
     */
    protected static array $customSectionTypes = [];

    /**
     * Registriert einen neuen Sektionstyp dynamisch (z. B. durch ein Plugin).
     *
     * @param string $type Eindeutiger Typ-Bezeichner (z. B. 'courses', 'downloads')
     * @param array $definition Sektions-Definition (title, nav_label, icon, render_callback, etc.)
     * @return void
     */
    public static function registerSectionType(string $type, array $definition): void {
        self::$customSectionTypes[$type] = array_merge([
            'id' => $type,
            'type' => $type,
            'title' => ucfirst($type),
            'nav_label' => ucfirst($type),
            'icon' => 'extension',
            'visible' => true,
            'in_nav' => true,
            'can_delete' => true,
            'placement' => self::PLACEMENT_BOTH,
            'admin_tab' => null,
            'render_callback' => null
        ], $definition);
    }

    /**
     * Gibt alle registrierten benutzerdefinierten Sektionstypen zurück.
     * @return array<string, array>
     */
    public static function getRegisteredSectionTypes(): array {
        return self::$customSectionTypes;
    }

    /**
     * Verfügbare Projekt-Starter-Profile (Presets).
     * @return array<string, array>
     */
    /**
     * Verfügbare Projekt-Starter-Profile (Presets).
     * @return array<string, array>
     */
    public static function getPresets(): array {
        return [
            'portfolio' => [
                'name' => 'Portfolio & Galerie',
                'description' => 'Ideal für Fotografen, Handwerker, Designer und Künstler. Fokus auf Bildpräsentation und Werkstücke.',
                'icon' => 'photo_library',
                'active_sections' => ['hero', 'gallery', 'about'],
                'active_plugins' => []
            ],
            'business' => [
                'name' => 'Unternehmen & Service',
                'description' => 'Für Betriebe, Dienstleister und Kanzleien. Vorstellung des Teams, FAQs, Preise und Leistungen.',
                'icon' => 'business',
                'active_sections' => ['hero', 'pricing', 'faq', 'team', 'about'],
                'active_plugins' => []
            ],
            'blog' => [
                'name' => 'Blog & Magazin',
                'description' => 'Für Autoren, News und Content Creator mit Blog-Artikeln und Über-mich-Bereich.',
                'icon' => 'newspaper',
                'active_sections' => ['hero', 'blog', 'about'],
                'active_plugins' => []
            ],
            'workshops' => [
                'name' => 'Workshops & Events',
                'description' => 'Für Kursanbieter, Dozenten und Kreativ-Workshops mit Terminbuchung und Impressionen.',
                'icon' => 'event',
                'active_sections' => ['hero', 'courses', 'past_courses', 'faq', 'about'],
                'active_plugins' => ['weave-workshops']
            ],
            'shop' => [
                'name' => 'Online-Shop & Verkauf',
                'description' => 'Für Händler, Manufakturen und Kunsthandwerker: Produktkatalog, Warenkorb, Kasse und Galerie.',
                'icon' => 'shopping_cart',
                'active_sections' => ['hero', 'shop', 'gallery', 'about'],
                'active_plugins' => ['weave-shop', 'weave-inventory']
            ],
            'minimal' => [
                'name' => 'Minimaler One-Pager',
                'description' => 'Schlanke digitale Visitenkarte oder Landing-Page mit Hauptüberschrift und Einleitung.',
                'icon' => 'web',
                'active_sections' => ['hero', 'about'],
                'active_plugins' => []
            ],
            'all' => [
                'name' => 'Vollständig (Alle Module)',
                'description' => 'Alle Sektionen und Module sind aktiv für maximale Gestaltungsfreiheit.',
                'icon' => 'view_quilt',
                'active_sections' => ['hero', 'gallery', 'courses', 'past_courses', 'blog', 'pricing', 'faq', 'team', 'downloads', 'shop', 'about', 'custom_text'],
                'active_plugins' => ['weave-shop', 'weave-inventory', 'weave-workshops', 'weave-downloads']
            ]
        ];
    }

    /**
     * Liefert den lesbaren Namen / Titel einer Sektion anhand ihrer ID bzw. ihres Typs.
     * @param string $typeOrId
     * @return string
     */
    public static function getSectionTitle(string $typeOrId): string {
        $titles = [
            'hero'         => 'Hero',
            'gallery'      => 'Galerie & Portfolio',
            'courses'      => 'Events & Termine',
            'past_courses' => 'Impressionen & Rückblick',
            'blog'         => 'Blog',
            'pricing'      => 'Preise',
            'faq'          => 'FAQ',
            'team'         => 'Team',
            'downloads'    => 'Downloads',
            'shop'         => 'Shop',
            'about'        => 'Über uns',
            'custom_text'  => 'Freitext',
            'contact'      => 'Kontakt',
            'impressum'    => 'Impressum'
        ];
        if (isset($titles[$typeOrId])) {
            return $titles[$typeOrId];
        }
        if (isset(self::$customSectionTypes[$typeOrId]['title'])) {
            return self::$customSectionTypes[$typeOrId]['title'];
        }
        return ucfirst(str_replace('_', ' ', $typeOrId));
    }

    /**
     * Wendet ein Projekt-Starter-Profil an und aktiviert die zugehörigen Module & Plugins.
     *
     * @param string $presetKey Profil-Schlüssel (portfolio, business, blog, workshops, shop, minimal, all)
     * @param array $data Gesamtdatenstruktur (wird per Referenz angepasst)
     * @return bool True bei Erfolg
     */
    public static function applyPreset(string $presetKey, array &$data): bool {
        $presets = self::getPresets();
        if (!isset($presets[$presetKey])) {
            return false;
        }

        $preset = $presets[$presetKey];
        $activeList = $preset['active_sections'];

        // 1. Zugehörige Plugins in $data['plugins']['active'] aktivieren
        if (!empty($preset['active_plugins']) && is_array($preset['active_plugins'])) {
            if (!isset($data['plugins']) || !is_array($data['plugins'])) {
                $data['plugins'] = ['active' => [], 'configs' => []];
            }
            if (!isset($data['plugins']['active']) || !is_array($data['plugins']['active'])) {
                $data['plugins']['active'] = [];
            }
            foreach ($preset['active_plugins'] as $pSlug) {
                if (!in_array($pSlug, $data['plugins']['active'], true)) {
                    $data['plugins']['active'][] = $pSlug;
                }
            }
        }

        // Falls Shop im Profil aktiviert werden soll, im Plugin section_enabled aktivieren
        if (in_array('shop', $activeList, true) || $presetKey === 'all') {
            foreach (['weave-shop', 'shop'] as $shopCfgKey) {
                if (!isset($data['plugins']['configs'][$shopCfgKey]) || !is_array($data['plugins']['configs'][$shopCfgKey])) {
                    $data['plugins']['configs'][$shopCfgKey] = [];
                }
                $data['plugins']['configs'][$shopCfgKey]['section_enabled'] = true;
            }
        }

        // Aktive Plugins im aktuellen PHP-Kontext nachladen
        if (class_exists('PluginManager')) {
            PluginManager::loadActivePlugins($data, 'admin');
        }

        // 2. Sektionen sicherstellen (inkl. Plugin-Filter der neu aktivierten Plugins)
        self::ensureSections($data);

        // 3. Sichtbarkeit der Sektionen setzen
        foreach ($data['sections'] as &$sec) {
            $secType = $sec['type'] ?? $sec['id'];
            if ($presetKey === 'all') {
                $sec['visible'] = true;
            } else {
                $sec['visible'] = in_array($secType, $activeList, true);
            }
        }
        unset($sec);

        if (!isset($data['settings']) || !is_array($data['settings'])) {
            $data['settings'] = [];
        }
        $data['settings']['project_preset'] = $presetKey;

        return true;
    }

    /**
     * Ermittelt, ob das gespeicherte Schnellstart-Profil noch exakt den aktuell
     * sichtbaren Sektionen & aktiven Plugins entspricht, oder ob es manuell
     * angepasst wurde ('custom').
     */
    public static function detectActivePresetKey(array $data): string {
        $presets = self::getPresets();
        $stored = (string)($data['settings']['project_preset'] ?? 'all');
        if (!isset($presets[$stored])) {
            return 'custom';
        }
        $preset = $presets[$stored];

        $visibleTypes = [];
        foreach (self::ensureSections($data) as $sec) {
            if (!empty($sec['visible'])) {
                $visibleTypes[] = (string)($sec['type'] ?? $sec['id'] ?? '');
            }
        }
        $expectedSections = $preset['active_sections'] ?? [];
        foreach ($expectedSections as $reqSec) {
            if (!in_array($reqSec, $visibleTypes, true)) {
                return 'custom';
            }
        }
        if ($stored !== 'all') {
            foreach ($visibleTypes as $visSec) {
                if (!in_array($visSec, $expectedSections, true)) {
                    return 'custom';
                }
            }
        }

        $activePlugins = is_array($data['plugins']['active'] ?? null) ? $data['plugins']['active'] : [];
        foreach (($preset['active_plugins'] ?? []) as $reqPlugin) {
            if (!in_array($reqPlugin, $activePlugins, true)) {
                return 'custom';
            }
        }

        return $stored;
    }

    /**
     * Liefert das Standard-Material-Icon für einen Sektionstyp oder ein Element (Phase 19).
     * @param string $typeOrId
     * @return string
     */
    public static function getDefaultIcon(string $typeOrId): string {
        if (isset(self::$customSectionTypes[$typeOrId]['icon'])) {
            return self::$customSectionTypes[$typeOrId]['icon'];
        }
        $map = [
            'hero' => 'flag',
            'gallery' => 'photo_library',
            'courses' => 'event',
            'past_courses' => 'photo_camera',
            'blog' => 'newspaper',
            'pricing' => 'sell',
            'faq' => 'quiz',
            'team' => 'groups',
            'downloads' => 'file_download',
            'about' => 'badge',
            'custom_text' => 'article',
            'webtrees' => 'account_tree',
            'shop' => 'storefront',
            'contact' => 'mail',
            'impressum' => 'policy',
            'page' => 'article'
        ];
        return $map[$typeOrId] ?? 'bookmark';
    }

    /**
     * Standard-Sektionen für WeaveCMS.
     * @return array
     */
    public static function getDefaultSections(): array {
        return [
            [
                'id' => 'hero',
                'type' => self::TYPE_HERO,
                'title' => 'Hero-Bereich & Hauptüberschrift',
                'nav_label' => 'Start',
                'visible' => true,
                'in_nav' => false,
                'can_delete' => false,
                'placement' => self::PLACEMENT_HOME
            ],
            [
                'id' => 'gallery',
                'type' => self::TYPE_GALLERY,
                'title' => 'Galerie & Portfolio',
                'nav_label' => 'Galerie',
                'visible' => true,
                'in_nav' => true,
                'can_delete' => false,
                'placement' => self::PLACEMENT_BOTH
            ],
            [
                'id' => 'courses',
                'type' => self::TYPE_COURSES,
                'title' => 'Events & Termine',
                'nav_label' => 'Events',
                'visible' => true,
                'in_nav' => true,
                'can_delete' => false,
                'placement' => self::PLACEMENT_BOTH
            ],
            [
                'id' => 'past_courses',
                'type' => self::TYPE_PAST_COURSES,
                'title' => 'Impressionen & Rückblick',
                'nav_label' => 'Impressionen',
                'visible' => true,
                'in_nav' => false,
                'can_delete' => false,
                'placement' => self::PLACEMENT_BOTH
            ],
            [
                'id' => 'blog',
                'type' => self::TYPE_BLOG,
                'title' => 'Aktuelles & Blog',
                'nav_label' => 'Blog',
                'visible' => true,
                'in_nav' => true,
                'can_delete' => false,
                'placement' => self::PLACEMENT_BOTH
            ],
            [
                'id' => 'pricing',
                'type' => self::TYPE_PRICING,
                'title' => 'Leistungen & Preise',
                'nav_label' => 'Preise',
                'visible' => true,
                'in_nav' => true,
                'can_delete' => false,
                'placement' => self::PLACEMENT_BOTH
            ],
            [
                'id' => 'faq',
                'type' => self::TYPE_FAQ,
                'title' => 'Häufige Fragen (FAQ)',
                'nav_label' => 'FAQ',
                'visible' => true,
                'in_nav' => true,
                'can_delete' => false,
                'placement' => self::PLACEMENT_BOTH
            ],
            [
                'id' => 'team',
                'type' => self::TYPE_TEAM,
                'title' => 'Unser Team & Meister',
                'nav_label' => 'Team',
                'visible' => true,
                'in_nav' => true,
                'can_delete' => false,
                'placement' => self::PLACEMENT_BOTH
            ],
            [
                'id' => 'downloads',
                'type' => self::TYPE_DOWNLOADS,
                'title' => 'Downloads & Dokumente',
                'nav_label' => 'Downloads',
                'visible' => true,
                'in_nav' => false,
                'can_delete' => false,
                'placement' => self::PLACEMENT_BOTH
            ],
            [
                'id' => 'about',
                'type' => self::TYPE_ABOUT,
                'title' => 'Über mich & Atelier',
                'nav_label' => 'Über mich',
                'visible' => true,
                'in_nav' => true,
                'can_delete' => false,
                'placement' => self::PLACEMENT_BOTH
            ]
        ];
    }

    /**
     * Liefert den aktuellen Website-Architekturmodus (onepage, multipage, hybrid).
     * @param array $data
     * @return string
     */
    public static function getSiteArchitecture(array $data): string {
        $arch = $data['settings']['site_architecture'] ?? ($data['settings']['architecture_mode'] ?? ($data['settings']['page_architecture'] ?? self::ARCHITECTURE_ONEPAGE));
        if (!in_array($arch, [self::ARCHITECTURE_ONEPAGE, self::ARCHITECTURE_MULTIPAGE, self::ARCHITECTURE_HYBRID], true)) {
            $arch = self::ARCHITECTURE_ONEPAGE;
        }
        return $arch;
    }

    /**
     * Stellt sicher, dass $data['sections'] existiert und alle Standardsektionen enthält.
     * @param array $data
     * @return array
     */
    public static function ensureSections(array &$data): array {
        if (!isset($data['sections']) || !is_array($data['sections']) || empty($data['sections'])) {
            $data['sections'] = self::getDefaultSections();
        } else {
            $defaults = self::getDefaultSections();
            $existing_types = [];
            foreach ($data['sections'] as $s) {
                $existing_types[] = $s['type'] ?? $s['id'];
            }

            foreach ($defaults as $def) {
                if (!in_array($def['type'], $existing_types, true)) {
                    $data['sections'][] = $def;
                }
            }
        }

        // Standard-Platzierung sicherstellen falls noch nicht vorhanden
        foreach ($data['sections'] as &$sec) {
            if (!isset($sec['placement'])) {
                $sec['placement'] = ($sec['id'] === 'hero') ? self::PLACEMENT_HOME : self::PLACEMENT_BOTH;
            }
        }
        unset($sec);

        // Plugin-registrierte Sektionen einbinden (z. B. Webtrees Stammbaum, Online-Shop)
        if (class_exists('PluginManager')) {
            $pluginSections = PluginManager::applyFilters('registered_sections', [], $data);
            if (!empty($pluginSections) && is_array($pluginSections)) {
                $existing_ids = [];
                foreach ($data['sections'] as $s) {
                    $existing_ids[] = $s['id'] ?? ($s['type'] ?? '');
                }
                foreach ($pluginSections as $pSec) {
                    $secId = $pSec['id'] ?? ($pSec['type'] ?? '');
                    if (!empty($secId) && !in_array($secId, $existing_ids, true)) {
                        if (!isset($pSec['placement'])) {
                            $pSec['placement'] = self::PLACEMENT_BOTH;
                        }
                        $data['sections'][] = $pSec;
                    }
                }
            }
        }

        // Dynamisch registrierte Sektionstypen (z. B. via SectionManager::registerSectionType) einbinden
        if (!empty(self::$customSectionTypes)) {
            $existing_ids = [];
            foreach ($data['sections'] as $s) {
                $existing_ids[] = $s['id'] ?? ($s['type'] ?? '');
            }
            foreach (self::$customSectionTypes as $cType => $cDef) {
                if (!in_array($cType, $existing_ids, true)) {
                    $data['sections'][] = [
                        'id' => $cDef['id'] ?? $cType,
                        'type' => $cType,
                        'title' => $cDef['title'] ?? ucfirst($cType),
                        'nav_label' => $cDef['nav_label'] ?? ucfirst($cType),
                        'visible' => $cDef['visible'] ?? true,
                        'in_nav' => $cDef['in_nav'] ?? true,
                        'can_delete' => $cDef['can_delete'] ?? true,
                        'placement' => $cDef['placement'] ?? self::PLACEMENT_BOTH
                    ];
                }
            }
        }

        return $data['sections'];
    }

    /**
     * Sucht eine Sektion anhand ihrer ID oder ihres Typs.
     * @param string $id
     * @param array $data
     * @return array|null
     */
    public static function getSectionById(string $id, array $data): ?array {
        $sections = self::ensureSections($data);
        foreach ($sections as $s) {
            if (($s['id'] ?? '') === $id || ($s['type'] ?? '') === $id) {
                return $s;
            }
        }
        return null;
    }

    /**
     * Prüft, ob eine Sektion als Standalone-Einzelseite aufgerufen werden kann.
     * @param string $secId
     * @param array $data
     * @return bool
     */
    public static function isSectionStandalonePage(string $secId, array $data): bool {
        $sec = self::getSectionById($secId, $data);
        if (!$sec || empty($sec['visible'])) {
            return false;
        }
        // Hero ist reine Startseiten-Komponente
        if ($sec['id'] === 'hero') {
            return false;
        }
        return true;
    }

    /**
     * Liefert alle sichtbaren Sektionen in der konfigurierten Reihenfolge.
     * @param array $data
     * @return array
     */
    public static function getVisibleSections(array $data): array {
        $sections = self::ensureSections($data);
        $visible = array_values(array_filter($sections, function($sec) use ($data) {
            if (empty($sec['visible'])) {
                return false;
            }

            // Falls Sektion zu einem Plugin gehört, muss dieses Plugin auch aktiv und aktiviert sein
            $pluginSlug = $sec['plugin'] ?? '';
            if (empty($pluginSlug)) {
                if (($sec['type'] ?? '') === 'webtrees') $pluginSlug = 'webtrees-genealogy';
                if (($sec['type'] ?? '') === 'shop') $pluginSlug = 'weave-shop';
                if (($sec['type'] ?? '') === 'helpdesk') $pluginSlug = 'weave-helpdesk';
            }
            if (!empty($pluginSlug) && class_exists('PluginManager')) {
                if (!PluginManager::isPluginActive($pluginSlug, $data) && !PluginManager::isPluginActive(str_replace('weave-', '', $pluginSlug), $data)) {
                    return false;
                }
                $cfg = PluginManager::getPluginConfig($pluginSlug, $data);
                if (isset($cfg['section_enabled']) && empty($cfg['section_enabled'])) {
                    return false;
                }
            }

            return true;
        }));

        if (class_exists('PluginManager')) {
            $visible = PluginManager::applyFilters('visible_sections', $visible, $data);
        }

        if (class_exists('LanguageManager')) {
            $curLang = LanguageManager::detectLanguage($data);
            $primaryLang = LanguageManager::getPrimaryLanguage($data);
            foreach ($visible as &$sec) {
                if (!empty($sec['title_key'])) {
                    $sec['title'] = LanguageManager::t((string)$sec['title_key'], (string)($sec['title'] ?? ''), $curLang, $data);
                }
                if (!empty($sec['nav_label_key'])) {
                    $sec['nav_label'] = LanguageManager::t((string)$sec['nav_label_key'], (string)($sec['nav_label'] ?? ''), $curLang, $data);
                }
                if ($curLang !== $primaryLang) {
                    if (!empty($sec['translations'][$curLang]['title'])) {
                        $sec['title'] = $sec['translations'][$curLang]['title'];
                    } elseif (!empty($data['texts_i18n'][$curLang][$sec['id'] . '_title'])) {
                        $sec['title'] = $data['texts_i18n'][$curLang][$sec['id'] . '_title'];
                    }
                    if (!empty($sec['translations'][$curLang]['nav_label'])) {
                        $sec['nav_label'] = $sec['translations'][$curLang]['nav_label'];
                    }
                }
            }
            unset($sec);
        }

        return $visible;
    }

    /**
     * Liefert alle Sektionen, die auf der aktuellen Startseite dargestellt werden sollen.
     * Berücksichtigt den globalen Website-Architekturmodus (One-Pager vs. Multi-Page vs. Hybrid).
     * @param array $data
     * @return array
     */
    public static function getSectionsForHomePage(array $data): array {
        $visible = self::getVisibleSections($data);
        $arch = self::getSiteArchitecture($data);

        if ($arch === self::ARCHITECTURE_ONEPAGE) {
            return $visible;
        }

        return array_values(array_filter($visible, function($sec) use ($arch) {
            $secId = $sec['id'] ?? '';
            $placement = $sec['placement'] ?? self::PLACEMENT_BOTH;

            if ($arch === self::ARCHITECTURE_MULTIPAGE) {
                // Bei Multi-Page ist Hero immer auf der Startseite.
                if ($secId === 'hero') {
                    return true;
                }
                // Falls explizit 'home' konfiguriert ist, erscheint die Sektion auf der Startseite.
                if ($placement === self::PLACEMENT_HOME) {
                    return true;
                }
                // 'about' (Über mich) verbleibt bei 'both' auch auf der Startseite als Willkommens-Intro
                if ($secId === 'about' && $placement === self::PLACEMENT_BOTH) {
                    return true;
                }
                // Alle anderen Hauptsektionen (Galerie, Kurse, Blog, Downloads, Stammbaum, Shop)
                // laufen im Multi-Page-Modus als eigenständige Unterseiten.
                return false;
            }

            // Bei Hybrid: Sektionen mit Placement 'home' oder 'both' werden auf der Startseite gezeigt
            return ($placement === self::PLACEMENT_HOME || $placement === self::PLACEMENT_BOTH);
        }));
    }

    /**
     * Liefert alle Menüeinträge der sichtbaren Sektionen sowie sichtbare Einzelseiten.
     * Passt Links dynamisch an (Anker #id für One-Pager vs. ?page=id für Multi-Page).
     * Filtert Duplikate zwischen Einzelseiten und Sektionen intelligent heraus.
     * @param array $data
     * @return array
     */
    public static function getNavItems(array $data): array {
        $sections = self::getVisibleSections($data);
        $curLang = LanguageManager::detectLanguage($data);
        $primaryLang = LanguageManager::getPrimaryLanguage($data);
        $arch = self::getSiteArchitecture($data);

        // Aktive Custom Subpages erfassen, um redundante Sektionsanker zu vermeiden
        $activePageSlugs = [];
        if (!empty($data['pages']) && is_array($data['pages'])) {
            foreach ($data['pages'] as $p) {
                if (!empty($p['in_nav']) && RevisionManager::isItemVisible($p)) {
                    $slug = strtolower(trim((string)($p['slug'] ?? '')));
                    if ($slug !== '') {
                        $activePageSlugs[$slug] = true;
                    }
                }
            }
        }

        $items = array_values(array_filter($sections, function($sec) use ($activePageSlugs) {
            if (empty($sec['in_nav']) || empty($sec['nav_label'])) {
                return false;
            }
            $secId = strtolower(trim((string)($sec['id'] ?? '')));
            // Wenn für diesen Slug bereits eine eigene Seite im Menü aktiv ist, Sektion überspringen
            if (isset($activePageSlugs[$secId])) {
                return false;
            }
            $cleanSecId = str_replace('integration_', '', $secId);
            if (isset($activePageSlugs[$cleanSecId])) {
                return false;
            }
            return true;
        }));

        // Dynamische Link-Generierung nach Architektur-Modus
        foreach ($items as &$item) {
            $secId = $item['id'] ?? '';
            $placement = $item['placement'] ?? self::PLACEMENT_BOTH;
            $isSeparatePage = false;

            // Phase 19: Standard- oder individuelles Icon auflösen
            $item['icon'] = !empty($item['icon']) ? trim((string)$item['icon']) : self::getDefaultIcon($item['type'] ?? $item['id']);

            if ($arch === self::ARCHITECTURE_MULTIPAGE) {
                // In Multi-Page haben Sektionen außer Hero/reinen Home-Sektionen eigene URLs
                if ($secId !== 'hero' && $placement !== self::PLACEMENT_HOME) {
                    $isSeparatePage = true;
                }
            } elseif ($arch === self::ARCHITECTURE_HYBRID) {
                if ($placement === self::PLACEMENT_PAGE) {
                    $isSeparatePage = true;
                }
            }

            if ($isSeparatePage) {
                $item['url'] = '?page=' . urlencode($secId) . ($curLang !== $primaryLang ? '&lang=' . urlencode($curLang) : '');
                $item['is_separate_page'] = true;
            }
        }
        unset($item);

        // Auch sichtbare Einzelseiten (Custom Subpages & Modulare Seiten) ins Menü aufnehmen
        if (!empty($data['pages']) && is_array($data['pages'])) {
            foreach ($data['pages'] as $page) {
                if (!empty($page['in_nav']) && RevisionManager::isItemVisible($page)) {
                    $pageNavLabel = !empty($page['nav_label']) ? $page['nav_label'] : ($page['title'] ?? 'Seite');
                    if ($curLang !== $primaryLang && !empty($page['translations'][$curLang]['nav_label'])) {
                        $pageNavLabel = $page['translations'][$curLang]['nav_label'];
                    } elseif ($curLang !== $primaryLang && !empty($page['translations'][$curLang]['title'])) {
                        $pageNavLabel = $page['translations'][$curLang]['title'];
                    }
                    $items[] = [
                        'id' => 'page-' . ($page['slug'] ?? ''),
                        'nav_label' => $pageNavLabel,
                        'url' => '?page=' . urlencode($page['slug'] ?? '') . ($curLang !== $primaryLang ? '&lang=' . urlencode($curLang) : ''),
                        'is_external_link' => true,
                        'is_custom_page' => true,
                        'page_type' => $page['page_type'] ?? 'content',
                        'icon' => !empty($page['icon']) ? trim((string)$page['icon']) : 'article'
                    ];
                }
            }
        }

        // Mehrsprachige Menübeschriftungen übersetzen
        foreach ($items as &$item) {
            if (!empty($item['is_custom_page'])) {
                continue;
            }
            if (!empty($item['nav_label_key'])) {
                $item['nav_label'] = LanguageManager::t((string)$item['nav_label_key'], (string)($item['nav_label'] ?? ''), $curLang, $data);
            }
            if (!empty($item['title_key'])) {
                $item['title'] = LanguageManager::t((string)$item['title_key'], (string)($item['title'] ?? ''), $curLang, $data);
            }
            if ($curLang !== $primaryLang) {
                if (!empty($item['translations'][$curLang]['nav_label'])) {
                    $item['nav_label'] = $item['translations'][$curLang]['nav_label'];
                } else {
                    $key = 'nav.' . ($item['type'] ?? $item['id']);
                    $item['nav_label'] = LanguageManager::t($key, $item['nav_label'], $curLang);
                }
                if (!empty($item['translations'][$curLang]['title'])) {
                    $item['title'] = $item['translations'][$curLang]['title'];
                }
            }
        }
        unset($item);

        // Deduplizierung nach Ziel-Slug und bereinigtem Link
        $deduped = [];
        $seenTargets = [];
        foreach ($items as $navItem) {
            $rawUrl = $navItem['url'] ?? ('#' . ($navItem['id'] ?? ''));
            $targetSlug = '';
            if (preg_match('/[?&]page=([^&#]+)/i', $rawUrl, $m)) {
                $targetSlug = strtolower(urldecode($m[1]));
            } elseif (str_starts_with($rawUrl, '#')) {
                $targetSlug = strtolower(ltrim($rawUrl, '#'));
            } else {
                $targetSlug = strtolower((string)($navItem['id'] ?? ''));
            }
            $targetSlug = str_replace(['page-', 'integration_'], '', $targetSlug);
            $normalizedLabel = mb_strtolower(trim((string)($navItem['nav_label'] ?? '')));

            $key = $targetSlug !== '' ? $targetSlug : $normalizedLabel;
            if (isset($seenTargets[$key])) {
                continue;
            }
            $seenTargets[$key] = true;
            $deduped[] = $navItem;
        }

        return $deduped;
    }

    /**
     * Aktualisiert Titel, Menü-Beschriftung, Menü-Sichtbarkeit, Platzierung, Icon und Übersetzungen einer Sektion.
     * @param array $data
     * @param string $id
     * @param array $attributes ['title' => ..., 'nav_label' => ..., 'in_nav' => ..., 'placement' => ..., 'icon' => ..., 'translations' => ...]
     * @return bool
     */
    public static function updateSection(array &$data, string $id, array $attributes): bool {
        self::ensureSections($data);
        foreach ($data['sections'] as &$sec) {
            if ($sec['id'] === $id) {
                if (isset($attributes['title'])) {
                    $sec['title'] = trim((string)$attributes['title']);
                    if ($id === 'webtrees' && isset($data['plugins']['configs']['webtrees-genealogy'])) {
                        $data['plugins']['configs']['webtrees-genealogy']['section_title'] = $sec['title'];
                    } elseif ($id === 'shop' && isset($data['plugins']['configs']['shop'])) {
                        $data['plugins']['configs']['shop']['section_title'] = $sec['title'];
                    }
                }
                if (isset($attributes['nav_label'])) {
                    $sec['nav_label'] = trim((string)$attributes['nav_label']);
                }
                if (isset($attributes['in_nav'])) {
                    $sec['in_nav'] = !empty($attributes['in_nav']);
                }
                if (isset($attributes['placement'])) {
                    $p = trim((string)$attributes['placement']);
                    if (in_array($p, [self::PLACEMENT_BOTH, self::PLACEMENT_HOME, self::PLACEMENT_PAGE], true)) {
                        $sec['placement'] = $p;
                    }
                }
                if (isset($attributes['icon'])) {
                    $sec['icon'] = trim((string)$attributes['icon']);
                }
                if (isset($attributes['translations']) && is_array($attributes['translations'])) {
                    $sec['translations'] = $attributes['translations'];
                }
                return true;
            }
        }
        return false;
    }

    /**
     * Ändert die Reihenfolge der Sektionen anhand eines ID-Arrays.
     * @param array $data
     * @param array $orderedIds
     * @return bool
     */
    public static function reorderSections(array &$data, array $orderedIds): bool {
        self::ensureSections($data);
        $indexed = [];
        foreach ($data['sections'] as $sec) {
            $indexed[$sec['id']] = $sec;
        }

        $newSections = [];
        foreach ($orderedIds as $id) {
            if (isset($indexed[$id])) {
                $newSections[] = $indexed[$id];
                unset($indexed[$id]);
            }
        }
        // Übrige Sektionen anhängen
        foreach ($indexed as $sec) {
            $newSections[] = $sec;
        }

        $data['sections'] = $newSections;
        return true;
    }

    /**
     * Synchronisiert den Sektions-Pool (Aktiv vs. Inaktiv) und die Reihenfolge.
     * @param array $data
     * @param array $activeIds
     * @param array $inactiveIds
     * @return bool
     */
    public static function syncPoolAndOrder(array &$data, array $activeIds, array $inactiveIds = []): bool {
        self::ensureSections($data);
        $indexed = [];
        foreach ($data['sections'] as $sec) {
            $indexed[$sec['id']] = $sec;
        }

        $newSections = [];
        // 1. Zuerst alle aktiven Sektionen in der übergebenen Reihenfolge
        foreach ($activeIds as $id) {
            if (isset($indexed[$id])) {
                $indexed[$id]['visible'] = true;
                if (!empty($indexed[$id]['plugin']) && isset($data['plugins']['configs'][$indexed[$id]['plugin']])) {
                    $data['plugins']['configs'][$indexed[$id]['plugin']]['section_enabled'] = true;
                } elseif ($id === 'webtrees' && isset($data['plugins']['configs']['webtrees-genealogy'])) {
                    $data['plugins']['configs']['webtrees-genealogy']['section_enabled'] = true;
                } elseif ($id === 'shop' && isset($data['plugins']['configs']['shop'])) {
                    $data['plugins']['configs']['shop']['section_enabled'] = true;
                }
                $newSections[] = $indexed[$id];
                unset($indexed[$id]);
            }
        }

        // 2. Dann die inaktiven Sektionen im Pool
        foreach ($inactiveIds as $id) {
            if (isset($indexed[$id])) {
                $indexed[$id]['visible'] = false;
                if (!empty($indexed[$id]['plugin']) && isset($data['plugins']['configs'][$indexed[$id]['plugin']])) {
                    $data['plugins']['configs'][$indexed[$id]['plugin']]['section_enabled'] = false;
                } elseif ($id === 'webtrees' && isset($data['plugins']['configs']['webtrees-genealogy'])) {
                    $data['plugins']['configs']['webtrees-genealogy']['section_enabled'] = false;
                } elseif ($id === 'shop' && isset($data['plugins']['configs']['shop'])) {
                    $data['plugins']['configs']['shop']['section_enabled'] = false;
                }
                $newSections[] = $indexed[$id];
                unset($indexed[$id]);
            }
        }

        // 3. Etwaige übrige Sektionen hinten anfügen
        foreach ($indexed as $sec) {
            $newSections[] = $sec;
        }

        $data['sections'] = $newSections;
        return true;
    }

    /**
     * Liefert eine kurze Beschreibung für eine Sektion bzw. Kategorie im Modul-Pool.
     * @param string $typeOrId
     * @return string
     */
    public static function getSectionTypeDescription(string $typeOrId): string {
        $desc = [
            'hero' => 'Startseiten-Header mit großer Überschrift, Untertitel und Buttons.',
            'gallery' => 'Foto-Galerie & Portfolio mit Kategoriefilter und Lightbox-Zoom.',
            'courses' => 'Events & Termine mit Buchungsanfrage und Veranstaltungsdetails.',
            'past_courses' => 'Foto-Rückblicke & Impressionen vergangener Veranstaltungen.',
            'blog' => 'Aktuelles & Blog mit Artikeln, Suchfunktion und Kategorien.',
            'pricing' => 'Leistungen, Paketpreise und übersichtliche Tarif-Karten.',
            'faq' => 'Häufig gestellte Fragen in interaktiven Akkordeon-Boxen.',
            'team' => 'Vorstellung von Team-Mitgliedern mit Fotos und Kontaktdaten.',
            'downloads' => 'Dokumente, Broschüren und PDF-Downloads mit Dateigröße.',
            'about' => 'Über-mich-Bereich mit Atelier-Vorstellung und Biografie.',
            'custom_text' => 'Freier Textabschnitt mit formatiertem Markdown-Inhalt.',
            'webtrees' => 'Genealogie & Ahnenforschung (Webtrees Stammbaum-Integration).',
            'shop' => 'Produktkatalog und Bestellsystem für Handwerk & Waren.'
        ];
        return $desc[$typeOrId] ?? 'Modulares Inhalts-Element für deine Website.';
    }

    /**
     * Liefert die ID des zuständigen Admin-Tabs für Inhalte dieser Sektion.
     * @param string $typeOrId
     * @return string|null
     */
    public static function getTargetTab(string $typeOrId): ?string {
        $map = [
            'hero' => 'tab-texts',
            'about' => 'tab-texts',
            'gallery' => 'tab-gallery',
            'courses' => 'tab-courses',
            'past_courses' => 'tab-past',
            'blog' => 'tab-blog',
            'pricing' => 'tab-pricing',
            'faq' => 'tab-faqs',
            'team' => 'tab-team',
            'downloads' => 'tab-downloads'
        ];
        return $map[$typeOrId] ?? null;
    }

    /**
     * Toggelt die Sichtbarkeit einer Sektion.
     * @param array $data
     * @param string $id
     * @param bool|null $visible (wenn null, wird umgeschaltet)
     * @return bool
     */
    public static function setVisibility(array &$data, string $id, ?bool $visible = null): bool {
        self::ensureSections($data);
        foreach ($data['sections'] as &$sec) {
            if ($sec['id'] === $id) {
                $newVis = ($visible !== null) ? $visible : empty($sec['visible']);
                $sec['visible'] = $newVis;

                // Plugin-Konfiguration synchron halten
                if (!empty($sec['plugin']) && isset($data['plugins']['configs'][$sec['plugin']])) {
                    $data['plugins']['configs'][$sec['plugin']]['section_enabled'] = $newVis;
                } elseif ($id === 'webtrees' && isset($data['plugins']['configs']['webtrees-genealogy'])) {
                    $data['plugins']['configs']['webtrees-genealogy']['section_enabled'] = $newVis;
                } elseif ($id === 'shop' && isset($data['plugins']['configs']['shop'])) {
                    $data['plugins']['configs']['shop']['section_enabled'] = $newVis;
                }

                return true;
            }
        }
        return false;
    }

    /**
     * Verschiebt eine Sektion um eine Position nach oben oder unten.
     * @param array $data
     * @param string $id
     * @param string $direction 'up' | 'down'
     * @return bool
     */
    public static function moveSection(array &$data, string $id, string $direction): bool {
        self::ensureSections($data);
        $sections = $data['sections'];
        $count = count($sections);
        $foundIdx = -1;

        for ($i = 0; $i < $count; $i++) {
            if ($sections[$i]['id'] === $id) {
                $foundIdx = $i;
                break;
            }
        }

        if ($foundIdx === -1) {
            return false;
        }

        $targetIdx = ($direction === 'up') ? $foundIdx - 1 : $foundIdx + 1;
        if ($targetIdx < 0 || $targetIdx >= $count) {
            return false; // Bereits am Anfang oder Ende
        }

        // Vertauschen
        $temp = $sections[$foundIdx];
        $sections[$foundIdx] = $sections[$targetIdx];
        $sections[$targetIdx] = $temp;

        $data['sections'] = $sections;
        return true;
    }
}
