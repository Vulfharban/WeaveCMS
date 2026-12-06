<?php
/**
 * ============================================================================
 * WeaveCMS – Cookie-Hinweis & Einwilligungs-Manager (TTDSG § 25 / DSGVO)
 * ============================================================================
 * Erkennt automatisch anhand der aktiven Plugins, ob nur technisch notwendige
 * Cookies/Storage-Einträge verwendet werden (kompakter Hinweis) oder ob
 * optionale/externe Dienste aktiv sind (vollständiges Opt-In-Banner).
 * Im Backend (tab_impressum.php) jederzeit konfigurier- und übersteuerbar.
 *
 * @package WeaveCMS
 */

class CookieConsentManager {

    public const VALID_MODES = ['auto', 'opt_in', 'notice', 'disabled'];

    /**
     * Ermittelt das aktuelle Cookie- & Einwilligungs-Profil anhand der aktiven
     * Plugins sowie der Backend-Einstellung `settings.cookie_banner_mode`.
     *
     * @param array $data
     * @return array{
     *   configured_mode: string,
     *   effective_mode: string,
     *   should_render: bool,
     *   requires_opt_in: bool,
     *   active_plugins: string[],
     *   external_plugins: string[],
     *   essential_reasons: string[],
     *   banner_text: string
     * }
     */
    public static function getDetectedProfile(array $data): array {
        $settings = $data['settings'] ?? [];
        $configuredMode = (string)($settings['cookie_banner_mode'] ?? 'auto');
        if (!in_array($configuredMode, self::VALID_MODES, true)) {
            $configuredMode = 'auto';
        }

        $activeSlugs = [];
        if (isset($data['plugins']['active']) && is_array($data['plugins']['active'])) {
            $activeSlugs = array_values(array_unique(array_map('strval', $data['plugins']['active'])));
        }
        if (class_exists('PluginManager') && method_exists('PluginManager', 'getLoadedPlugins')) {
            $loaded = PluginManager::getLoadedPlugins();
            if (is_array($loaded)) {
                $activeSlugs = array_values(array_unique(array_merge($activeSlugs, array_map('strval', $loaded))));
            }
        }

        $essentialReasons = ['Session & CSRF-Schutz', 'Sprach- & Barrierefreiheits-Einstellung'];
        $externalPlugins = [];

        $essentialPluginLabels = [
            'weave-shop'          => 'Shop & Warenkorb (Session)',
            'weave-forum'         => 'Forum (Session)',
            'weave-forum-users'   => 'Mitglieder-Login (Session)',
            'weave-helpdesk'      => 'Helpdesk / Tickets (Session)',
            'weave-calendar'      => 'Kalender',
            'weave-fleamarket'    => 'Flohmarkt',
            'weave-polls'         => 'Umfragen (Abstimmungs-Schutz)',
            'weave-workshops'     => 'Workshops',
            'weave-downloads'     => 'Downloads',
            'weave-games'         => 'Spiele (Lokal-Speicher)',
            'weave-inventory'     => 'Inventar',
            'webtrees-genealogy'  => 'Genealogie (Session)',
            'interactive-sandbox' => 'Sandbox-Modus',
        ];

        $pluginsDir = class_exists('PluginManager') && method_exists('PluginManager', 'getPluginsDir')
            ? PluginManager::getPluginsDir()
            : dirname(__DIR__, 2) . '/plugins';

        foreach ($activeSlugs as $slug) {
            if (isset($essentialPluginLabels[$slug])) {
                $essentialReasons[] = $essentialPluginLabels[$slug];
            }

            $requiresConsent = ($slug === 'universal-integrations');
            $manifestPath = $pluginsDir . '/' . $slug . '/plugin.json';
            if (is_file($manifestPath)) {
                $manifest = json_decode((string)@file_get_contents($manifestPath), true);
                if (is_array($manifest) && !empty($manifest['cookies']['requires_consent'])) {
                    $requiresConsent = true;
                }
            }

            if ($requiresConsent) {
                $externalPlugins[] = $slug;
            }
        }

        $requiresOptIn = !empty($externalPlugins);
        $effectiveMode = match ($configuredMode) {
            'disabled' => 'disabled',
            'opt_in'   => 'opt_in',
            'notice'   => 'notice',
            default    => $requiresOptIn ? 'opt_in' : 'notice',
        };

        $customText = trim((string)($settings['cookie_banner_text'] ?? ''));
        if ($customText !== '') {
            $bannerText = $customText;
        } elseif ($effectiveMode === 'opt_in') {
            $bannerText = 'Wir verwenden technisch notwendige Cookies/Speicherungen für Grundfunktionen (z. B. Session, Login, Warenkorb) sowie – nur mit deiner Einwilligung – externe Inhalte über aktive Integrationen.';
        } else {
            $bannerText = 'Diese Website verwendet ausschließlich technisch notwendige Cookies bzw. lokale Speicherungen (z. B. Session-Sicherheit, Barrierefreiheit und aktive Modul-Funktionen). Es findet kein Tracking statt.';
        }

        return [
            'configured_mode'   => $configuredMode,
            'effective_mode'    => $effectiveMode,
            'should_render'     => $effectiveMode !== 'disabled',
            'requires_opt_in'   => $requiresOptIn,
            'active_plugins'    => $activeSlugs,
            'external_plugins'  => $externalPlugins,
            'essential_reasons' => array_values(array_unique($essentialReasons)),
            'banner_text'       => $bannerText,
        ];
    }
}
