<?php
/**
 * ============================================================================
 * WeaveCMS Shop & E-Commerce – Plugin Einstiegspunkt
 * ============================================================================
 * Beinhaltet Hooks, Shortcodes, Admin-Aktionen und Frontend-Sektionen.
 * ============================================================================
 */

if (!defined('WEAVE_VERSION') && !defined('DEFAULT_ADMIN_PASSWORD') && !class_exists('PluginManager')) {
    exit;
}

require_once __DIR__ . '/ShopManager.php';
require_once __DIR__ . '/InvoiceXmlBuilder.php';
require_once __DIR__ . '/InvoicePdfBuilder.php';
require_once __DIR__ . '/InvoiceManager.php';

// -----------------------------------------------------------------------------
// 1. Admin Aktionen für Produkte, Bestellungen, Rechnungen, Im-/Export & REST-API
// -----------------------------------------------------------------------------
if (!empty($_SESSION['admin_logged_in'])) {

    // Rechnungs-Downloads & Archiv-Exporte (CSRF-geschützt)
    if (isset($_GET['action']) && in_array($_GET['action'], ['shop_download_invoice_pdf', 'shop_download_invoice_xml', 'shop_export_accounting_csv', 'shop_export_archive_zip'], true)) {
        $csrf = (string)($_GET['csrf_token'] ?? '');
        if (!empty($csrf) && hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
            $act = (string)$_GET['action'];
            if ($act === 'shop_download_invoice_pdf' || $act === 'shop_download_invoice_xml') {
                $inv = InvoiceManager::getInvoice(trim((string)($_GET['invoice_id'] ?? '')));
                if ($inv) {
                    $rel = $act === 'shop_download_invoice_pdf' ? ($inv['pdf_rel_path'] ?? '') : ($inv['xml_rel_path'] ?? '');
                    $abs = $rel !== '' ? InvoiceManager::getArchiveFilePath($rel) : '';
                    if ($abs !== '' && file_exists($abs)) {
                        header('Content-Type: ' . ($act === 'shop_download_invoice_pdf' ? 'application/pdf' : 'application/xml; charset=utf-8'));
                        header('Content-Disposition: attachment; filename="' . basename($abs) . '"');
                        readfile($abs);
                        exit;
                    }
                }
            } elseif ($act === 'shop_export_accounting_csv') {
                $year = trim((string)($_GET['year'] ?? ''));
                $month = trim((string)($_GET['month'] ?? ''));
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename="buchungsjournal_' . ($year ?: 'alle') . '.csv"');
                echo "\xEF\xBB\xBF" . InvoiceManager::exportAccountingCsv($year ?: null, $month ?: null);
                exit;
            } elseif ($act === 'shop_export_archive_zip' && !(class_exists('SandboxManager') && SandboxManager::isDemoActive())) {
                $year = trim((string)($_GET['year'] ?? ''));
                $month = trim((string)($_GET['month'] ?? ''));
                $z = InvoiceManager::createArchiveZip($year ?: null, $month ?: null);
                if (!empty($z['success']) && file_exists($z['zip_path'])) {
                    header('Content-Type: application/zip');
                    header('Content-Disposition: attachment; filename="rechnungsarchiv_' . ($year ?: 'alle') . '.zip"');
                    readfile($z['zip_path']);
                    @unlink($z['zip_path']);
                    exit;
                }
            }
        }
    }

    // JSON-Exporte für Produkte und Bestellungen
    if (isset($_GET['action']) && $_GET['action'] === 'shop_export_products_json') {
        $json = ShopManager::exportProductsJson();
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="weavecms_shop_produkte_' . date('Y-m-d') . '.json"');
        header('Pragma: no-cache');
        header('Expires: 0');
        echo $json;
        exit;
    }

    if (isset($_GET['action']) && $_GET['action'] === 'shop_export_orders_json') {
        $json = ShopManager::exportOrdersJson();
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="weavecms_shop_bestellungen_' . date('Y-m-d') . '.json"');
        header('Pragma: no-cache');
        header('Expires: 0');
        echo $json;
        exit;
    }

    if (isset($_GET['action']) && $_GET['action'] === 'shop_export_sales_csv') {
        $csv = ShopManager::exportSalesLogCsv((string)($_GET['sales_q'] ?? ''), (string)($_GET['sales_status'] ?? ''));
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="weavecms_verkaufsprotokoll_' . date('Y-m-d') . '.csv"');
        echo "\xEF\xBB\xBF" . $csv;
        exit;
    }

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !(class_exists('SandboxManager') && SandboxManager::isDemoActive())) {
        $action = $_POST['action'] ?? '';

        // JSON-Import für Produkte
        if ($action === 'shop_import_products_json') {
            if (!empty($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
                $rawJson = '';
                if (!empty($_FILES['import_file']['tmp_name']) && is_uploaded_file($_FILES['import_file']['tmp_name'])) {
                    $rawJson = (string)@file_get_contents($_FILES['import_file']['tmp_name']);
                } elseif (!empty($_POST['json_text'])) {
                    $rawJson = trim($_POST['json_text']);
                }
                $mode = ($_POST['import_mode'] ?? 'merge') === 'replace' ? 'replace' : 'merge';
                $res = ShopManager::importProductsJson($rawJson, $mode);
                $msg = $res['success'] ? 'products_imported' : 'import_error';
                header("Location: ?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=interfaces&msg={$msg}&imported=" . (int)$res['imported'] . "&updated=" . (int)$res['updated'] . "#tab-plugins");
                exit;
            }
        }

        // API-Key neu generieren
        if ($action === 'shop_generate_api_key') {
            if (!empty($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
                $dataFile = dirname(__DIR__, 2) . '/data.json';
                $d = load_data($dataFile);
                $c = PluginManager::getPluginConfig('weave-shop', $d) ?: PluginManager::getPluginConfig('shop', $d);
                $c['api_key'] = ShopManager::generateApiKey();
                $c['api_enabled'] = true;
                PluginManager::savePluginConfig('weave-shop', $c, $d);
                save_data($dataFile, $d);
                header('Location: ?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=interfaces&msg=api_key_generated#tab-plugins');
                exit;
            }
        }

        // Neues Produkt hinzufügen
        if ($action === 'shop_add_product') {
            if (!empty($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
                ShopManager::addProduct($_POST);
                header('Location: ?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=products&msg=product_added#tab-plugins');
                exit;
            }
        }

    // Produkt bearbeiten
    if ($action === 'shop_edit_product') {
        if (!empty($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            $id = trim($_POST['product_id'] ?? '');
            if (!empty($id)) {
                ShopManager::updateProduct($id, $_POST);
            }
            header('Location: ?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=products&msg=product_updated#tab-plugins');
            exit;
        }
    }

    // Produkt löschen
    if ($action === 'shop_delete_product') {
        if (!empty($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            $id = trim($_POST['product_id'] ?? '');
            if (!empty($id)) {
                ShopManager::deleteProduct($id);
            }
            header('Location: ?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=products&msg=product_deleted#tab-plugins');
            exit;
        }
    }

    // Bestellstatus aktualisieren
    if ($action === 'shop_update_order_status') {
        if (!empty($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            $orderId = trim($_POST['order_id'] ?? '');
            $newStatus = trim($_POST['status'] ?? '');
            if (!empty($orderId) && !empty($newStatus)) {
                ShopManager::updateOrderStatus($orderId, $newStatus);
            }
            header('Location: ?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=orders&msg=status_updated#tab-plugins');
            exit;
        }
    }

    // Sendungsverfolgung (Tracking) aktualisieren
    if ($action === 'shop_update_order_tracking') {
        if (!empty($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            $orderId = trim($_POST['order_id'] ?? '');
            $carrier = trim($_POST['tracking_carrier'] ?? '');
            $trackingNo = trim($_POST['tracking_number'] ?? '');
            if ($orderId !== '') {
                ShopManager::updateOrderTracking($orderId, $carrier, $trackingNo);
            }
            header('Location: ?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=orders&msg=tracking_updated#tab-plugins');
            exit;
        }
    }

    // Eigene Bezahlfunktion speichern / bearbeiten
    if ($action === 'shop_save_custom_payment') {
        if (!empty($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            $dataFile = dirname(__DIR__, 2) . '/data.json';
            $d = load_data($dataFile);
            $c = PluginManager::getPluginConfig('weave-shop', $d) ?: PluginManager::getPluginConfig('shop', $d);
            $list = is_array($c['custom_payment_methods'] ?? null) ? $c['custom_payment_methods'] : [];

            $rawId = trim((string)($_POST['custom_pay_id'] ?? ''));
            $title = trim((string)($_POST['custom_pay_title'] ?? ''));
            if ($title !== '') {
                if ($rawId === '') {
                    $slug = preg_replace('/[^a-z0-9_]+/', '_', strtolower($title));
                    $slug = trim((string)$slug, '_') ?: 'method';
                    $rawId = 'custom_' . $slug . '_' . substr(bin2hex(random_bytes(3)), 0, 4);
                }
                $entry = [
                    'id'             => $rawId,
                    'enabled'        => !empty($_POST['custom_pay_enabled']),
                    'title'          => $title,
                    'subtitle'       => trim((string)($_POST['custom_pay_subtitle'] ?? '')),
                    'icon'           => trim((string)($_POST['custom_pay_icon'] ?? '💠')) ?: '💠',
                    'mode'           => in_array($_POST['custom_pay_mode'] ?? 'manual', ['manual', 'external_redirect', 'webhook'], true) ? (string)$_POST['custom_pay_mode'] : 'manual',
                    'initial_status' => in_array($_POST['custom_pay_initial_status'] ?? 'pending', ['pending', 'paid'], true) ? (string)$_POST['custom_pay_initial_status'] : 'pending',
                    'instruction'    => trim((string)($_POST['custom_pay_instruction'] ?? '')),
                    'redirect_url'   => trim((string)($_POST['custom_pay_redirect_url'] ?? '')),
                    'webhook_url'    => trim((string)($_POST['custom_pay_webhook_url'] ?? '')),
                    'webhook_secret' => trim((string)($_POST['custom_pay_webhook_secret'] ?? '')),
                ];
                $replaced = false;
                foreach ($list as &$existing) {
                    if (($existing['id'] ?? '') === $rawId) {
                        $existing = $entry;
                        $replaced = true;
                        break;
                    }
                }
                unset($existing);
                if (!$replaced) {
                    $list[] = $entry;
                }
                $c['custom_payment_methods'] = array_values($list);
                PluginManager::savePluginConfig('weave-shop', $c, $d);
                save_data($dataFile, $d);
            }
            header('Location: ?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=payments&msg=custom_pay_saved#tab-plugins');
            exit;
        }
    }

    // Eigene Bezahlfunktion löschen
    if ($action === 'shop_delete_custom_payment') {
        if (!empty($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            $delId = trim((string)($_POST['custom_pay_id'] ?? ''));
            if ($delId !== '') {
                $dataFile = dirname(__DIR__, 2) . '/data.json';
                $d = load_data($dataFile);
                $c = PluginManager::getPluginConfig('weave-shop', $d) ?: PluginManager::getPluginConfig('shop', $d);
                $list = is_array($c['custom_payment_methods'] ?? null) ? $c['custom_payment_methods'] : [];
                $c['custom_payment_methods'] = array_values(array_filter($list, fn($m) => ($m['id'] ?? '') !== $delId));
                PluginManager::savePluginConfig('weave-shop', $c, $d);
                save_data($dataFile, $d);
            }
            header('Location: ?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=payments&msg=custom_pay_deleted#tab-plugins');
            exit;
        }
    }

    // Rechnungs-Aktionen (Phase 37)
    if (in_array($action, ['shop_save_invoice_config', 'shop_create_invoice', 'shop_create_credit_note', 'shop_send_invoice_email', 'shop_sync_invoice_webdav'], true)) {
        if (!empty($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            global $data;
            $shopCfg = PluginManager::getPluginConfig('weave-shop', $data ?? []) ?: [];
            if ($action === 'shop_save_invoice_config') {
                InvoiceManager::saveConfig($_POST);
                $_SESSION['weave_shop_inv_msg'] = ['ok' => true, 'text' => 'Rechnungs- & Archivierungs-Einstellungen gespeichert.'];
            } elseif ($action === 'shop_create_invoice') {
                $ord = ShopManager::getOrder(trim((string)($_POST['order_id'] ?? '')));
                $fmt = trim((string)($_POST['format'] ?? ''));
                $res = $ord ? InvoiceManager::createInvoiceForOrder($ord, $shopCfg, $fmt !== '' ? $fmt : null) : ['success' => false, 'message' => 'Bestellung nicht gefunden.'];
                $_SESSION['weave_shop_inv_msg'] = ['ok' => $res['success'], 'text' => $res['message']];
            } elseif ($action === 'shop_create_credit_note') {
                $res = InvoiceManager::createCreditNote(trim((string)($_POST['invoice_id'] ?? '')));
                $_SESSION['weave_shop_inv_msg'] = ['ok' => $res['success'], 'text' => $res['message']];
            } elseif ($action === 'shop_send_invoice_email') {
                $smtpCfg = $data['settings']['smtp'] ?? null;
                $res = InvoiceManager::sendInvoiceEmail(trim((string)($_POST['invoice_id'] ?? '')), is_array($smtpCfg) ? $smtpCfg : null);
                $_SESSION['weave_shop_inv_msg'] = ['ok' => $res['success'], 'text' => $res['message']];
            } elseif ($action === 'shop_sync_invoice_webdav') {
                $res = InvoiceManager::syncInvoiceToWebDav(trim((string)($_POST['invoice_id'] ?? '')));
                $_SESSION['weave_shop_inv_msg'] = ['ok' => $res['success'], 'text' => $res['message']];
            }
            header('Location: ?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=invoices#tab-plugins');
            exit;
        }
    }
}
}

// -----------------------------------------------------------------------------
// 2. Einstellungsansicht für den Adminbereich registrieren
// -----------------------------------------------------------------------------
$renderShopSettings = function($data, $csrf_token) {
    $config = PluginManager::getPluginConfig('weave-shop', $data) ?: PluginManager::getPluginConfig('shop', $data);
    require __DIR__ . '/admin/settings.php';
};
PluginManager::addAction('admin_render_plugin_settings_weave-shop', $renderShopSettings);
PluginManager::addAction('admin_render_plugin_settings_shop', $renderShopSettings);

// -----------------------------------------------------------------------------
// 3. Shortcode-Filter für Content: [shop] oder [shop category="..."]
// -----------------------------------------------------------------------------
PluginManager::addFilter('content_shortcodes', function($content, $data) {
    if (empty($content) || !is_string($content)) {
        return $content;
    }

    if (strpos($content, '[shop') === false && strpos($content, '[weave_shop') === false && strpos($content, '[weave-shop') === false) {
        return $content;
    }

    $config = PluginManager::getPluginConfig('weave-shop', $data) ?: PluginManager::getPluginConfig('shop', $data);

    return preg_replace_callback('/\[(?:shop|weave_shop|weave-shop)(?:\s+([^\]]+))?\]/i', function($matches) use ($config) {
        $rawAttrs = $matches[1] ?? '';
        $params = [];
        if (!empty($rawAttrs)) {
            preg_match_all('/([a-zA-Z0-9_-]+)="([^"]*)"/', $rawAttrs, $attrMatches, PREG_SET_ORDER);
            foreach ($attrMatches as $am) {
                $params[$am[1]] = $am[2];
            }
        }

        ob_start();
        require __DIR__ . '/views/shop_section.php';
        return ob_get_clean();
    }, $content);
});

// -----------------------------------------------------------------------------
// 4. Eigene Sektion für den Sektionen-Manager & das Frontend registrieren
// -----------------------------------------------------------------------------
PluginManager::addFilter('registered_sections', function($sections, $data) {
    if (!PluginManager::isPluginActive('weave-shop', $data) && !PluginManager::isPluginActive('shop', $data)) {
        return $sections;
    }
    $config = PluginManager::getPluginConfig('weave-shop', $data) ?: PluginManager::getPluginConfig('shop', $data);
    $isEnabled = !empty($config['section_enabled']);
    $sections[] = [
        'id'        => 'shop',
        'type'      => 'shop',
        'title'     => !empty($config['section_title']) ? $config['section_title'] : 'Unser Webshop & Produkte',
        'nav_label' => 'Shop',
        'visible'   => $isEnabled,
        'in_nav'    => true,
        'plugin'    => 'weave-shop',
        'can_delete'=> false
    ];
    return $sections;
});

PluginManager::addFilter('visible_sections', function($sections, $data) {
    if (!PluginManager::isPluginActive('weave-shop', $data) && !PluginManager::isPluginActive('shop', $data)) {
        return $sections;
    }
    $config = PluginManager::getPluginConfig('weave-shop', $data) ?: PluginManager::getPluginConfig('shop', $data);
    if (!empty($config['section_enabled'])) {
        $hasShop = false;
        foreach ($sections as $s) {
            if (($s['id'] ?? '') === 'shop') {
                $hasShop = true;
                break;
            }
        }
        if (!$hasShop) {
            $sections[] = [
                'id'        => 'shop',
                'type'      => 'shop',
                'title'     => $config['section_title'] ?? 'Unser Webshop & Produkte',
                'nav_label' => 'Shop',
                'visible'   => true,
                'in_nav'    => true,
                'plugin'    => 'weave-shop'
            ];
        }
    }
    return $sections;
});

$onShopConfigSaved = function($config, $data) {
    if (class_exists('SectionManager')) {
        SectionManager::ensureSections($data);
        $sectionEnabled = !empty($config['section_enabled']);
        $found = false;
        foreach ($data['sections'] as &$sec) {
            if (($sec['id'] ?? '') === 'shop') {
                $sec['visible'] = $sectionEnabled;
                $sec['plugin'] = 'weave-shop';
                if (!empty($config['section_title'])) {
                    $sec['title'] = $config['section_title'];
                }
                $found = true;
                break;
            }
        }
        if (!$found && $sectionEnabled) {
            $data['sections'][] = [
                'id'        => 'shop',
                'type'      => 'shop',
                'title'     => !empty($config['section_title']) ? $config['section_title'] : 'Unser Webshop & Produkte',
                'nav_label' => 'Shop',
                'visible'   => true,
                'in_nav'    => true,
                'plugin'    => 'weave-shop',
                'can_delete'=> false
            ];
        }
    }
};
PluginManager::addAction('plugin_config_saved_weave-shop', $onShopConfigSaved);
PluginManager::addAction('plugin_config_saved_shop', $onShopConfigSaved);

PluginManager::addAction('frontend_render_custom_section', function($sectionKey, $data) {
    if ($sectionKey !== 'shop') {
        return;
    }

    $config = PluginManager::getPluginConfig('weave-shop', $data) ?: PluginManager::getPluginConfig('shop', $data);
    if (empty($config['section_enabled']) && empty($config['standalone_mode'])) {
        return;
    }

    $params = [
        'title'    => $config['section_title'] ?? 'Unser Webshop & Produkte',
        'subtitle' => $config['section_subtitle'] ?? 'Handgefertigte Unikate, kreative DIY-Sets und Zubehör direkt online bestellen.'
    ];

    require __DIR__ . '/views/shop_section.php';
});

// -----------------------------------------------------------------------------
// 5. Validierung der Konfigurationsdaten vor dem Speichern
// -----------------------------------------------------------------------------
$validateShopConfig = function($submitted, $data) {
    $existing = PluginManager::getPluginConfig('weave-shop', $data) ?: PluginManager::getPluginConfig('shop', $data);
    $cleaned = $existing;
    $subtab = $submitted['active_subtab'] ?? '';

    // Zahlungsarten (Subtab: payments)
    if ($subtab === 'payments' || isset($submitted['payment_credit_card']) || isset($submitted['payment_paypal']) || isset($submitted['payment_wero']) || isset($submitted['payment_bank_transfer'])) {
        $cleaned['payment_credit_card'] = [
            'enabled' => !empty($submitted['payment_credit_card']['enabled']),
            'sandbox' => !empty($submitted['payment_credit_card']['sandbox'])
        ];
        $cleaned['payment_paypal'] = [
            'enabled'   => !empty($submitted['payment_paypal']['enabled']),
            'sandbox'   => !empty($submitted['payment_paypal']['sandbox']),
            'client_id' => trim($submitted['payment_paypal']['client_id'] ?? '')
        ];
        $cleaned['payment_wero'] = [
            'enabled'       => !empty($submitted['payment_wero']['enabled']),
            'sandbox'       => !empty($submitted['payment_wero']['sandbox']),
            'merchant_name' => trim($submitted['payment_wero']['merchant_name'] ?? 'WeaveCMS Shop'),
            'iban'          => preg_replace('/\s+/', '', strtoupper($submitted['payment_wero']['iban'] ?? '')),
            'bic'           => preg_replace('/\s+/', '', strtoupper($submitted['payment_wero']['bic'] ?? ''))
        ];
        $cleaned['payment_bank_transfer'] = [
            'enabled'        => !empty($submitted['payment_bank_transfer']['enabled']),
            'bank_name'      => trim($submitted['payment_bank_transfer']['bank_name'] ?? ''),
            'account_holder' => trim($submitted['payment_bank_transfer']['account_holder'] ?? ''),
            'iban'           => preg_replace('/\s+/', '', strtoupper($submitted['payment_bank_transfer']['iban'] ?? '')),
            'bic'            => preg_replace('/\s+/', '', strtoupper($submitted['payment_bank_transfer']['bic'] ?? '')),
            'instruction'    => trim($submitted['payment_bank_transfer']['instruction'] ?? 'Bitte überweise den Gesamtbetrag unter Angabe deiner Bestellnummer als Verwendungszweck.')
        ];
    }

    // Allgemeine Shop-Einstellungen & Startseiten-Integration (Subtab: settings)
    if ($subtab === 'settings' || isset($submitted['currency']) || isset($submitted['section_title']) || isset($submitted['section_enabled'])) {
        if (isset($submitted['currency'])) {
            $cleaned['currency'] = in_array($submitted['currency'], ['EUR', 'CHF', 'USD'], true) ? $submitted['currency'] : 'EUR';
        }
        if (isset($submitted['shipping_cost'])) {
            $cleaned['shipping_cost'] = max(0.0, round((float)str_replace(',', '.', (string)$submitted['shipping_cost']), 2));
        }
        if (isset($submitted['free_shipping_min'])) {
            $cleaned['free_shipping_min'] = max(0.0, round((float)str_replace(',', '.', (string)$submitted['free_shipping_min']), 2));
        }
        // Checkboxen zuverlässig speichern (auch wenn unchecked)
        $cleaned['small_business'] = !empty($submitted['small_business']);
        $cleaned['section_enabled'] = !empty($submitted['section_enabled']);
        $cleaned['standalone_mode'] = !empty($submitted['standalone_mode']);
        $cleaned['show_payment_badges'] = !empty($submitted['show_payment_badges']);
        $cleaned['show_category_filter'] = !empty($submitted['show_category_filter']);

        $shopTheme = trim((string)($submitted['theme_preset'] ?? 'cms'));
        $cleaned['theme_preset'] = in_array($shopTheme, ['cms', 'forest', 'ocean', 'amber', 'midnight'], true) ? $shopTheme : 'cms';
        $shopLayout = trim((string)($submitted['layout_style'] ?? 'classic'));
        $cleaned['layout_style'] = in_array($shopLayout, ['classic', 'compact', 'cards'], true) ? $shopLayout : 'classic';

        if (isset($submitted['section_title'])) {
            $cleaned['section_title'] = trim($submitted['section_title']);
        }
        if (isset($submitted['section_subtitle'])) {
            $cleaned['section_subtitle'] = trim($submitted['section_subtitle']);
        }
    }

    // Schnittstellen & REST-API (Subtab: interfaces)
    if ($subtab === 'interfaces' || isset($submitted['api_enabled'])) {
        $cleaned['api_enabled'] = !empty($submitted['api_enabled']);
        if (!empty($submitted['api_key']) && !str_starts_with(trim($submitted['api_key']), 'Noch kein')) {
            $cleaned['api_key'] = trim($submitted['api_key']);
        } elseif (!empty($existing['api_key']) && !str_starts_with(trim($existing['api_key']), 'Noch kein')) {
            $cleaned['api_key'] = $existing['api_key'];
        } elseif ($cleaned['api_enabled']) {
            $cleaned['api_key'] = ShopManager::generateApiKey();
        }
    }

    return $cleaned;
};

PluginManager::addFilter('plugin_validate_config_weave-shop', $validateShopConfig);
PluginManager::addFilter('plugin_validate_config_shop', $validateShopConfig);

