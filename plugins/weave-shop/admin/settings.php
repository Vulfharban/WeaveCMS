<?php
/**
 * ============================================================================
 * WeaveCMS Shop & E-Commerce Plugin – Admin Einstellungs- & Verwaltungsbereich
 * ============================================================================
 * @var array $config Aktuelle Plugin-Konfiguration
 * @var string $csrf_token CSRF-Token
 */
require_once dirname(__DIR__) . '/ShopManager.php';
require_once dirname(__DIR__) . '/InvoiceXmlBuilder.php';
require_once dirname(__DIR__) . '/InvoicePdfBuilder.php';
require_once dirname(__DIR__) . '/InvoiceManager.php';

$config = $config ?? [];
$activeSubTab = $_GET['shop_subtab'] ?? $_POST['active_subtab'] ?? $_POST['shop_subtab'] ?? 'products';

// Produkte & Bestellungen laden
$products = ShopManager::getProducts();
$orders = ShopManager::getOrders();

// KPI-Berechnungen
$totalSales = array_sum(array_column($orders, 'total'));
$paidOrdersCount = count(array_filter($orders, fn($o) => ($o['status'] ?? '') === 'paid' || ($o['status'] ?? '') === 'completed'));
$outOfStockCount = count(array_filter($products, fn($p) => empty($p['unlimited']) && ($p['stock'] ?? 0) <= 0));

$currency = $config['currency'] ?? 'EUR';
$shipping_cost = $config['shipping_cost'] ?? 4.90;
$free_shipping_min = $config['free_shipping_min'] ?? 50.0;
$small_business = !empty($config['small_business']);

$cc_enabled = !empty($config['payment_credit_card']['enabled']);
$cc_sandbox = !empty($config['payment_credit_card']['sandbox']);

$pp_enabled = !empty($config['payment_paypal']['enabled']);
$pp_sandbox = !empty($config['payment_paypal']['sandbox']);
$pp_client_id = $config['payment_paypal']['client_id'] ?? '';

$wero_enabled = !empty($config['payment_wero']['enabled']);
$wero_sandbox = !empty($config['payment_wero']['sandbox']);
$wero_name = $config['payment_wero']['merchant_name'] ?? 'WeaveCMS Shop';
$wero_iban = $config['payment_wero']['iban'] ?? 'DE89370400440532013000';
$wero_bic  = $config['payment_wero']['bic'] ?? 'BYLADEM1001';

$bt_enabled = !empty($config['payment_bank_transfer']['enabled']);
$bt_bank = $config['payment_bank_transfer']['bank_name'] ?? '';
$bt_holder = $config['payment_bank_transfer']['account_holder'] ?? '';
$bt_iban = $config['payment_bank_transfer']['iban'] ?? '';
$bt_bic = $config['payment_bank_transfer']['bic'] ?? '';
$bt_instruction = $config['payment_bank_transfer']['instruction'] ?? 'Bitte überweise den Gesamtbetrag unter Angabe deiner Bestellnummer als Verwendungszweck.';

$section_enabled = !empty($config['section_enabled']);
$section_title = $config['section_title'] ?? 'Unser Webshop & Produkte';
$section_subtitle = $config['section_subtitle'] ?? 'Handgefertigte Unikate, kreative DIY-Sets und Zubehör direkt online bestellen.';
?>

<div class="shop-admin-wrapper" style="margin-top: 1rem;">

    <!-- Header-Banner -->
    <div style="background: linear-gradient(135deg, rgba(46,98,72,0.12), rgba(30,58,138,0.08)); border: 1px solid var(--border-color); border-radius: 16px; padding: 1.5rem 1.75rem; margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
        <div style="display:flex; align-items:center; gap: 14px;">
            <div style="width: 52px; height: 52px; border-radius: 14px; background: var(--primary); color: #fff; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(46,98,72,0.25);">
                <span class="material-icons" style="font-size: 28px;">shopping_bag</span>
            </div>
            <div>
                <h3 style="margin: 0; font-size: 1.35rem; font-weight: 800;">🛒 <?php echo htmlspecialchars(function_exists('__a') ? __a('admin.shop.title', 'Weave Shop & Bestellungen') : 'Weave Shop & Bestellungen'); ?></h3>
                <p style="margin: 2px 0 0 0; color: var(--text-secondary); font-size: 0.9rem;">
                    Integrierte E-Commerce Engine mit Kreditkarte, PayPal und europäischem WERO Instant Payment.
                </p>
            </div>
        </div>

        <!-- Schnell-KPIs -->
        <div style="display: flex; gap: 12px; flex-wrap: wrap;">
            <div style="background: var(--card-bg, #fff); padding: 8px 16px; border-radius: 10px; border: 1px solid var(--border-color); text-align: center;">
                <div style="font-size: 0.72rem; color: var(--text-secondary); text-transform: uppercase; font-weight: 700;">Gesamtumsatz</div>
                <div style="font-size: 1.15rem; font-weight: 800; color: var(--primary);"><?php echo number_format($totalSales, 2, ',', '.'); ?> €</div>
            </div>
            <div style="background: var(--card-bg, #fff); padding: 8px 16px; border-radius: 10px; border: 1px solid var(--border-color); text-align: center;">
                <div style="font-size: 0.72rem; color: var(--text-secondary); text-transform: uppercase; font-weight: 700;">Bestellungen</div>
                <div style="font-size: 1.15rem; font-weight: 800;"><?php echo count($orders); ?></div>
            </div>
            <div style="background: var(--card-bg, #fff); padding: 8px 16px; border-radius: 10px; border: 1px solid var(--border-color); text-align: center;">
                <div style="font-size: 0.72rem; color: var(--text-secondary); text-transform: uppercase; font-weight: 700;">Produkte</div>
                <div style="font-size: 1.15rem; font-weight: 800;"><?php echo count($products); ?></div>
            </div>
        </div>
    </div>

    <!-- Sub-Navigation -->
    <?php
    $shopSubTabs = [
        'products'   => ['title' => 'Produkte (' . count($products) . ')', 'icon' => 'inventory_2'],
        'orders'     => ['title' => 'Bestellungen (' . count($orders) . ')', 'icon' => 'receipt_long'],
        'sales_log'  => ['title' => (function_exists('__a') ? __a('admin.shop.tab_sales_log', 'Verkaufsprotokoll') : 'Verkaufsprotokoll'), 'icon' => 'point_of_sale'],
        'invoices'   => ['title' => 'Rechnungen & Archiv (' . count(InvoiceManager::getInvoices()) . ')', 'icon' => 'description'],
        'payments'   => ['title' => 'Zahlungsarten (Vorkasse, CC, PayPal, WERO)', 'icon' => 'payments'],
        'settings'   => ['title' => 'Shop-Einstellungen', 'icon' => 'tune'],
        'interfaces' => ['title' => 'Schnittstellen & Im/Export', 'icon' => 'sync_alt'],
    ];

    if (class_exists('PluginManager')) {
        $shopSubTabs = PluginManager::applyFilters('shop_admin_subtabs', $shopSubTabs, $config);
    }
    ?>
    <div style="display: flex; gap: 8px; border-bottom: 2px solid var(--border-color); margin-bottom: 1.5rem; flex-wrap: wrap;">
        <?php foreach ($shopSubTabs as $tabKey => $tabInfo): ?>
            <a href="?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=<?php echo urlencode($tabKey); ?>#tab-plugins" 
               style="padding: 10px 18px; text-decoration: none; font-weight: 700; font-size: 0.92rem; border-bottom: 3px solid <?php echo $activeSubTab === $tabKey ? 'var(--primary)' : 'transparent'; ?>; color: <?php echo $activeSubTab === $tabKey ? 'var(--primary)' : 'var(--text-secondary)'; ?>; display: inline-flex; align-items: center; gap: 6px;">
                <?php if (!empty($tabInfo['icon'])): ?>
                    <span class="material-icons" style="font-size: 18px;"><?php echo htmlspecialchars($tabInfo['icon']); ?></span>
                <?php endif; ?>
                <?php echo htmlspecialchars($tabInfo['title']); ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- ===================================================================== -->
    <!-- SUBTAB 1: PRODUKTE VERWALTEN                                          -->
    <!-- ===================================================================== -->
    <?php if ($activeSubTab === 'products'): ?>
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h4 style="margin: 0; font-size: 1.15rem; font-weight: 700;">Katalog & Artikel</h4>
            <button type="button" onclick="openShopProductModal()" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 18px; font-weight: 700;">
                <span class="material-icons" style="font-size: 18px;">add</span> Neues Produkt anlegen
            </button>
        </div>

        <div style="background: var(--card-bg, #fff); border: 1px solid var(--border-color); border-radius: 14px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
            <table class="table" style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem;">
                <thead style="background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color); color: var(--text-secondary);">
                    <tr>
                        <th style="padding: 12px 16px;">Artikel</th>
                        <th style="padding: 12px 16px;">Kategorie</th>
                        <th style="padding: 12px 16px;">Preis</th>
                        <th style="padding: 12px 16px;">Lagerbestand</th>
                        <th style="padding: 12px 16px;">Status</th>
                        <th style="padding: 12px 16px; text-align: right;">Aktionen</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="6" style="padding: 2.5rem; text-align: center; color: var(--text-secondary);">
                                Keine Produkte vorhanden. Klicke auf „Neues Produkt anlegen“.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $p): ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 12px 16px; font-weight: 700; color: var(--text-primary);">
                                    <?php echo htmlspecialchars($p['title']); ?>
                                    <div style="font-size: 0.75rem; font-weight: 500; color: var(--text-secondary);">SKU: <?php echo htmlspecialchars($p['sku']); ?></div>
                                </td>
                                <td style="padding: 12px 16px;">
                                    <span style="background: rgba(0,0,0,0.05); padding: 3px 8px; border-radius: 6px; font-size: 0.8rem; font-weight: 600;">
                                        <?php echo htmlspecialchars($p['category'] ?? 'Allgemein'); ?>
                                    </span>
                                </td>
                                <td style="padding: 12px 16px; font-weight: 700;">
                                    <?php echo number_format($p['price'], 2, ',', '.'); ?> €
                                </td>
                                <td style="padding: 12px 16px;">
                                    <?php if (!empty($p['unlimited'])): ?>
                                        <span style="color: #3b82f6; font-weight: 600;">Digital / Unbegrenzt</span>
                                    <?php elseif (($p['stock'] ?? 0) <= 0): ?>
                                        <span style="color: #ef4444; font-weight: 700;">Ausverkauft (0)</span>
                                    <?php else: ?>
                                        <span style="color: #15803d; font-weight: 600;"><?php echo (int)$p['stock']; ?> Stück</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 12px 16px;">
                                    <?php if (!empty($p['active'])): ?>
                                        <span style="color: #15803d; font-weight: 600;">Aktiv</span>
                                    <?php else: ?>
                                        <span style="color: var(--text-secondary);">Inaktiv</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 12px 16px; text-align: right;">
                                    <div style="display: inline-flex; gap: 6px;">
                                        <button type="button" class="btn btn-outline" style="padding: 4px 8px; font-size: 0.8rem;" 
                                                onclick='editShopProduct(<?php echo json_encode($p); ?>)'>
                                            <span class="material-icons" style="font-size: 16px;">edit</span>
                                        </button>
                                        <form method="POST" action="?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=products#tab-plugins" onsubmit="return confirm('Möchtest du dieses Produkt wirklich löschen?');" style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                            <input type="hidden" name="action" value="shop_delete_product">
                                            <input type="hidden" name="target_tab" value="tab-plugins">
                                            <input type="hidden" name="plugin_slug" value="weave-shop">
                                            <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($p['id']); ?>">
                                            <button type="submit" class="btn btn-outline" style="padding: 4px 8px; font-size: 0.8rem; color: #ef4444;">
                                                <span class="material-icons" style="font-size: 16px;">delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    <!-- ===================================================================== -->
    <!-- SUBTAB 2: BESTELLUNGEN VERWALTEN                                      -->
    <!-- ===================================================================== -->
    <?php elseif ($activeSubTab === 'orders'): ?>
        <h4 style="margin: 0 0 1rem; font-size: 1.15rem; font-weight: 700;">Eingegangene Bestellungen</h4>

        <div style="background: var(--card-bg, #fff); border: 1px solid var(--border-color); border-radius: 14px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
            <table class="table" style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem;">
                <thead style="background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color); color: var(--text-secondary);">
                    <tr>
                        <th style="padding: 12px 16px;">Bestell-Nr. / Datum</th>
                        <th style="padding: 12px 16px;">Kunde</th>
                        <th style="padding: 12px 16px;">Betrag</th>
                        <th style="padding: 12px 16px;">Zahlungsmethode</th>
                        <th style="padding: 12px 16px;">Status</th>
                        <th style="padding: 12px 16px; text-align: right;">Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="6" style="padding: 2.5rem; text-align: center; color: var(--text-secondary);">
                                Noch keine Bestellungen eingegangen.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php
                            $customMethodMap = [];
                            foreach (($config['custom_payment_methods'] ?? []) as $cm) {
                                if (is_array($cm) && !empty($cm['id'])) {
                                    $customMethodMap[(string)$cm['id']] = trim((string)($cm['icon'] ?? '💠') . ' ' . (string)($cm['title'] ?? $cm['id']));
                                }
                            }
                            foreach ($orders as $o):
                            $method = (string)($o['payment_method'] ?? 'unknown');
                            $methodBadge = match ($method) {
                                'credit_card'   => '💳 Kreditkarte',
                                'paypal'        => '🅿️ PayPal',
                                'wero'          => '🇪🇺 WERO',
                                'bank_transfer' => '🏦 Vorkasse',
                                default         => htmlspecialchars($customMethodMap[$method] ?? strtoupper($method)),
                            };
                        ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 12px 16px;">
                                    <strong><?php echo htmlspecialchars($o['order_id']); ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--text-secondary);"><?php echo htmlspecialchars($o['created_at']); ?></div>
                                </td>
                                <td style="padding: 12px 16px;">
                                    <div style="font-weight: 600;"><?php echo htmlspecialchars($o['customer']['name'] ?? 'Gast'); ?></div>
                                    <div style="font-size: 0.78rem; color: var(--text-secondary);"><?php echo htmlspecialchars($o['customer']['email'] ?? ''); ?></div>
                                </td>
                                <td style="padding: 12px 16px; font-weight: 800; color: var(--primary);">
                                    <?php echo number_format($o['total'], 2, ',', '.'); ?> €
                                </td>
                                <td style="padding: 12px 16px;">
                                    <span style="background: rgba(0,0,0,0.05); padding: 3px 8px; border-radius: 6px; font-size: 0.8rem; font-weight: 700;">
                                        <?php echo $methodBadge; ?>
                                    </span>
                                </td>
                                <td style="padding: 12px 16px;">
                                    <form method="POST" action="?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=orders#tab-plugins" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                        <input type="hidden" name="action" value="shop_update_order_status">
                                        <input type="hidden" name="target_tab" value="tab-plugins">
                                        <input type="hidden" name="plugin_slug" value="weave-shop">
                                        <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($o['order_id']); ?>">
                                        <select name="status" onchange="this.form.submit()" style="padding: 3px 8px; border-radius: 6px; border: 1px solid var(--border-color); font-size: 0.82rem; font-weight: 600;">
                                            <option value="pending" <?php echo ($o['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>⏳ Ausstehend</option>
                                            <option value="paid" <?php echo ($o['status'] ?? '') === 'paid' ? 'selected' : ''; ?>>🟢 Bezahlt</option>
                                            <option value="processing" <?php echo ($o['status'] ?? '') === 'processing' ? 'selected' : ''; ?>>🟡 In Bearbeitung</option>
                                            <option value="shipped" <?php echo ($o['status'] ?? '') === 'shipped' ? 'selected' : ''; ?>>📦 Versendet</option>
                                            <option value="completed" <?php echo ($o['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>✅ Abgeschlossen</option>
                                            <option value="cancelled" <?php echo ($o['status'] ?? '') === 'cancelled' ? 'selected' : ''; ?>>🔴 Storniert</option>
                                        </select>
                                    </form>
                                    <form method="POST" action="?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=orders#tab-plugins" style="display:flex; gap:4px; margin-top:5px; align-items:center;">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                        <input type="hidden" name="action" value="shop_update_order_tracking">
                                        <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($o['order_id']); ?>">
                                        <input type="text" name="tracking_carrier" value="<?php echo htmlspecialchars((string)($o['tracking_carrier'] ?? '')); ?>" placeholder="DHL/DPD" style="width:70px; padding:2px 6px; font-size:0.74rem; border:1px solid var(--border-color); border-radius:4px;">
                                        <input type="text" name="tracking_number" value="<?php echo htmlspecialchars((string)($o['tracking_number'] ?? '')); ?>" placeholder="Sendungsnr." style="width:105px; padding:2px 6px; font-size:0.74rem; border:1px solid var(--border-color); border-radius:4px;">
                                        <button type="submit" class="btn btn-outline" style="padding:2px 6px; font-size:0.72rem;" title="Tracking speichern">📦</button>
                                    </form>
                                </td>
                                <td style="padding: 12px 16px; text-align: right;">
                                    <div style="display:inline-flex; gap:6px; align-items:center;">
                                        <form method="POST" action="?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=invoices#tab-plugins" style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                            <input type="hidden" name="action" value="shop_create_invoice">
                                            <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($o['order_id']); ?>">
                                            <button type="submit" class="btn btn-outline" style="padding: 4px 10px; font-size: 0.8rem;" title="Rechnung / E-Rechnung erzeugen">
                                                <span class="material-icons" style="font-size: 16px;">receipt</span>
                                            </button>
                                        </form>
                                        <button type="button" class="btn btn-outline" style="padding: 4px 10px; font-size: 0.82rem;" 
                                                onclick='viewShopOrder(<?php echo json_encode($o); ?>)'>
                                            <span class="material-icons" style="font-size: 16px;">visibility</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    <!-- ===================================================================== -->
    <!-- SUBTAB 2b: EINZELVERKAUFS-PROTOKOLL                                   -->
    <!-- ===================================================================== -->
    <?php elseif ($activeSubTab === 'sales_log'): ?>
        <?php
        $tShop = static fn(string $k, string $fb): string => function_exists('__a') ? __a($k, $fb) : $fb;
        $salesQ = trim((string)($_GET['sales_q'] ?? ''));
        $salesStatus = trim((string)($_GET['sales_status'] ?? ''));
        $salesRows = ShopManager::getSalesLog($salesQ, $salesStatus);
        $salesQtySum = array_sum(array_column($salesRows, 'qty'));
        $salesRevSum = array_sum(array_column($salesRows, 'line_total'));
        ?>
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:1rem;">
            <div>
                <h4 style="margin:0; font-size:1.15rem; font-weight:700;"><?php echo htmlspecialchars($tShop('admin.shop.sales_log_title', 'Einzelverkaufs-Protokoll')); ?> (<?php echo count($salesRows); ?> <?php echo htmlspecialchars($tShop('admin.shop.sales_log_items', 'Positionen')); ?>)</h4>
                <div style="font-size:0.84rem; color:var(--text-secondary);">
                    <?php echo htmlspecialchars($tShop('admin.shop.sales_log_qty_sum', 'Verkaufte Stückzahl:')); ?> <strong><?php echo (int)$salesQtySum; ?></strong> &bull;
                    <?php echo htmlspecialchars($tShop('admin.shop.sales_log_rev_sum', 'Summe Positionen:')); ?> <strong><?php echo number_format($salesRevSum, 2, ',', '.'); ?> €</strong>
                </div>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                <form method="GET" style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                    <input type="hidden" name="tab" value="tab-plugins">
                    <input type="hidden" name="plugin_settings" value="weave-shop">
                    <input type="hidden" name="shop_subtab" value="sales_log">
                    <input type="text" name="sales_q" value="<?php echo htmlspecialchars($salesQ); ?>" placeholder="<?php echo htmlspecialchars($tShop('admin.shop.sales_log_search_ph', 'Artikel, SKU, Bestell-Nr...')); ?>" class="form-control" style="width:190px; padding:5px 10px; font-size:0.84rem;">
                    <select name="sales_status" class="form-control" style="width:140px; padding:5px 8px; font-size:0.84rem;">
                        <option value=""><?php echo htmlspecialchars($tShop('admin.shop.sales_log_all_status', 'Alle Status')); ?></option>
                        <option value="pending" <?php echo $salesStatus === 'pending' ? 'selected' : ''; ?>><?php echo htmlspecialchars($tShop('admin.shop.status_pending', 'Ausstehend')); ?></option>
                        <option value="paid" <?php echo $salesStatus === 'paid' ? 'selected' : ''; ?>><?php echo htmlspecialchars($tShop('admin.shop.status_paid', 'Bezahlt')); ?></option>
                        <option value="shipped" <?php echo $salesStatus === 'shipped' ? 'selected' : ''; ?>><?php echo htmlspecialchars($tShop('admin.shop.status_shipped', 'Versendet')); ?></option>
                        <option value="completed" <?php echo $salesStatus === 'completed' ? 'selected' : ''; ?>><?php echo htmlspecialchars($tShop('admin.shop.status_completed', 'Abgeschlossen')); ?></option>
                        <option value="cancelled" <?php echo $salesStatus === 'cancelled' ? 'selected' : ''; ?>><?php echo htmlspecialchars($tShop('admin.shop.status_cancelled', 'Storniert')); ?></option>
                    </select>
                    <button type="submit" class="btn btn-outline" style="padding:5px 12px; font-size:0.84rem;"><?php echo htmlspecialchars($tShop('admin.shop.filter_btn', 'Filtern')); ?></button>
                </form>
                <a href="?action=shop_export_sales_csv&sales_q=<?php echo urlencode($salesQ); ?>&sales_status=<?php echo urlencode($salesStatus); ?>" class="btn btn-primary" style="padding:6px 14px; font-size:0.84rem; display:inline-flex; align-items:center; gap:6px;">
                    <span class="material-icons" style="font-size:16px;">download</span> <?php echo htmlspecialchars($tShop('admin.shop.csv_export', 'CSV-Export')); ?>
                </a>
            </div>
        </div>

        <div style="background: var(--card-bg, #fff); border: 1px solid var(--border-color); border-radius: 14px; overflow-x: auto;">
            <table class="table" style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.88rem;">
                <thead style="background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color); color: var(--text-secondary);">
                    <tr>
                        <th style="padding: 10px 14px;"><?php echo htmlspecialchars($tShop('admin.shop.col_date_order', 'Datum / Bestell-Nr.')); ?></th>
                        <th style="padding: 10px 14px;"><?php echo htmlspecialchars($tShop('admin.shop.col_article_sku', 'Artikel & SKU')); ?></th>
                        <th style="padding: 10px 14px;"><?php echo htmlspecialchars($tShop('admin.shop.col_qty', 'Menge')); ?></th>
                        <th style="padding: 10px 14px;"><?php echo htmlspecialchars($tShop('admin.shop.col_unit_price', 'Einzelpreis')); ?></th>
                        <th style="padding: 10px 14px;"><?php echo htmlspecialchars($tShop('admin.shop.col_total', 'Gesamt')); ?></th>
                        <th style="padding: 10px 14px;"><?php echo htmlspecialchars($tShop('admin.shop.col_customer', 'Kunde')); ?></th>
                        <th style="padding: 10px 14px;"><?php echo htmlspecialchars($tShop('admin.shop.col_status', 'Status')); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($salesRows)): ?>
                        <tr><td colspan="7" style="padding:2rem; text-align:center; color:var(--text-secondary);"><?php echo htmlspecialchars($tShop('admin.shop.sales_log_empty', 'Keine Verkaufspositionen gefunden.')); ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($salesRows as $sr): ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 10px 14px;">
                                    <strong><?php echo htmlspecialchars($sr['order_id']); ?></strong>
                                    <div style="font-size:0.75rem; color:var(--text-secondary);"><?php echo htmlspecialchars($sr['created_at']); ?></div>
                                </td>
                                <td style="padding: 10px 14px;">
                                    <strong><?php echo htmlspecialchars($sr['title']); ?></strong>
                                    <div style="font-size:0.75rem; color:var(--text-secondary);">SKU: <?php echo htmlspecialchars($sr['sku']); ?></div>
                                </td>
                                <td style="padding: 10px 14px; font-weight:700;"><?php echo (int)$sr['qty']; ?>×</td>
                                <td style="padding: 10px 14px;"><?php echo number_format($sr['unit_price'], 2, ',', '.'); ?> €</td>
                                <td style="padding: 10px 14px; font-weight:800; color:var(--primary);"><?php echo number_format($sr['line_total'], 2, ',', '.'); ?> €</td>
                                <td style="padding: 10px 14px;"><?php echo htmlspecialchars($sr['customer_name']); ?></td>
                                <td style="padding: 10px 14px;"><span style="background:rgba(0,0,0,0.05); padding:3px 8px; border-radius:6px; font-size:0.78rem; font-weight:700;"><?php echo htmlspecialchars($sr['status']); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    <!-- ===================================================================== -->
    <!-- SUBTAB 3: ZAHLUNGSARTEN (Kreditkarte, PayPal, WERO)                  -->
    <!-- ===================================================================== -->
    <?php elseif ($activeSubTab === 'payments'): ?>
        <form method="POST" action="?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=payments#tab-plugins">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" value="save_plugin_settings">
            <input type="hidden" name="plugin_slug" value="weave-shop">
            <input type="hidden" name="plugin_settings" value="shop">
            <input type="hidden" name="target_tab" value="tab-plugins">
            <input type="hidden" name="active_subtab" value="payments">

            <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.5rem; margin-bottom: 1.5rem;">
                
                <!-- 1. Kreditkarte -->
                <div style="background: var(--card-bg, #fff); border: 1px solid var(--border-color); border-radius: 14px; padding: 1.5rem;">
                    <div style="display:flex; align-items:center; gap: 10px; margin-bottom: 1rem;">
                        <span style="font-size: 28px;">💳</span>
                        <div>
                            <h4 style="margin:0; font-size: 1.1rem; font-weight: 700;">Kreditkartenzahlung</h4>
                            <div style="font-size: 0.78rem; color: var(--text-secondary);">Visa, Mastercard, American Express</div>
                        </div>
                    </div>

                    <label style="display:flex; align-items:center; gap: 8px; font-weight: 600; cursor:pointer; margin-bottom: 10px;">
                        <input type="hidden" name="payment_credit_card[enabled]" value="0">
                        <input type="checkbox" name="payment_credit_card[enabled]" value="1" <?php echo $cc_enabled ? 'checked' : ''; ?>>
                        <span>Kreditkarte als Bezahlmethode aktivieren</span>
                    </label>

                    <label style="display:flex; align-items:center; gap: 8px; font-size: 0.88rem; cursor:pointer; margin-bottom: 10px;">
                        <input type="hidden" name="payment_credit_card[sandbox]" value="0">
                        <input type="checkbox" name="payment_credit_card[sandbox]" value="1" <?php echo $cc_sandbox ? 'checked' : ''; ?>>
                        <span>Sandbox- / Testmodus (Autorisiert Testkarten)</span>
                    </label>

                    <div style="font-size: 0.8rem; color: var(--text-secondary); background: rgba(0,0,0,0.02); padding: 8px 10px; border-radius: 8px;">
                        Verwendet native Luhn-Prüfung und sichere clientseitige Validierung.
                    </div>
                </div>

                <!-- 2. PayPal -->
                <div style="background: var(--card-bg, #fff); border: 1px solid var(--border-color); border-radius: 14px; padding: 1.5rem;">
                    <div style="display:flex; align-items:center; gap: 10px; margin-bottom: 1rem;">
                        <span style="font-size: 28px;">🅿️</span>
                        <div>
                            <h4 style="margin:0; font-size: 1.1rem; font-weight: 700;">PayPal</h4>
                            <div style="font-size: 0.78rem; color: var(--text-secondary);">Express Checkout & Käuferschutz</div>
                        </div>
                    </div>

                    <label style="display:flex; align-items:center; gap: 8px; font-weight: 600; cursor:pointer; margin-bottom: 10px;">
                        <input type="hidden" name="payment_paypal[enabled]" value="0">
                        <input type="checkbox" name="payment_paypal[enabled]" value="1" <?php echo $pp_enabled ? 'checked' : ''; ?>>
                        <span>PayPal als Bezahlmethode aktivieren</span>
                    </label>

                    <label style="display:flex; align-items:center; gap: 8px; font-size: 0.88rem; cursor:pointer; margin-bottom: 10px;">
                        <input type="hidden" name="payment_paypal[sandbox]" value="0">
                        <input type="checkbox" name="payment_paypal[sandbox]" value="1" <?php echo $pp_sandbox ? 'checked' : ''; ?>>
                        <span>PayPal Sandbox-Modus</span>
                    </label>

                    <div class="form-group" style="margin-bottom:0;">
                        <label style="font-size:0.82rem; font-weight:600; display:block; margin-bottom:4px;">PayPal Händler-ID / E-Mail</label>
                        <input type="text" name="payment_paypal[client_id]" class="form-control" placeholder="paypal@meine-domain.de" value="<?php echo htmlspecialchars($pp_client_id); ?>">
                    </div>
                </div>

                <!-- 3. WERO (European Payments Initiative) -->
                <div style="background: var(--card-bg, #fff); border: 2px solid rgba(30,58,138,0.3); border-radius: 14px; padding: 1.5rem;">
                    <div style="display:flex; align-items:center; gap: 10px; margin-bottom: 1rem;">
                        <span style="font-size: 28px;">🇪🇺</span>
                        <div>
                            <h4 style="margin:0; font-size: 1.1rem; font-weight: 800; color: #1e3a8a;">WERO (European Instant Payment)</h4>
                            <div style="font-size: 0.78rem; color: var(--text-secondary);">Europäische Bankenallianz & SEPA-Instant</div>
                        </div>
                    </div>

                    <label style="display:flex; align-items:center; gap: 8px; font-weight: 700; color: #1e3a8a; cursor:pointer; margin-bottom: 10px;">
                        <input type="hidden" name="payment_wero[enabled]" value="0">
                        <input type="checkbox" name="payment_wero[enabled]" value="1" <?php echo $wero_enabled ? 'checked' : ''; ?>>
                        <span>WERO Bezahlung aktivieren</span>
                    </label>

                    <label style="display:flex; align-items:center; gap: 8px; font-size: 0.88rem; cursor:pointer; margin-bottom: 10px;">
                        <input type="hidden" name="payment_wero[sandbox]" value="0">
                        <input type="checkbox" name="payment_wero[sandbox]" value="1" <?php echo $wero_sandbox ? 'checked' : ''; ?>>
                        <span>WERO Testmodus / Simulator</span>
                    </label>

                    <div class="form-group" style="margin-bottom:8px;">
                        <label style="font-size:0.82rem; font-weight:600; display:block; margin-bottom:4px;">Empfänger-IBAN für Gutschriften *</label>
                        <input type="text" name="payment_wero[iban]" class="form-control" value="<?php echo htmlspecialchars($wero_iban); ?>" required>
                    </div>

                    <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 8px;">
                        <div class="form-group" style="margin-bottom:0;">
                            <label style="font-size:0.82rem; font-weight:600; display:block; margin-bottom:4px;">BIC / BLZ</label>
                            <input type="text" name="payment_wero[bic]" class="form-control" value="<?php echo htmlspecialchars($wero_bic); ?>">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label style="font-size:0.82rem; font-weight:600; display:block; margin-bottom:4px;">Händler-Name</label>
                            <input type="text" name="payment_wero[merchant_name]" class="form-control" value="<?php echo htmlspecialchars($wero_name); ?>">
                        </div>
                    </div>
                </div>

                <!-- 4. Vorkasse / Banküberweisung -->
                <div style="background: var(--card-bg, #fff); border: 1px solid var(--border-color); border-radius: 14px; padding: 1.5rem;">
                    <div style="display:flex; align-items:center; gap: 10px; margin-bottom: 1rem;">
                        <span style="font-size: 28px;">🏦</span>
                        <div>
                            <h4 style="margin:0; font-size: 1.1rem; font-weight: 700;">Vorkasse / Banküberweisung</h4>
                            <div style="font-size: 0.78rem; color: var(--text-secondary);">Klassische SEPA-Überweisung auf dein Geschäftskonto</div>
                        </div>
                    </div>

                    <label style="display:flex; align-items:center; gap: 8px; font-weight: 600; cursor:pointer; margin-bottom: 10px;">
                        <input type="hidden" name="payment_bank_transfer[enabled]" value="0">
                        <input type="checkbox" name="payment_bank_transfer[enabled]" value="1" <?php echo $bt_enabled ? 'checked' : ''; ?>>
                        <span>Vorkasse als Bezahlmethode aktivieren</span>
                    </label>

                    <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 8px;">
                        <div class="form-group" style="margin-bottom:0;">
                            <label style="font-size:0.82rem; font-weight:600; display:block; margin-bottom:4px;">Kontoinhaber</label>
                            <input type="text" name="payment_bank_transfer[account_holder]" class="form-control" value="<?php echo htmlspecialchars($bt_holder); ?>" placeholder="z. B. WeaveCMS Inhaber">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label style="font-size:0.82rem; font-weight:600; display:block; margin-bottom:4px;">Bank / Institut</label>
                            <input type="text" name="payment_bank_transfer[bank_name]" class="form-control" value="<?php echo htmlspecialchars($bt_bank); ?>" placeholder="z. B. Sparkasse">
                        </div>
                    </div>

                    <div class="grid" style="grid-template-columns: 2fr 1fr; gap: 8px; margin-bottom: 8px;">
                        <div class="form-group" style="margin-bottom:0;">
                            <label style="font-size:0.82rem; font-weight:600; display:block; margin-bottom:4px;">IBAN</label>
                            <input type="text" name="payment_bank_transfer[iban]" class="form-control" value="<?php echo htmlspecialchars($bt_iban); ?>" placeholder="DE00 0000 0000 0000 0000 00">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label style="font-size:0.82rem; font-weight:600; display:block; margin-bottom:4px;">BIC</label>
                            <input type="text" name="payment_bank_transfer[bic]" class="form-control" value="<?php echo htmlspecialchars($bt_bic); ?>" placeholder="BANKDEFFXXX">
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom:0;">
                        <label style="font-size:0.82rem; font-weight:600; display:block; margin-bottom:4px;">Hinweistext für den Kunden</label>
                        <textarea name="payment_bank_transfer[instruction]" class="form-control" rows="2"><?php echo htmlspecialchars($bt_instruction); ?></textarea>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 22px; font-weight: 700;">
                <span class="material-icons">save</span> Zahlungsarten speichern
            </button>
        </form>

        <!-- Frei konfigurierbare eigene Bezahlfunktionen -->
        <?php $customMethods = is_array($config['custom_payment_methods'] ?? null) ? $config['custom_payment_methods'] : []; ?>
        <div style="margin-top: 2rem; background: var(--card-bg, #fff); border: 1px solid var(--border-color); border-radius: 14px; padding: 1.5rem;">
            <h4 style="margin: 0 0 0.5rem 0; font-size: 1.12rem; font-weight: 700;">💠 Eigene Bezahlfunktionen (frei konfigurierbar)</h4>
            <p style="margin: 0 0 1.25rem 0; font-size: 0.86rem; color: var(--text-secondary);">
                Lege beliebige eigene Zahlungsarten an (z. B. Stripe/Mollie/SumUp-Zahlungslink, PayPal.me, Barzahlung bei Abholung, Rechnungskauf oder externen Webhook mit HMAC-Signatur).
                Platzhalter für Weiterleitungs-URLs: <code>{order_id}</code>, <code>{total}</code>, <code>{currency}</code>, <code>{email}</code>, <code>{ref}</code>.
            </p>

            <?php if (!empty($customMethods)): ?>
                <div style="display:grid; gap:10px; margin-bottom:1.5rem;">
                    <?php foreach ($customMethods as $cm): ?>
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; padding:12px 14px; border:1px solid var(--border-color); border-radius:10px; background:rgba(0,0,0,0.015);">
                            <div>
                                <div style="font-weight:700; font-size:0.95rem;">
                                    <?php echo htmlspecialchars((string)($cm['icon'] ?? '💠')); ?>
                                    <?php echo htmlspecialchars((string)($cm['title'] ?? '')); ?>
                                    <span style="font-size:0.74rem; padding:2px 7px; border-radius:999px; margin-left:6px; background:<?php echo !empty($cm['enabled']) ? '#dcfce7' : '#f1f5f9'; ?>; color:<?php echo !empty($cm['enabled']) ? '#166534' : '#475569'; ?>;">
                                        <?php echo !empty($cm['enabled']) ? 'Aktiv' : 'Deaktiviert'; ?>
                                    </span>
                                    <code style="font-size:0.74rem; margin-left:6px;"><?php echo htmlspecialchars((string)($cm['mode'] ?? 'manual')); ?></code>
                                </div>
                                <?php if (!empty($cm['subtitle']) || !empty($cm['instruction'])): ?>
                                    <div style="font-size:0.82rem; color:var(--text-secondary); margin-top:2px;">
                                        <?php echo htmlspecialchars((string)($cm['subtitle'] ?: $cm['instruction'])); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div style="display:flex; gap:6px;">
                                <button type="button" class="btn btn-outline" style="padding:5px 10px; font-size:0.8rem;"
                                        onclick='editCustomPaymentMethod(<?php echo json_encode($cm, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>Bearbeiten</button>
                                <form method="POST" action="?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=payments#tab-plugins" style="margin:0;" onsubmit="return confirm('Eigene Bezahlmethode wirklich löschen?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                    <input type="hidden" name="action" value="shop_delete_custom_payment">
                                    <input type="hidden" name="custom_pay_id" value="<?php echo htmlspecialchars((string)($cm['id'] ?? '')); ?>">
                                    <button type="submit" class="btn btn-outline" style="padding:5px 10px; font-size:0.8rem; color:#dc2626; border-color:rgba(220,38,38,0.35);">Löschen</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form id="custom-payment-form" method="POST" action="?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=payments#tab-plugins" style="border-top:1px dashed var(--border-color); padding-top:1.25rem;">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="shop_save_custom_payment">
                <input type="hidden" name="custom_pay_id" id="custom_pay_id" value="">

                <div class="grid" style="grid-template-columns: 90px 1fr 1fr; gap:10px; margin-bottom:10px;">
                    <div>
                        <label style="font-size:0.8rem; font-weight:600; display:block; margin-bottom:4px;">Icon</label>
                        <input type="text" name="custom_pay_icon" id="custom_pay_icon" class="form-control" value="💠" maxlength="8">
                    </div>
                    <div>
                        <label style="font-size:0.8rem; font-weight:600; display:block; margin-bottom:4px;">Titel *</label>
                        <input type="text" name="custom_pay_title" id="custom_pay_title" class="form-control" placeholder="z. B. Stripe / Barzahlung / Rechnungskauf" required>
                    </div>
                    <div>
                        <label style="font-size:0.8rem; font-weight:600; display:block; margin-bottom:4px;">Untertitel</label>
                        <input type="text" name="custom_pay_subtitle" id="custom_pay_subtitle" class="form-control" placeholder="z. B. Sofort per Link oder bei Abholung">
                    </div>
                </div>

                <div class="grid" style="grid-template-columns: 1fr 1fr 1fr; gap:10px; margin-bottom:10px;">
                    <div>
                        <label style="font-size:0.8rem; font-weight:600; display:block; margin-bottom:4px;">Abwicklungs-Modus</label>
                        <select name="custom_pay_mode" id="custom_pay_mode" class="form-control">
                            <option value="manual">Manuell / Hinweistext (z. B. Barzahlung, Rechnung)</option>
                            <option value="external_redirect">Externe Zahlungs-URL (Weiterleitung nach Bestellung)</option>
                            <option value="webhook">Server-Webhook API (POST + optional HMAC)</option>
                        </select>
                    </div>
                    <div>
                        <label style="font-size:0.8rem; font-weight:600; display:block; margin-bottom:4px;">Initialer Bestellstatus</label>
                        <select name="custom_pay_initial_status" id="custom_pay_initial_status" class="form-control">
                            <option value="pending">Ausstehend (pending)</option>
                            <option value="paid">Bezahlt (paid)</option>
                        </select>
                    </div>
                    <div style="display:flex; align-items:end; padding-bottom:6px;">
                        <label style="display:flex; align-items:center; gap:8px; font-weight:600; cursor:pointer;">
                            <input type="checkbox" name="custom_pay_enabled" id="custom_pay_enabled" value="1" checked>
                            <span>Im Checkout aktiv</span>
                        </label>
                    </div>
                </div>

                <div style="margin-bottom:10px;">
                    <label style="font-size:0.8rem; font-weight:600; display:block; margin-bottom:4px;">Hinweistext für Käufer (wird im Checkout &amp; nach Bestellung angezeigt)</label>
                    <textarea name="custom_pay_instruction" id="custom_pay_instruction" class="form-control" rows="2" placeholder="z. B. Bitte über den Link bezahlen oder Betrag bei Abholung mitbringen."></textarea>
                </div>

                <div class="grid" style="grid-template-columns: 1fr 1fr 1fr; gap:10px; margin-bottom:12px;">
                    <div>
                        <label style="font-size:0.8rem; font-weight:600; display:block; margin-bottom:4px;">Weiterleitungs-URL (bei external_redirect)</label>
                        <input type="url" name="custom_pay_redirect_url" id="custom_pay_redirect_url" class="form-control" placeholder="https://pay.beispiel.de/?order={order_id}&amp;amount={total}">
                    </div>
                    <div>
                        <label style="font-size:0.8rem; font-weight:600; display:block; margin-bottom:4px;">Webhook-URL (bei webhook)</label>
                        <input type="url" name="custom_pay_webhook_url" id="custom_pay_webhook_url" class="form-control" placeholder="https://gateway.beispiel.de/charge">
                    </div>
                    <div>
                        <label style="font-size:0.8rem; font-weight:600; display:block; margin-bottom:4px;">Webhook-Secret (optional HMAC-SHA256)</label>
                        <input type="text" name="custom_pay_webhook_secret" id="custom_pay_webhook_secret" class="form-control" placeholder="whsec_...">
                    </div>
                </div>

                <div style="display:flex; gap:8px;">
                    <button type="submit" class="btn btn-primary" style="padding:8px 18px; font-weight:700;">Eigene Bezahlfunktion speichern</button>
                    <button type="button" class="btn btn-outline" style="padding:8px 14px;" onclick="document.getElementById('custom-payment-form').reset(); document.getElementById('custom_pay_id').value='';">Neu / Zurücksetzen</button>
                </div>
            </form>
        </div>
        <script>
        function editCustomPaymentMethod(cm) {
            document.getElementById('custom_pay_id').value = cm.id || '';
            document.getElementById('custom_pay_icon').value = cm.icon || '💠';
            document.getElementById('custom_pay_title').value = cm.title || '';
            document.getElementById('custom_pay_subtitle').value = cm.subtitle || '';
            document.getElementById('custom_pay_mode').value = cm.mode || 'manual';
            document.getElementById('custom_pay_initial_status').value = cm.initial_status || 'pending';
            document.getElementById('custom_pay_enabled').checked = !!cm.enabled;
            document.getElementById('custom_pay_instruction').value = cm.instruction || '';
            document.getElementById('custom_pay_redirect_url').value = cm.redirect_url || '';
            document.getElementById('custom_pay_webhook_url').value = cm.webhook_url || '';
            document.getElementById('custom_pay_webhook_secret').value = cm.webhook_secret || '';
            document.getElementById('custom-payment-form').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
        </script>

    <!-- ===================================================================== -->
    <!-- SUBTAB 4: SHOP-EINSTELLUNGEN                                          -->
    <!-- ===================================================================== -->
    <?php elseif ($activeSubTab === 'settings'): ?>
        <form method="POST" action="?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=settings#tab-plugins">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" value="save_plugin_settings">
            <input type="hidden" name="plugin_slug" value="weave-shop">
            <input type="hidden" name="plugin_settings" value="shop">
            <input type="hidden" name="target_tab" value="tab-plugins">
            <input type="hidden" name="active_subtab" value="settings">

            <div style="background: var(--card-bg, #fff); border: 1px solid var(--border-color); border-radius: 14px; padding: 1.5rem; margin-bottom: 1.5rem;">
                <h4 style="margin: 0 0 1.25rem; font-size: 1.15rem; font-weight: 700;">Grundeinstellungen & Steuern</h4>

                <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label style="font-weight: 600; font-size: 0.9rem; display:block; margin-bottom: 6px;">Währung</label>
                        <select name="currency" class="form-control">
                            <option value="EUR" <?php echo $currency === 'EUR' ? 'selected' : ''; ?>>EUR (€) – Euro</option>
                            <option value="CHF" <?php echo $currency === 'CHF' ? 'selected' : ''; ?>>CHF – Schweizer Franken</option>
                            <option value="USD" <?php echo $currency === 'USD' ? 'selected' : ''; ?>>USD ($) – US Dollar</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom:0;">
                        <label style="font-weight: 600; font-size: 0.9rem; display:block; margin-bottom: 6px;">Standard-Versandkosten (€)</label>
                        <input type="number" step="0.01" name="shipping_cost" class="form-control" value="<?php echo htmlspecialchars($shipping_cost); ?>">
                    </div>

                    <div class="form-group" style="margin-bottom:0;">
                        <label style="font-weight: 600; font-size: 0.9rem; display:block; margin-bottom: 6px;">Kostenloser Versand ab (€)</label>
                        <input type="number" step="0.01" name="free_shipping_min" class="form-control" value="<?php echo htmlspecialchars($free_shipping_min); ?>">
                    </div>
                </div>

                <div style="background: rgba(0,0,0,0.02); border: 1px solid var(--border-color); border-radius: 10px; padding: 1rem; margin-bottom: 1.5rem;">
                    <label style="display:flex; align-items:center; gap: 8px; font-weight: 600; cursor:pointer;">
                        <input type="hidden" name="small_business" value="0">
                        <input type="checkbox" name="small_business" value="1" <?php echo $small_business ? 'checked' : ''; ?>>
                        <span>Kleinunternehmerregelung anwenden (§ 19 UStG: Keine Umsatzsteuerausweisung)</span>
                    </label>
                </div>

                <h4 style="margin: 0 0 1rem; font-size: 1.1rem; font-weight: 700;">Startseiten-Integration</h4>

                <label style="display:flex; align-items:center; gap: 8px; font-weight: 600; cursor:pointer; margin-bottom: 1rem;">
                    <input type="hidden" name="section_enabled" value="0">
                    <input type="checkbox" name="section_enabled" value="1" <?php echo $section_enabled ? 'checked' : ''; ?>>
                    <span>🌿 Eigenständige Shop-Sektion auf der Startseite aktivieren</span>
                </label>

                <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Sektions-Überschrift</label>
                        <input type="text" name="section_title" class="form-control" value="<?php echo htmlspecialchars($section_title); ?>">
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Sektions-Untertitel</label>
                        <input type="text" name="section_subtitle" class="form-control" value="<?php echo htmlspecialchars($section_subtitle); ?>">
                    </div>
                </div>
            </div>

            <!-- Standalone-Modus, Farb-Theme & Darstellung -->
            <?php
                $shopStandalone = !empty($config['standalone_mode']);
                $shopTheme = (string)($config['theme_preset'] ?? 'cms');
                $shopLayout = (string)($config['layout_style'] ?? 'classic');
                $shopShowBadges = !array_key_exists('show_payment_badges', $config) || !empty($config['show_payment_badges']);
                $shopShowCats = !array_key_exists('show_category_filter', $config) || !empty($config['show_category_filter']);
                $tsa = static fn(string $k, string $fb): string => function_exists('__a') ? __a($k, $fb) : $fb;
            ?>
            <div style="background: var(--card-bg, #fff); border: 1px solid var(--border-color); border-radius: 14px; padding: 1.5rem; margin-bottom: 1.5rem;">
                <h4 style="margin: 0 0 0.5rem; font-size: 1.1rem; font-weight: 700; display:flex; align-items:center; gap:8px;">
                    <span class="material-icons" style="color:var(--primary); font-size:20px;">palette</span> <?php echo htmlspecialchars($tsa('admin.shop.appearance_heading', 'Standalone-Modus, Farb-Theme & Darstellung')); ?>
                </h4>
                <p style="margin: 0 0 1rem; font-size: 0.85rem; color: var(--text-secondary);">
                    <?php echo htmlspecialchars($tsa('admin.shop.appearance_desc', 'Betreibe den Shop optional eigenständig ohne restliches CMS-Menü (unabhängig von der Galerie) und wähle Farb-Theme & Layout.')); ?>
                </p>

                <label style="display:flex; align-items:flex-start; gap: 8px; font-weight: 600; cursor:pointer; margin-bottom: 1rem; padding: 0.85rem; border: 1px solid var(--border-color); border-radius: 10px; background: rgba(0,0,0,0.02);">
                    <input type="hidden" name="standalone_mode" value="0">
                    <input type="checkbox" name="standalone_mode" value="1" <?php echo $shopStandalone ? 'checked' : ''; ?> style="margin-top:3px;">
                    <span>
                        <span style="display:block;">🛍️ <?php echo htmlspecialchars($tsa('admin.shop.standalone_label', 'Standalone-Modus aktivieren (ohne restliches CMS-Menü)')); ?></span>
                        <small style="font-weight:400; color:var(--text-secondary);"><?php echo htmlspecialchars($tsa('admin.shop.standalone_hint', 'Rendert ?page=shop ohne Website-Header/Navigation und ohne andere CMS-Sektionen (inkl. kompaktem Impressum/Datenschutz-Link).')); ?></small>
                    </span>
                </label>

                <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;"><?php echo htmlspecialchars($tsa('admin.shop.theme_label', 'Farb-Theme')); ?></label>
                        <select name="theme_preset" class="form-control">
                            <option value="cms" <?php echo $shopTheme === 'cms' ? 'selected' : ''; ?>><?php echo htmlspecialchars($tsa('admin.shop.theme_cms', 'WeaveCMS Standard (Design erben)')); ?></option>
                            <option value="forest" <?php echo $shopTheme === 'forest' ? 'selected' : ''; ?>><?php echo htmlspecialchars($tsa('admin.shop.theme_forest', 'Wald & Moos (Grün)')); ?></option>
                            <option value="ocean" <?php echo $shopTheme === 'ocean' ? 'selected' : ''; ?>><?php echo htmlspecialchars($tsa('admin.shop.theme_ocean', 'Tiefsee & Blau')); ?></option>
                            <option value="amber" <?php echo $shopTheme === 'amber' ? 'selected' : ''; ?>><?php echo htmlspecialchars($tsa('admin.shop.theme_amber', 'Terrakotta & Bernstein')); ?></option>
                            <option value="midnight" <?php echo $shopTheme === 'midnight' ? 'selected' : ''; ?>><?php echo htmlspecialchars($tsa('admin.shop.theme_midnight', 'Midnight Slate (Dunkel)')); ?></option>
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;"><?php echo htmlspecialchars($tsa('admin.shop.layout_label', 'Darstellungs-Stil')); ?></label>
                        <select name="layout_style" class="form-control">
                            <option value="classic" <?php echo $shopLayout === 'classic' ? 'selected' : ''; ?>><?php echo htmlspecialchars($tsa('admin.shop.layout_classic', 'Klassisch')); ?></option>
                            <option value="compact" <?php echo $shopLayout === 'compact' ? 'selected' : ''; ?>><?php echo htmlspecialchars($tsa('admin.shop.layout_compact', 'Kompakt')); ?></option>
                            <option value="cards" <?php echo $shopLayout === 'cards' ? 'selected' : ''; ?>><?php echo htmlspecialchars($tsa('admin.shop.layout_cards', 'Modern (Abgerundete Karten)')); ?></option>
                        </select>
                    </div>
                </div>

                <div style="display:flex; gap: 1.25rem; flex-wrap:wrap; font-size:0.88rem;">
                    <label style="display:flex; align-items:center; gap:6px; cursor:pointer;">
                        <input type="hidden" name="show_payment_badges" value="0">
                        <input type="checkbox" name="show_payment_badges" value="1" <?php echo $shopShowBadges ? 'checked' : ''; ?>>
                        <span><?php echo htmlspecialchars($tsa('admin.shop.opt_payment_badges', 'Bezahlmethoden-Badges anzeigen')); ?></span>
                    </label>
                    <label style="display:flex; align-items:center; gap:6px; cursor:pointer;">
                        <input type="hidden" name="show_category_filter" value="0">
                        <input type="checkbox" name="show_category_filter" value="1" <?php echo $shopShowCats ? 'checked' : ''; ?>>
                        <span><?php echo htmlspecialchars($tsa('admin.shop.opt_category_filter', 'Kategorie-Filterleiste anzeigen')); ?></span>
                    </label>
                </div>
            </div>

            <!-- Shortcode-Info -->
            <div style="background: rgba(0,0,0,0.03); border: 1px dashed var(--border-color); border-radius: 10px; padding: 1rem; margin-bottom: 1.5rem; font-size: 0.88rem; color: var(--text-secondary);">
                <strong style="color:var(--text-primary);"><span class="material-icons" style="font-size:16px; vertical-align:text-bottom;">code</span> Shortcode-Nutzung:</strong>
                Du kannst den Shop überall in Blogbeiträgen oder Einzelseiten einbetten mit:<br>
                <code style="background:rgba(0,0,0,0.06); padding:2px 6px; border-radius:4px; font-weight:600; color:var(--primary);">[shop]</code> oder 
                <code style="background:rgba(0,0,0,0.06); padding:2px 6px; border-radius:4px; font-weight:600; color:var(--primary);">[shop category="Flechtkunst"]</code>
            </div>

            <button type="submit" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 22px; font-weight: 700;">
                <span class="material-icons">save</span> Shop-Einstellungen speichern
            </button>
        </form>

    <!-- ===================================================================== -->
    <!-- SUBTAB 5: SCHNITTSTELLEN & IM/EXPORT                                  -->
    <!-- ===================================================================== -->
    <?php elseif ($activeSubTab === 'interfaces'): ?>
        <?php 
            $apiKey = ShopManager::getApiKey($config);
            $apiEnabled = !empty($config['api_enabled']);
            $msg = $_GET['msg'] ?? '';
            $importedCount = (int)($_GET['imported'] ?? 0);
            $updatedCount = (int)($_GET['updated'] ?? 0);

            $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $apiBaseUrl = $proto . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '', 2), '/\\') . '/api/shop.php';
        ?>

        <?php if ($msg === 'products_imported'): ?>
            <div style="background: rgba(16,185,129,0.12); border: 1px solid #10b981; color: #047857; padding: 1rem 1.25rem; border-radius: 12px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px;">
                <span class="material-icons" style="font-size:22px;">check_circle</span>
                <div>
                    <strong>JSON-Import erfolgreich abgeschlossen!</strong> 
                    <?php echo $importedCount; ?> neue(s) Produkt(e) angelegt, <?php echo $updatedCount; ?> bestehende(s) Produkt(e) aktualisiert.
                </div>
            </div>
        <?php elseif ($msg === 'api_key_generated'): ?>
            <div style="background: rgba(16,185,129,0.12); border: 1px solid #10b981; color: #047857; padding: 1rem 1.25rem; border-radius: 12px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px;">
                <span class="material-icons" style="font-size:22px;">vpn_key</span>
                <div>
                    <strong>Neuer API-Schlüssel wurde generiert und gespeichert!</strong>
                </div>
            </div>
        <?php elseif ($msg === 'import_error'): ?>
            <div style="background: rgba(239,68,68,0.12); border: 1px solid #ef4444; color: #b91c1c; padding: 1rem 1.25rem; border-radius: 12px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px;">
                <span class="material-icons" style="font-size:22px;">error</span>
                <div>
                    <strong>Fehler beim Importieren:</strong> Bitte stelle sicher, dass eine valide JSON-Datei übergeben wurde.
                </div>
            </div>
        <?php endif; ?>

        <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 1.5rem; margin-bottom: 1.5rem;">
            
            <!-- Karte 1: JSON-Export -->
            <div style="background: var(--card-bg, #fff); border: 1px solid var(--border-color); border-radius: 14px; padding: 1.5rem; display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <div style="display:flex; align-items:center; gap:10px; margin-bottom:0.75rem;">
                        <span class="material-icons" style="color:var(--primary); font-size:26px;">file_download</span>
                        <h4 style="margin:0; font-size:1.15rem; font-weight:700;">Daten-Export (JSON)</h4>
                    </div>
                    <p style="color: var(--text-secondary); font-size: 0.88rem; line-height: 1.45; margin: 0 0 1.25rem;">
                        Sichere deinen gesamten Webshop-Katalog oder alle bisher eingegangenen Bestellungen im offenen JSON-Standard für Backups, Excel-Tools oder Migrationen.
                    </p>
                </div>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <a href="?action=shop_export_products_json" class="btn btn-primary" style="display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 9px 16px; font-weight: 700;">
                        <span class="material-icons" style="font-size:18px;">download</span> Produkte exportieren (.json)
                    </a>
                    <a href="?action=shop_export_orders_json" class="btn btn-outline" style="display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 9px 16px; font-weight: 700;">
                        <span class="material-icons" style="font-size:18px;">receipt_long</span> Bestellungen exportieren (.json)
                    </a>
                </div>
            </div>

            <!-- Karte 2: JSON-Import -->
            <div style="background: var(--card-bg, #fff); border: 1px solid var(--border-color); border-radius: 14px; padding: 1.5rem;">
                <div style="display:flex; align-items:center; gap:10px; margin-bottom:0.75rem;">
                    <span class="material-icons" style="color:var(--primary); font-size:26px;">file_upload</span>
                    <h4 style="margin:0; font-size:1.15rem; font-weight:700;">Produkte importieren (JSON)</h4>
                </div>
                <p style="color: var(--text-secondary); font-size: 0.88rem; line-height: 1.45; margin: 0 0 1rem;">
                    Lade eine exportierte JSON-Datei hoch, um neue Artikel hinzuzufügen oder bestehende Daten per SKU abzugleichen.
                </p>

                <form method="POST" action="?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=interfaces#tab-plugins" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    <input type="hidden" name="action" value="shop_import_products_json">
                    <input type="hidden" name="target_tab" value="tab-plugins">

                    <div style="margin-bottom: 12px;">
                        <label style="font-size: 0.82rem; font-weight: 600; display: block; margin-bottom: 4px;">JSON-Datei auswählen:</label>
                        <input type="file" name="import_file" accept=".json,application/json" class="form-control" required style="padding: 6px;">
                    </div>

                    <div style="margin-bottom: 14px;">
                        <label style="font-size: 0.82rem; font-weight: 600; display: block; margin-bottom: 4px;">Import-Modus:</label>
                        <select name="import_mode" class="form-control">
                            <option value="merge" selected>Zusammenführen (Bestehende anhand SKU/ID aktualisieren &amp; neue anfügen)</option>
                            <option value="replace">Katalog ersetzen (Alle vorhandenen Produkte durch Importdatei austauschen)</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 9px 16px; font-weight: 700;">
                        <span class="material-icons" style="font-size:18px;">publish</span> Import starten
                    </button>
                </form>
            </div>

        </div>

        <!-- Karte 3: REST-API & WaWi-Schnittstelle -->
        <div style="background: var(--card-bg, #fff); border: 1px solid var(--border-color); border-radius: 14px; padding: 1.75rem;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; margin-bottom:1.25rem;">
                <div>
                    <h4 style="margin:0 0 0.25rem 0; font-size:1.2rem; font-weight:700; display:flex; align-items:center; gap:8px;">
                        <span class="material-icons" style="color:var(--primary); font-size:24px;">api</span> REST-API Schnittstelle &amp; Token
                    </h4>
                    <p style="margin:0; font-size:0.88rem; color:var(--text-secondary);">
                        Ermöglicht externen Systemen (Warenwirtschaft, ERP, POS-Kassen, Barcode-Apps) den automatisierten Lese- und Schreibzugriff.
                    </p>
                </div>
                <div>
                    <span style="font-size:0.8rem; background:<?php echo $apiEnabled ? 'rgba(16,185,129,0.12)' : 'rgba(239,68,68,0.12)'; ?>; color:<?php echo $apiEnabled ? '#047857' : '#b91c1c'; ?>; border:1px solid <?php echo $apiEnabled ? '#10b981' : '#ef4444'; ?>; border-radius:20px; padding:4px 12px; font-weight:700; display:inline-flex; align-items:center; gap:6px;">
                        <span class="material-icons" style="font-size:14px;"><?php echo $apiEnabled ? 'check_circle' : 'block'; ?></span>
                        <?php echo $apiEnabled ? 'API Aktiv' : 'API Deaktiviert'; ?>
                    </span>
                </div>
            </div>

            <!-- API-Konfiguration speichern -->
            <form method="POST" action="?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=interfaces#tab-plugins" style="margin-bottom: 1.5rem;">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="save_plugin_settings">
                <input type="hidden" name="plugin_slug" value="weave-shop">
                <input type="hidden" name="plugin_settings" value="shop">
                <input type="hidden" name="target_tab" value="tab-plugins">
                <input type="hidden" name="active_subtab" value="interfaces">

                <div style="background: rgba(0,0,0,0.02); border: 1px solid var(--border-color); border-radius: 12px; padding: 1.25rem; margin-bottom: 1.25rem;">
                    <label style="display:flex; align-items:center; gap: 8px; font-weight: 700; font-size: 0.92rem; cursor:pointer; margin-bottom: 12px;">
                        <input type="hidden" name="api_enabled" value="0">
                        <input type="checkbox" name="api_enabled" value="1" <?php echo $apiEnabled ? 'checked' : ''; ?>>
                        <span>REST-API für diesen Webshop aktivieren</span>
                    </label>

                    <div style="margin-bottom: 8px;">
                        <label style="font-size: 0.82rem; font-weight: 600; display: block; margin-bottom: 4px;">Aktiver API-Schlüssel (Bearer Token):</label>
                        <div style="display:flex; gap: 8px;">
                            <input type="text" name="api_key" id="shop-api-key-display" class="form-control" value="<?php echo htmlspecialchars($apiKey ?: 'Noch kein Schlüssel generiert'); ?>" readonly style="font-family: monospace; font-size: 0.9rem; background: #f8fafc;">
                            <button type="button" class="btn btn-outline" onclick="navigator.clipboard.writeText(document.getElementById('shop-api-key-display').value); if(typeof showToast==='function') showToast('API-Key kopiert!'); else alert('API-Key kopiert!');" title="In die Zwischenablage kopieren">
                                <span class="material-icons" style="font-size:16px;">content_copy</span>
                            </button>
                        </div>
                    </div>
                </div>

                <div style="display:flex; gap: 10px; flex-wrap:wrap;">
                    <button type="submit" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 8px; padding: 8px 18px; font-weight: 700;">
                        <span class="material-icons" style="font-size:16px;">save</span> API-Status speichern
                    </button>
                </div>
            </form>

            <!-- Separater Button für Token-Generierung -->
            <form method="POST" action="?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=interfaces#tab-plugins" style="margin-bottom: 1.5rem;" onsubmit="return confirm('Möchtest du wirklich einen neuen API-Schlüssel generieren? Externe Verbindungen mit dem alten Schlüssel müssen danach aktualisiert werden.');">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="shop_generate_api_key">
                <input type="hidden" name="target_tab" value="tab-plugins">
                <button type="submit" class="btn btn-outline" style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; font-size:0.85rem;">
                    <span class="material-icons" style="font-size:16px; color:var(--primary);">autorenew</span> Neuen API-Schlüssel generieren
                </button>
            </form>

            <!-- API Dokumentation / cURL Beispiele -->
            <div style="background: #1e293b; color: #f8fafc; border-radius: 12px; padding: 1.25rem; font-size: 0.84rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 0.75rem; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 0.5rem;">
                    <strong style="color: #38bdf8; display:flex; align-items:center; gap:6px;">
                        <span class="material-icons" style="font-size:16px;">terminal</span> API-Endpunkt &amp; Abfragebeispiele
                    </strong>
                    <code style="background: rgba(255,255,255,0.1); color: #fff; padding: 2px 8px; border-radius: 6px;"><?php echo htmlspecialchars($apiBaseUrl); ?></code>
                </div>

                <div style="margin-bottom: 0.75rem;">
                    <span style="color: #94a3b8;"># 1. Alle Produkte abrufen (GET):</span><br>
                    <code>curl -H "Authorization: Bearer <?php echo htmlspecialchars($apiKey ?: 'DEIN_KEY'); ?>" "<?php echo htmlspecialchars($apiBaseUrl); ?>?action=list_products"</code>
                </div>

                <div style="margin-bottom: 0.75rem;">
                    <span style="color: #94a3b8;"># 2. Bestellungen abrufen (GET):</span><br>
                    <code>curl -H "Authorization: Bearer <?php echo htmlspecialchars($apiKey ?: 'DEIN_KEY'); ?>" "<?php echo htmlspecialchars($apiBaseUrl); ?>?action=list_orders&status=paid"</code>
                </div>

                <div>
                    <span style="color: #94a3b8;"># 3. Produkt anlegen / aktualisieren (POST mit JSON):</span><br>
                    <code>curl -X POST -H "Authorization: Bearer <?php echo htmlspecialchars($apiKey ?: 'DEIN_KEY'); ?>" -H "Content-Type: application/json" -d '{"title":"Neuer Korb","sku":"ART-99","price":49.00,"stock":15}' "<?php echo htmlspecialchars($apiBaseUrl); ?>?action=save_product"</code>
                </div>
            </div>

        </div>

    <!-- ===================================================================== -->
    <!-- SUBTAB: RECHNUNGEN, E-RECHNUNG (ZUGFeRD / XRECHNUNG) & ARCHIV        -->
    <!-- ===================================================================== -->
    <?php elseif ($activeSubTab === 'invoices'): ?>
        <?php
            $invCfg = InvoiceManager::getConfig();
            $invoices = InvoiceManager::getInvoices();
            $invNotice = $_SESSION['weave_shop_inv_msg'] ?? null;
            unset($_SESSION['weave_shop_inv_msg']);
        ?>
        <?php if (is_array($invNotice) && !empty($invNotice['text'])): ?>
            <div style="margin-bottom: 1rem; padding: 11px 16px; border-radius: 10px; font-weight: 600; font-size: 0.9rem; background: <?php echo !empty($invNotice['ok']) ? '#f0fdf4' : '#fef2f2'; ?>; border-left: 4px solid <?php echo !empty($invNotice['ok']) ? '#16a34a' : '#dc2626'; ?>; color: <?php echo !empty($invNotice['ok']) ? '#166534' : '#991b1b'; ?>;">
                <?php echo htmlspecialchars((string)$invNotice['text']); ?>
            </div>
        <?php endif; ?>

        <!-- Lokale & Externe Archivierung / Buchhaltungs-Export -->
        <div style="background: var(--card-bg, #fff); border: 1px solid var(--border-color); border-radius: 14px; padding: 1.25rem 1.5rem; margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div>
                <h4 style="margin: 0 0 4px 0; font-size: 1.05rem; font-weight: 700;">Doppelte Archivierung (Online SHA-256 &amp; Lokaler ZIP-/CSV-Export)</h4>
                <div style="font-size: 0.83rem; color: var(--text-secondary);">Unveränderliches Server-Archiv unter <code>data/invoices/YYYY/MM/</code> · Download aller PDFs, ZUGFeRD/XRechnung-XMLs &amp; CSV/DATEV-Journal.</div>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="?action=shop_export_accounting_csv&csrf_token=<?php echo urlencode($csrf_token); ?>" class="btn btn-outline" style="padding: 7px 14px; font-size: 0.85rem; text-decoration: none;">⬇ Buchungsjournal (CSV)</a>
                <a href="?action=shop_export_archive_zip&csrf_token=<?php echo urlencode($csrf_token); ?>" class="btn btn-primary" style="padding: 7px 14px; font-size: 0.85rem; text-decoration: none;">📦 Monats-/Jahres-Archiv (.zip)</a>
            </div>
        </div>

        <!-- Belegliste -->
        <div style="background: var(--card-bg, #fff); border: 1px solid var(--border-color); border-radius: 14px; overflow: hidden; margin-bottom: 1.5rem;">
            <table class="table" style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.88rem;">
                <thead style="background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color); color: var(--text-secondary);">
                    <tr>
                        <th style="padding: 10px 14px;">Beleg-Nr. / Datum</th>
                        <th style="padding: 10px 14px;">Bestellung / Kunde</th>
                        <th style="padding: 10px 14px;">Format</th>
                        <th style="padding: 10px 14px;">Brutto (Netto / MwSt)</th>
                        <th style="padding: 10px 14px;">Integrität</th>
                        <th style="padding: 10px 14px; text-align: right;">Aktionen</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($invoices)): ?>
                        <tr><td colspan="6" style="padding: 2rem; text-align: center; color: var(--text-secondary);">Noch keine Rechnungen archiviert. Erstelle eine Rechnung direkt in den Bestellungen.</td></tr>
                    <?php else: ?>
                        <?php foreach ($invoices as $inv): ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 10px 14px;">
                                    <strong><?php echo htmlspecialchars((string)$inv['invoice_number']); ?></strong>
                                    <?php if (($inv['doc_type'] ?? 'invoice') === 'credit_note'): ?><span style="color:#dc2626; font-size:0.75rem; font-weight:700;"> (Storno)</span><?php endif; ?>
                                    <div style="font-size: 0.75rem; color: var(--text-secondary);"><?php echo htmlspecialchars((string)$inv['issued_at']); ?></div>
                                </td>
                                <td style="padding: 10px 14px;">
                                    <div><?php echo htmlspecialchars((string)$inv['buyer_name']); ?></div>
                                    <div style="font-size: 0.75rem; color: var(--text-secondary);"><?php echo htmlspecialchars((string)$inv['order_id']); ?></div>
                                </td>
                                <td style="padding: 10px 14px;"><code><?php echo htmlspecialchars(strtoupper((string)$inv['format'])); ?></code></td>
                                <td style="padding: 10px 14px;">
                                    <strong><?php echo number_format((float)$inv['gross_total'], 2, ',', '.'); ?> <?php echo htmlspecialchars((string)$inv['currency']); ?></strong>
                                    <div style="font-size: 0.74rem; color: var(--text-secondary);">Netto: <?php echo number_format((float)$inv['net_total'], 2, ',', '.'); ?> · MwSt: <?php echo number_format((float)$inv['tax_total'], 2, ',', '.'); ?></div>
                                </td>
                                <td style="padding: 10px 14px; font-family: monospace; font-size: 0.72rem;" title="<?php echo htmlspecialchars((string)$inv['pdf_sha256']); ?>">
                                    SHA256: <?php echo htmlspecialchars(substr((string)$inv['pdf_sha256'], 0, 12)); ?>…
                                </td>
                                <td style="padding: 10px 14px; text-align: right;">
                                    <div style="display:inline-flex; gap:5px; flex-wrap:wrap; justify-content:flex-end;">
                                        <a href="?action=shop_download_invoice_pdf&invoice_id=<?php echo urlencode((string)$inv['id']); ?>&csrf_token=<?php echo urlencode($csrf_token); ?>" class="btn btn-outline" style="padding: 3px 8px; font-size: 0.76rem; text-decoration: none;">⬇ PDF</a>
                                        <?php if (!empty($inv['xml_rel_path'])): ?>
                                            <a href="?action=shop_download_invoice_xml&invoice_id=<?php echo urlencode((string)$inv['id']); ?>&csrf_token=<?php echo urlencode($csrf_token); ?>" class="btn btn-outline" style="padding: 3px 8px; font-size: 0.76rem; text-decoration: none;">⬇ XML</a>
                                        <?php endif; ?>
                                        <form method="POST" action="" style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                            <input type="hidden" name="action" value="shop_send_invoice_email">
                                            <input type="hidden" name="invoice_id" value="<?php echo htmlspecialchars((string)$inv['id']); ?>">
                                            <button type="submit" class="btn btn-outline" style="padding: 3px 8px; font-size: 0.76rem;" title="Per E-Mail senden">✉️</button>
                                        </form>
                                        <?php if (!empty($invCfg['webdav_enabled'])): ?>
                                            <form method="POST" action="" style="display:inline;">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                                <input type="hidden" name="action" value="shop_sync_invoice_webdav">
                                                <input type="hidden" name="invoice_id" value="<?php echo htmlspecialchars((string)$inv['id']); ?>">
                                                <button type="submit" class="btn btn-outline" style="padding: 3px 8px; font-size: 0.76rem;" title="An WebDAV/Nextcloud senden">☁️</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if (($inv['doc_type'] ?? 'invoice') === 'invoice'): ?>
                                            <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Stornorechnung / Gutschrift zu diesem Beleg erstellen?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                                <input type="hidden" name="action" value="shop_create_credit_note">
                                                <input type="hidden" name="invoice_id" value="<?php echo htmlspecialchars((string)$inv['id']); ?>">
                                                <button type="submit" class="btn btn-outline" style="padding: 3px 8px; font-size: 0.76rem; color:#dc2626;" title="Storno erstellen">Storno</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Einstellungen Rechnungen, E-Rechnung & WebDAV -->
        <div style="background: var(--card-bg, #fff); border: 1px solid var(--border-color); border-radius: 14px; padding: 1.5rem;">
            <h4 style="margin-top: 0;">Rechnungseinstellungen (GoBD / § 14 UStG / ZUGFeRD &amp; XRechnung)</h4>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="shop_save_invoice_config">

                <div style="display: flex; gap: 18px; flex-wrap: wrap; margin-bottom: 14px;">
                    <label><input type="checkbox" name="enabled" value="1" <?php echo !empty($invCfg['enabled']) ? 'checked' : ''; ?>> Rechnungsmodul aktivieren</label>
                    <label><input type="checkbox" name="checkout_billing_fields" value="1" <?php echo !empty($invCfg['checkout_billing_fields']) ? 'checked' : ''; ?>> B2B-Rechnungsdaten (Firma, USt-IdNr., Leitweg-ID, abw. Adresse) im Checkout anzeigen</label>
                    <label><input type="checkbox" name="allow_customer_format_choice" value="1" <?php echo !empty($invCfg['allow_customer_format_choice']) ? 'checked' : ''; ?>> Formatwahl im Checkout erlauben</label>
                    <label><input type="checkbox" name="auto_generate_on_order" value="1" <?php echo !empty($invCfg['auto_generate_on_order']) ? 'checked' : ''; ?>> Automatisch bei Bestellung erzeugen</label>
                    <label><input type="checkbox" name="auto_email_customer" value="1" <?php echo !empty($invCfg['auto_email_customer']) ? 'checked' : ''; ?>> Automatisch per E-Mail an Kunden senden</label>
                </div>

                <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px; margin-bottom: 12px;">
                    <div><label>Standardformat</label>
                        <select name="default_format" class="form-control">
                            <option value="zugferd" <?php echo ($invCfg['default_format'] ?? '') === 'zugferd' ? 'selected' : ''; ?>>PDF + ZUGFeRD (EN 16931 / PDF/A-3)</option>
                            <option value="xrechnung" <?php echo ($invCfg['default_format'] ?? '') === 'xrechnung' ? 'selected' : ''; ?>>PDF + XRechnung (EN 16931 CII XML)</option>
                            <option value="pdf" <?php echo ($invCfg['default_format'] ?? '') === 'pdf' ? 'selected' : ''; ?>>Klassisches PDF</option>
                        </select>
                    </div>
                    <div><label>Nummernkreis Rechnung</label><input type="text" name="number_pattern" class="form-control" value="<?php echo htmlspecialchars((string)$invCfg['number_pattern']); ?>"></div>
                    <div><label>Nummernkreis Storno</label><input type="text" name="credit_pattern" class="form-control" value="<?php echo htmlspecialchars((string)$invCfg['credit_pattern']); ?>"></div>
                    <div><label>Buchhaltung BCC E-Mail</label><input type="email" name="accounting_bcc_email" class="form-control" value="<?php echo htmlspecialchars((string)$invCfg['accounting_bcc_email']); ?>" placeholder="archiv@steuerberater.de"></div>
                </div>

                <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px; margin-bottom: 12px;">
                    <div><label>Verkäufer / Firma *</label><input type="text" name="seller_name" class="form-control" value="<?php echo htmlspecialchars((string)$invCfg['seller_name']); ?>"></div>
                    <div><label>Straße &amp; Hausnummer *</label><input type="text" name="seller_street" class="form-control" value="<?php echo htmlspecialchars((string)$invCfg['seller_street']); ?>"></div>
                    <div><label>PLZ *</label><input type="text" name="seller_zip" class="form-control" value="<?php echo htmlspecialchars((string)$invCfg['seller_zip']); ?>"></div>
                    <div><label>Ort *</label><input type="text" name="seller_city" class="form-control" value="<?php echo htmlspecialchars((string)$invCfg['seller_city']); ?>"></div>
                    <div><label>Steuernummer *</label><input type="text" name="seller_tax_number" class="form-control" value="<?php echo htmlspecialchars((string)$invCfg['seller_tax_number']); ?>"></div>
                    <div><label>USt-IdNr.</label><input type="text" name="seller_vat_id" class="form-control" value="<?php echo htmlspecialchars((string)$invCfg['seller_vat_id']); ?>"></div>
                    <div><label>E-Mail (Pflicht für XRechnung) *</label><input type="email" name="seller_email" class="form-control" value="<?php echo htmlspecialchars((string)$invCfg['seller_email']); ?>"></div>
                    <div><label>IBAN</label><input type="text" name="seller_iban" class="form-control" value="<?php echo htmlspecialchars((string)$invCfg['seller_iban']); ?>"></div>
                    <div><label>BIC</label><input type="text" name="seller_bic" class="form-control" value="<?php echo htmlspecialchars((string)$invCfg['seller_bic']); ?>"></div>
                    <div><label>Handelsregister / Hinweis</label><input type="text" name="seller_register" class="form-control" value="<?php echo htmlspecialchars((string)$invCfg['seller_register']); ?>"></div>
                </div>

                <div style="border-top: 1px solid var(--border-color); padding-top: 12px; margin-top: 12px; margin-bottom: 14px;">
                    <label style="display:flex; align-items:center; gap:8px; font-weight:700; margin-bottom:8px;">
                        <input type="checkbox" name="webdav_enabled" value="1" <?php echo !empty($invCfg['webdav_enabled']) ? 'checked' : ''; ?>> Externes Archiv-Ziel (WebDAV / Nextcloud) aktivieren
                    </label>
                    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px;">
                        <input type="url" name="webdav_url" class="form-control" value="<?php echo htmlspecialchars((string)$invCfg['webdav_url']); ?>" placeholder="https://cloud.example.de/remote.php/dav/files/user/Rechnungen">
                        <input type="text" name="webdav_user" class="form-control" value="<?php echo htmlspecialchars((string)$invCfg['webdav_user']); ?>" placeholder="WebDAV Benutzer">
                        <input type="password" name="webdav_password" class="form-control" placeholder="Passwort / App-Token (AES-256)">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="padding: 9px 22px; font-weight: 700;">💾 Rechnungseinstellungen speichern</button>
            </form>
        </div>

    <?php else: ?>
        <?php
        // Action-Hook für Dritt-Plugins, um eigene Subtab-Inhalte im Shop-Admin zu rendern
        if (class_exists('PluginManager')) {
            PluginManager::doAction('shop_render_admin_subtab_' . $activeSubTab, $config, $csrf_token, $products, $orders);
        }
        ?>
    <?php endif; ?>

</div>

<!-- ========================================================================= -->
<!-- MODAL: PRODUKT ANLEGEN / BEARBEITEN                                      -->
<!-- ========================================================================= -->
<div id="shop-product-modal" style="display:none; position:fixed; inset:0; z-index:1050; background:rgba(0,0,0,0.5); backdrop-filter:blur(3px); align-items:center; justify-content:center; padding:1rem; overflow-y:auto;">
    <div style="background:var(--card-bg, #fff); border:1px solid var(--border-color); border-radius:16px; width:100%; max-width:580px; box-shadow:0 15px 40px rgba(0,0,0,0.25); overflow:hidden; margin:auto;">
        
        <div style="display:flex; align-items:center; justify-content:space-between; padding:1.25rem 1.5rem; border-bottom:1px solid var(--border-color); background:rgba(0,0,0,0.02);">
            <h4 id="shop-product-modal-title" style="margin:0; font-size:1.15rem; font-weight:700;">Neues Produkt</h4>
            <button type="button" onclick="closeShopProductModal()" style="background:none; border:none; font-size:24px; cursor:pointer;">&times;</button>
        </div>

        <form method="POST" action="?tab=tab-plugins&plugin_settings=weave-shop&shop_subtab=products#tab-plugins" style="padding:1.5rem;">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" id="shop-prod-action" value="shop_add_product">
            <input type="hidden" name="target_tab" value="tab-plugins">
            <input type="hidden" name="plugin_slug" value="weave-shop">
            <input type="hidden" name="product_id" id="shop-prod-id" value="">

            <div class="grid" style="grid-template-columns: 2fr 1fr; gap:10px; margin-bottom:12px;">
                <div>
                    <label style="font-size:0.82rem; font-weight:600; display:block; margin-bottom:4px;">Titel des Produkts *</label>
                    <input type="text" name="title" id="shop-prod-title" class="form-control" placeholder="z. B. Handgefertigter Weidenkorb" required>
                </div>
                <div>
                    <label style="font-size:0.82rem; font-weight:600; display:block; margin-bottom:4px;">Artikel-Nr. (SKU)</label>
                    <input type="text" name="sku" id="shop-prod-sku" class="form-control" placeholder="ART-01">
                </div>
            </div>

            <div class="grid" style="grid-template-columns: 1fr 1fr; gap:10px; margin-bottom:12px;">
                <div>
                    <label style="font-size:0.82rem; font-weight:600; display:block; margin-bottom:4px;">Kategorie</label>
                    <input type="text" name="category" id="shop-prod-category" class="form-control" placeholder="z. B. Flechtkunst">
                </div>
                <div>
                    <label style="font-size:0.82rem; font-weight:600; display:block; margin-bottom:4px;">Preis in € *</label>
                    <input type="number" step="0.01" name="price" id="shop-prod-price" class="form-control" placeholder="29.90" required>
                </div>
            </div>

            <div class="grid" style="grid-template-columns: 1fr 1fr; gap:10px; margin-bottom:12px;">
                <div>
                    <label style="font-size:0.82rem; font-weight:600; display:block; margin-bottom:4px;">Lagerbestand</label>
                    <input type="number" name="stock" id="shop-prod-stock" class="form-control" value="10">
                </div>
                <div style="display:flex; align-items:center; padding-top:20px;">
                    <label style="display:flex; align-items:center; gap:6px; font-size:0.85rem; font-weight:600; cursor:pointer;">
                        <input type="hidden" name="unlimited" value="0">
                        <input type="checkbox" name="unlimited" id="shop-prod-unlimited" value="1">
                        <span>Digital / Unbegrenzt</span>
                    </label>
                </div>
            </div>

            <div style="margin-bottom:12px;">
                <label style="font-size:0.82rem; font-weight:600; display:block; margin-bottom:4px;">Bild-Pfad (optional)</label>
                <input type="text" name="image" id="shop-prod-image" class="form-control" placeholder="images/uploads/mein_produkt.jpg">
            </div>

            <div style="margin-bottom:16px;">
                <label style="font-size:0.82rem; font-weight:600; display:block; margin-bottom:4px;">Beschreibung</label>
                <textarea name="description" id="shop-prod-desc" class="form-control" rows="3" placeholder="Details zum Produkt..."></textarea>
            </div>

            <?php
            // Action-Hook für Zusatzfelder im Produktmodal (z. B. Download-Datei-URL, Varianten)
            if (class_exists('PluginManager')) {
                PluginManager::doAction('shop_admin_product_modal_fields', $config);
            }
            ?>

            <div style="display:flex; justify-content:space-between; align-items:center;">
                <label style="display:flex; align-items:center; gap:6px; font-size:0.85rem; font-weight:600; cursor:pointer;">
                    <input type="hidden" name="active" value="0">
                    <input type="checkbox" name="active" id="shop-prod-active" value="1" checked>
                    <span>Im Shop sichtbar</span>
                </label>
                <button type="submit" class="btn btn-primary" style="padding:8px 20px; font-weight:700;">
                    Speichern
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: BESTELLUNG ANSEHEN                                                -->
<!-- ========================================================================= -->
<div id="shop-order-modal" style="display:none; position:fixed; inset:0; z-index:1050; background:rgba(0,0,0,0.5); backdrop-filter:blur(3px); align-items:center; justify-content:center; padding:1rem; overflow-y:auto;">
    <div style="background:var(--card-bg, #fff); border:1px solid var(--border-color); border-radius:16px; width:100%; max-width:550px; box-shadow:0 15px 40px rgba(0,0,0,0.25); overflow:hidden; margin:auto;">
        <div style="display:flex; align-items:center; justify-content:space-between; padding:1.25rem 1.5rem; border-bottom:1px solid var(--border-color); background:rgba(0,0,0,0.02);">
            <h4 id="order-modal-title" style="margin:0; font-size:1.15rem; font-weight:700;">Bestelldetails</h4>
            <button type="button" onclick="closeShopOrderModal()" style="background:none; border:none; font-size:24px; cursor:pointer;">&times;</button>
        </div>
        <div id="order-modal-body" style="padding:1.5rem; max-height:70vh; overflow-y:auto; font-size:0.9rem;"></div>
    </div>
</div>

<script>
function openShopProductModal() {
    document.getElementById('shop-product-modal-title').innerText = 'Neues Produkt anlegen';
    document.getElementById('shop-prod-action').value = 'shop_add_product';
    document.getElementById('shop-prod-id').value = '';
    document.getElementById('shop-prod-title').value = '';
    document.getElementById('shop-prod-sku').value = '';
    document.getElementById('shop-prod-category').value = '';
    document.getElementById('shop-prod-price').value = '';
    document.getElementById('shop-prod-stock').value = '10';
    document.getElementById('shop-prod-unlimited').checked = false;
    document.getElementById('shop-prod-image').value = '';
    document.getElementById('shop-prod-desc').value = '';
    document.getElementById('shop-prod-active').checked = true;
    document.getElementById('shop-product-modal').style.display = 'flex';
}

function editShopProduct(p) {
    document.getElementById('shop-product-modal-title').innerText = 'Produkt bearbeiten';
    document.getElementById('shop-prod-action').value = 'shop_edit_product';
    document.getElementById('shop-prod-id').value = p.id;
    document.getElementById('shop-prod-title').value = p.title || '';
    document.getElementById('shop-prod-sku').value = p.sku || '';
    document.getElementById('shop-prod-category').value = p.category || '';
    document.getElementById('shop-prod-price').value = p.price || '';
    document.getElementById('shop-prod-stock').value = p.stock || 0;
    document.getElementById('shop-prod-unlimited').checked = !!p.unlimited;
    document.getElementById('shop-prod-image').value = p.image || '';
    document.getElementById('shop-prod-desc').value = p.description || '';
    document.getElementById('shop-prod-active').checked = !!p.active;
    document.getElementById('shop-product-modal').style.display = 'flex';
}

function closeShopProductModal() {
    document.getElementById('shop-product-modal').style.display = 'none';
}

let currentOrderToPrint = null;

function viewShopOrder(o) {
    currentOrderToPrint = o;
    const titleEl = document.getElementById('order-modal-title');
    const bodyEl = document.getElementById('order-modal-body');
    if (!titleEl || !bodyEl) return;

    titleEl.innerText = 'Bestellung ' + o.order_id;
    const itemsHtml = (o.items || []).map(i => `
        <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
            <span>${i.qty}x ${i.title}</span>
            <strong>${(i.total || (i.price * i.qty)).toFixed(2).replace('.', ',')} €</strong>
        </div>
    `).join('');

    bodyEl.innerHTML = `
        <div style="margin-bottom:1rem; padding-bottom:1rem; border-bottom:1px solid var(--border-color);">
            <div style="font-size:0.8rem; color:var(--text-secondary);">Empfänger:</div>
            <strong>${o.customer?.name || ''}</strong><br>
            ${o.customer?.street || ''}<br>
            ${o.customer?.zip || ''} ${o.customer?.city || ''}<br>
            <span style="color:var(--text-secondary); font-size:0.85rem;">E-Mail: ${o.customer?.email || ''}</span>
        </div>
        <div style="margin-bottom:1rem; padding-bottom:1rem; border-bottom:1px solid var(--border-color);">
            <div style="font-size:0.8rem; color:var(--text-secondary); margin-bottom:6px;">Artikel:</div>
            ${itemsHtml}
        </div>
        <div style="display:flex; justify-content:space-between; font-size:1.15rem; font-weight:800; color:var(--primary);">
            <span>Gesamtsumme:</span>
            <span>${parseFloat(o.total).toFixed(2).replace('.', ',')} €</span>
        </div>
        <div style="margin-top:8px; font-size:0.8rem; color:var(--text-secondary);">
            Zahlungsart: <strong>${(o.payment_method || '').toUpperCase()}</strong> (Ref: ${o.payment_ref || '-'}) &bull; Status: <strong>${o.status || 'pending'}</strong>
        </div>
        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:1.5rem; padding-top:1rem; border-top:1px solid var(--border-color);">
            <button type="button" class="btn btn-outline" onclick="printShopInvoice()" style="display:inline-flex; align-items:center; gap:6px; padding:6px 14px; font-size:0.88rem;">
                <span class="material-icons" style="font-size:18px;">print</span> Rechnung / Beleg drucken
            </button>
            <button type="button" class="btn btn-primary" onclick="closeShopOrderModal()" style="padding:6px 16px; font-size:0.88rem;">Schließen</button>
        </div>
    `;
    document.getElementById('shop-order-modal').style.display = 'flex';
}

function printShopInvoice() {
    if (!currentOrderToPrint) return;
    const o = currentOrderToPrint;
    const printWindow = window.open('', '_blank', 'width=800,height=900');
    if (!printWindow) {
        alert('Popup-Fenster wurde blockiert. Bitte erlaube Popups für den Rechnungsdruck.');
        return;
    }

    const itemsRows = (o.items || []).map((it, idx) => `
        <tr>
            <td style="padding:8px 12px; border-bottom:1px solid #e5e7eb; text-align:center;">${idx + 1}</td>
            <td style="padding:8px 12px; border-bottom:1px solid #e5e7eb;">
                <strong>${it.title || 'Artikel'}</strong>
                ${it.sku ? '<div style="font-size:11px; color:#6b7280;">Art-Nr: ' + it.sku + '</div>' : ''}
            </td>
            <td style="padding:8px 12px; border-bottom:1px solid #e5e7eb; text-align:center;">${it.qty}</td>
            <td style="padding:8px 12px; border-bottom:1px solid #e5e7eb; text-align:right;">${parseFloat(it.price).toFixed(2).replace('.', ',')} €</td>
            <td style="padding:8px 12px; border-bottom:1px solid #e5e7eb; text-align:right; font-weight:600;">${parseFloat(it.total || (it.price * it.qty)).toFixed(2).replace('.', ',')} €</td>
        </tr>
    `).join('');

    const statusBadge = (o.status === 'paid' || o.status === 'completed') ? 'Bezahlt' : (o.status === 'pending' ? 'Zahlung ausstehend' : (o.status || 'Offen'));

    printWindow.document.write(`
        <!DOCTYPE html>
        <html lang="de">
        <head>
            <meta charset="UTF-8">
            <title>Rechnung_${o.order_id}</title>
            <style>
                body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; color: #111827; padding: 40px; margin: 0; font-size: 14px; line-height: 1.5; }
                .invoice-header { display: flex; justify-content: space-between; border-bottom: 2px solid #2e6248; padding-bottom: 20px; margin-bottom: 30px; }
                .shop-name { font-size: 24px; font-weight: 800; color: #2e6248; }
                .inv-title { font-size: 20px; font-weight: 700; text-align: right; }
                .details-grid { display: flex; justify-content: space-between; margin-bottom: 30px; }
                .addr-box { width: 48%; }
                table { width: 100%; border-collapse: collapse; margin-bottom: 25px; }
                th { background: #f3f4f6; color: #374151; padding: 10px 12px; text-align: left; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #e5e7eb; }
                .totals-box { margin-left: auto; width: 300px; margin-bottom: 30px; }
                .totals-row { display: flex; justify-content: space-between; padding: 5px 0; }
                .totals-total { border-top: 2px solid #111827; margin-top: 5px; padding-top: 8px; font-weight: 800; font-size: 16px; color: #2e6248; }
                .footer { border-top: 1px solid #e5e7eb; padding-top: 15px; font-size: 11px; color: #6b7280; text-align: center; margin-top: 40px; }
                @media print {
                    body { padding: 0; }
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="no-print" style="margin-bottom:20px; text-align:right;">
                <button onclick="window.print()" style="padding:8px 16px; background:#2e6248; color:#fff; border:none; border-radius:6px; cursor:pointer; font-weight:700;">Drucken / PDF speichern</button>
            </div>
            <div class="invoice-header">
                <div>
                    <div class="shop-name">WeaveCMS Shop</div>
                    <div style="color:#6b7280; font-size:12px;">Bestell- & Rechnungsbeleg</div>
                </div>
                <div class="inv-title">
                    <div>RECHNUNG</div>
                    <div style="font-size:14px; font-weight:normal; color:#4b5563; margin-top:4px;">Nr. ${o.order_id}</div>
                    <div style="font-size:13px; font-weight:normal; color:#6b7280;">Datum: ${o.created_at || new Date().toLocaleDateString('de-DE')}</div>
                </div>
            </div>

            <div class="details-grid">
                <div class="addr-box">
                    <div style="font-size:11px; text-transform:uppercase; color:#6b7280; font-weight:700; margin-bottom:4px;">Rechnungsempfänger:</div>
                    <strong>${o.customer?.name || ''}</strong><br>
                    ${o.customer?.street || ''}<br>
                    ${o.customer?.zip || ''} ${o.customer?.city || ''}<br>
                    <span style="color:#4b5563;">E-Mail: ${o.customer?.email || ''}</span>
                </div>
                <div class="addr-box" style="text-align:right;">
                    <div style="font-size:11px; text-transform:uppercase; color:#6b7280; font-weight:700; margin-bottom:4px;">Bestelldetails:</div>
                    Zahlungsart: <strong>${(o.payment_method || '').toUpperCase()}</strong><br>
                    Referenz: ${o.payment_ref || '-'}<br>
                    Status: <strong>${statusBadge}</strong>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th style="width:40px; text-align:center;">Pos</th>
                        <th>Artikel</th>
                        <th style="width:60px; text-align:center;">Menge</th>
                        <th style="width:100px; text-align:right;">Einzelpreis</th>
                        <th style="width:100px; text-align:right;">Gesamt</th>
                    </tr>
                </thead>
                <tbody>
                    ${itemsRows}
                </tbody>
            </table>

            <div class="totals-box">
                <div class="totals-row">
                    <span>Zwischensumme:</span>
                    <span>${parseFloat(o.subtotal || 0).toFixed(2).replace('.', ',')} €</span>
                </div>
                <div class="totals-row">
                    <span>Versandkosten:</span>
                    <span>${parseFloat(o.shipping || 0) > 0 ? (parseFloat(o.shipping).toFixed(2).replace('.', ',') + ' €') : 'Kostenlos'}</span>
                </div>
                ${parseFloat(o.tax || 0) > 0 ? `
                <div class="totals-row">
                    <span>Inkl. MwSt.:</span>
                    <span>${parseFloat(o.tax).toFixed(2).replace('.', ',')} €</span>
                </div>
                ` : ''}
                <div class="totals-row totals-total">
                    <span>Gesamtbetrag:</span>
                    <span>${parseFloat(o.total || 0).toFixed(2).replace('.', ',')} €</span>
                </div>
            </div>

            <div class="footer">
                Vielen Dank für Ihren Auftrag! Bei Fragen wenden Sie sich bitte an unseren Support.
            </div>

            <script>
                window.onload = function() { window.print(); };
            <\/script>
        </body>
        </html>
    `);
    printWindow.document.close();
}

function closeShopOrderModal() {
    document.getElementById('shop-order-modal').style.display = 'none';
}
</script>
