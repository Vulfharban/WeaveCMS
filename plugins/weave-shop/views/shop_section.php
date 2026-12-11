<?php
/**
 * ============================================================================
 * WeaveCMS Shop & E-Commerce Plugin – Frontend Shop-Sektion & Produktkatalog
 * ============================================================================
 * @var array $config Plugin-Konfiguration
 * @var array $params Zusätzliche Parameter
 */
require_once dirname(__DIR__) . '/ShopManager.php';
foreach (['InvoiceXmlBuilder.php', 'InvoicePdfBuilder.php', 'InvoiceManager.php'] as $invMod) {
    $invPath = dirname(__DIR__) . '/' . $invMod;
    if (file_exists($invPath)) {
        require_once $invPath;
    }
}

$config = !empty($config) ? $config : (class_exists('PluginManager') ? (PluginManager::getPluginConfig('weave-shop', $GLOBALS['data'] ?? ($data ?? [])) ?: []) : []);
$params = $params ?? [];
$shopTheme = in_array($config['theme_preset'] ?? 'cms', ['cms', 'forest', 'ocean', 'amber', 'midnight'], true) ? $config['theme_preset'] : 'cms';
$shopLayout = in_array($config['layout_style'] ?? 'classic', ['classic', 'compact', 'cards'], true) ? $config['layout_style'] : 'classic';
$showPaymentBadges = !array_key_exists('show_payment_badges', $config) || !empty($config['show_payment_badges']);
$showCategoryFilter = !array_key_exists('show_category_filter', $config) || !empty($config['show_category_filter']);
$invCfg = class_exists('InvoiceManager') ? InvoiceManager::getConfig() : [];
$showBillingFields = !empty($invCfg['enabled']) && !empty($invCfg['checkout_billing_fields']);
$allowFormatChoice = $showBillingFields && !empty($invCfg['allow_customer_format_choice']);
$defInvFormat = (string)($invCfg['default_format'] ?? 'zugferd');

$title = $params['title'] ?? ($config['section_title'] ?? 'Unser Webshop & Produkte');
$subtitle = $params['subtitle'] ?? ($config['section_subtitle'] ?? 'Handgefertigte Unikate, kreative DIY-Sets und Zubehör direkt online bestellen.');
$currency = $config['currency'] ?? 'EUR';
$isSmallBiz = !empty($config['small_business']);

$cc_enabled = !empty($config['payment_credit_card']['enabled']);
$pp_enabled = !empty($config['payment_paypal']['enabled']);
$weroConfig = $config['payment_wero'] ?? [];
$wero_enabled = !empty($weroConfig['enabled']);
$wero_sandbox = !empty($weroConfig['sandbox']);
$wero_iban = trim((string)($weroConfig['iban'] ?? ''));
$wero_bic = trim((string)($weroConfig['bic'] ?? ''));
$wero_merchant = trim((string)($weroConfig['merchant_name'] ?? 'WeaveCMS Shop'));

$btConfig = $config['payment_bank_transfer'] ?? [];
$bt_enabled = !empty($btConfig['enabled']);
$bt_bank = $btConfig['bank_name'] ?? '';
$bt_holder = $btConfig['account_holder'] ?? '';
$bt_iban = $btConfig['iban'] ?? '';
$bt_bic = $btConfig['bic'] ?? '';
$bt_instruction = $btConfig['instruction'] ?? 'Bitte überweise den Gesamtbetrag unter Angabe deiner Bestellnummer als Verwendungszweck.';

$customPayMethods = array_values(array_filter(
    is_array($config['custom_payment_methods'] ?? null) ? $config['custom_payment_methods'] : [],
    fn($m) => is_array($m) && !empty($m['enabled']) && !empty($m['id'])
));

$enabledPayMethods = [];
if ($cc_enabled) $enabledPayMethods[] = 'credit_card';
if ($pp_enabled) $enabledPayMethods[] = 'paypal';
if ($wero_enabled) $enabledPayMethods[] = 'wero';
if ($bt_enabled) $enabledPayMethods[] = 'bank_transfer';
foreach ($customPayMethods as $cm) {
    $enabledPayMethods[] = (string)$cm['id'];
}
$defaultPaymentMethod = $enabledPayMethods[0] ?? '';

$allProducts = ShopManager::getProducts();
$activeProducts = array_filter($allProducts, function($p) {
    return !empty($p['active']);
});

$t = static fn(string $key, string $default, array $params = []): string => function_exists('__')
    ? __($key, $default, null, $params)
    : str_replace(array_map(static fn($k) => '{' . $k . '}', array_keys($params)), array_values($params), $default);

$allLabel = $t('shop.cat_all', 'Alle');
// Kategorien sammeln
$categories = [$allLabel];
foreach ($activeProducts as $p) {
    $cat = trim($p['category'] ?? '');
    if (!empty($cat) && !in_array($cat, $categories, true)) {
        $categories[] = $cat;
    }
}
?>

<div id="shop" class="shop-section-container" data-shop-theme="<?php echo htmlspecialchars($shopTheme); ?>" data-shop-layout="<?php echo htmlspecialchars($shopLayout); ?>" style="margin: 3rem 0; scroll-margin-top: 100px; position: relative;">
    <style>
        .shop-section-container[data-shop-theme="forest"] { --primary: #2e6248; --accent: #4d7c0f; }
        .shop-section-container[data-shop-theme="ocean"] { --primary: #1d4ed8; --accent: #0284c7; }
        .shop-section-container[data-shop-theme="amber"] { --primary: #b45309; --accent: #d97706; }
        .shop-section-container[data-shop-theme="midnight"] {
            --primary: #38bdf8;
            --accent: #818cf8;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --card-bg: #1e293b;
            --bg-card: #1e293b;
            --border-color: rgba(148, 163, 184, 0.25);
            background: #0f172a;
            color: #f1f5f9;
            padding: 2rem;
            border-radius: 18px;
        }
        .shop-section-container[data-shop-layout="compact"] .shop-header { margin-bottom: 1.5rem !important; }
        .shop-section-container[data-shop-layout="cards"] .shop-product-card { border-radius: 18px !important; box-shadow: 0 10px 26px rgba(15, 23, 42, 0.08); }
    </style>
    <!-- Sektions-Kopf -->
    <div class="shop-header" style="text-align: center; max-width: 800px; margin: 0 auto 2.5rem;">
        <div style="display:inline-flex; align-items:center; gap:8px; padding: 6px 16px; border-radius: 20px; background: rgba(46,98,72,0.1); color: var(--primary); font-size: 0.88rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 0.75rem;">
            <span class="material-icons" style="font-size: 18px;">storefront</span>
            <span><?php echo htmlspecialchars($t('shop.badge', 'Online-Shop')); ?></span>
        </div>
        <h2 style="font-size: 2.2rem; margin: 0 0 0.75rem; color: var(--text-primary);"><?php echo htmlspecialchars($title); ?></h2>
        <p style="color: var(--text-secondary); font-size: 1.05rem; line-height: 1.6; margin: 0;">
            <?php echo htmlspecialchars($subtitle); ?>
        </p>

        <!-- Bezahlmethoden-Badges -->
        <?php if ($showPaymentBadges): ?>
        <div style="display: flex; justify-content: center; align-items: center; gap: 14px; margin-top: 1.25rem; flex-wrap: wrap;">
            <span style="font-size: 0.82rem; color: var(--text-secondary); font-weight: 600;"><?php echo htmlspecialchars($t('shop.secure_payment', 'Sichere Bezahlung:')); ?></span>
            <?php if ($cc_enabled): ?>
            <span class="shop-pay-badge" style="display:inline-flex; align-items:center; gap:4px; padding: 4px 10px; border-radius: 6px; background: rgba(0,0,0,0.04); font-size: 0.8rem; font-weight: 600;">
                <?php echo htmlspecialchars($t('shop.pay_credit_card', '💳 Kreditkarte (Visa, Mastercard)')); ?>
            </span>
            <?php endif; ?>
            <?php if ($pp_enabled): ?>
            <span class="shop-pay-badge" style="display:inline-flex; align-items:center; gap:4px; padding: 4px 10px; border-radius: 6px; background: rgba(0,0,0,0.04); font-size: 0.8rem; font-weight: 600;">
                🅿️ PayPal
            </span>
            <?php endif; ?>
            <?php if ($wero_enabled): ?>
            <span class="shop-pay-badge" style="display:inline-flex; align-items:center; gap:4px; padding: 4px 10px; border-radius: 6px; background: rgba(30,58,138,0.1); color: #1e3a8a; font-size: 0.8rem; font-weight: 700;">
                🇪🇺 WERO (European Instant Payment)
            </span>
            <?php endif; ?>
            <?php if (!empty($bt_enabled)): ?>
            <span class="shop-pay-badge" style="display:inline-flex; align-items:center; gap:4px; padding: 4px 10px; border-radius: 6px; background: rgba(0,0,0,0.04); font-size: 0.8rem; font-weight: 600;">
                <?php echo htmlspecialchars($t('shop.pay_bank_transfer', '🏦 Vorkasse / Überweisung')); ?>
            </span>
            <?php endif; ?>
            <?php foreach ($customPayMethods as $cm): ?>
            <span class="shop-pay-badge" style="display:inline-flex; align-items:center; gap:4px; padding: 4px 10px; border-radius: 6px; background: rgba(0,0,0,0.04); font-size: 0.8rem; font-weight: 600;">
                <?php echo htmlspecialchars((string)($cm['icon'] ?? '💠') . ' ' . (string)($cm['title'] ?? '')); ?>
            </span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Shop-Kundenaktionen: Merkzettel, Bestellverfolgung, Kundenkonto & Warenkorb -->
        <div style="display:flex; justify-content:center; gap:10px; margin-top:1.25rem; flex-wrap:wrap;">
            <button type="button" onclick="openShopWishlistModal()" class="btn btn-outline" style="padding:7px 14px; font-size:0.86rem; display:inline-flex; align-items:center; gap:6px; border-radius:999px;">
                <span>🤍</span>
                <span><?php echo htmlspecialchars($t('shop.wishlist_btn', 'Beobachtungsliste')); ?> (<span id="shop-wishlist-count-badge">0</span>)</span>
            </button>
            <button type="button" onclick="openShopTrackModal()" class="btn btn-outline" style="padding:7px 14px; font-size:0.86rem; display:inline-flex; align-items:center; gap:6px; border-radius:999px;">
                <span class="material-icons" style="font-size:17px;">local_shipping</span>
                <span><?php echo htmlspecialchars($t('shop.track_btn', 'Bestellung verfolgen')); ?></span>
            </button>
            <button type="button" onclick="openShopAccountModal()" class="btn btn-outline" style="padding:7px 14px; font-size:0.86rem; display:inline-flex; align-items:center; gap:6px; border-radius:999px;">
                <span class="material-icons" style="font-size:17px;">account_circle</span>
                <span id="shop-account-btn-label"><?php echo htmlspecialchars($t('shop.account_btn', 'Mein Konto / Anmelden')); ?></span>
            </button>
            <button type="button" onclick="toggleShopCartDrawer()" class="btn btn-primary" style="padding:7px 14px; font-size:0.86rem; display:inline-flex; align-items:center; gap:6px; border-radius:999px;">
                <span class="material-icons" style="font-size:17px;">shopping_cart</span>
                <span><?php echo htmlspecialchars($t('shop.cart_btn', 'Warenkorb')); ?></span>
            </button>
        </div>

        <!-- Kategorie-Filter -->
        <?php if ($showCategoryFilter && count($categories) > 2): ?>
            <div class="shop-filter-bar" style="display: flex; justify-content: center; gap: 8px; margin-top: 2rem; flex-wrap: wrap;">
                <?php foreach ($categories as $cat): ?>
                    <button type="button" class="shop-cat-btn <?php echo $cat === $allLabel ? 'active' : ''; ?>" 
                            onclick="filterShopCategory('<?php echo htmlspecialchars($cat); ?>', this)"
                            style="padding: 7px 18px; border-radius: 20px; border: 1px solid var(--border-color); background: <?php echo $cat === $allLabel ? 'var(--primary)' : 'var(--card-bg, #fff)'; ?>; color: <?php echo $cat === $allLabel ? '#fff' : 'var(--text-primary)'; ?>; font-weight: 600; font-size: 0.88rem; cursor: pointer; transition: all 0.2s ease;">
                        <?php echo htmlspecialchars($cat); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Produkt-Grid -->
    <?php if (empty($activeProducts)): ?>
        <div style="text-align: center; padding: 3rem 1rem; background: rgba(0,0,0,0.02); border: 2px dashed var(--border-color); border-radius: 16px; max-width: 500px; margin: 0 auto;">
            <span class="material-icons" style="font-size: 48px; color: var(--text-secondary); margin-bottom: 0.5rem;">production_quantity_limits</span>
            <h4 style="margin: 0 0 0.5rem; font-size: 1.15rem;"><?php echo htmlspecialchars($t('shop.empty_title', 'Aktuell keine Produkte verfügbar')); ?></h4>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin: 0;"><?php echo htmlspecialchars($t('shop.empty_sub', 'Schau bald wieder vorbei!')); ?></p>
        </div>
    <?php else: ?>
        <div class="shop-products-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1.75rem;">
            <?php foreach ($activeProducts as $p): 
                $inStock = !empty($p['unlimited']) || ($p['stock'] ?? 0) > 0;
                $stockCount = (int)($p['stock'] ?? 0);
            ?>
                <div class="shop-product-card" data-category="<?php echo htmlspecialchars($p['category'] ?? 'Allgemein'); ?>" 
                     style="background: var(--card-bg, #fff); border: 1px solid var(--border-color); border-radius: 16px; overflow: hidden; display: flex; flex-direction: column; transition: transform 0.2s ease, box-shadow 0.2s ease; box-shadow: 0 4px 15px rgba(0,0,0,0.03);">
                    
                    <!-- Produktbild / Vorschau -->
                    <div style="position: relative; width: 100%; height: 210px; background: rgba(0,0,0,0.03); overflow: hidden; display: flex; align-items: center; justify-content: center;">
                        <?php if (!empty($p['image']) && file_exists(dirname(__DIR__, 2) . '/' . ltrim($p['image'], '/'))): ?>
                            <img src="<?php echo htmlspecialchars($p['image']); ?>" alt="<?php echo htmlspecialchars($p['title']); ?>" 
                                 style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s ease;">
                        <?php else: ?>
                            <div style="display: flex; flex-direction: column; align-items: center; color: var(--text-secondary); opacity: 0.6;">
                                <span class="material-icons" style="font-size: 48px;">category</span>
                                <span style="font-size: 0.75rem; font-weight: 600; margin-top: 4px;"><?php echo htmlspecialchars($p['sku']); ?></span>
                            </div>
                        <?php endif; ?>

                        <!-- Kategorie-Tag -->
                        <span style="position: absolute; top: 12px; left: 12px; background: rgba(0,0,0,0.65); backdrop-filter: blur(4px); color: #fff; padding: 3px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 600;">
                            <?php echo htmlspecialchars($p['category'] ?? 'Allgemein'); ?>
                        </span>

                        <!-- Lager-Status -->
                        <?php if (!$inStock): ?>
                            <span style="position: absolute; top: 12px; right: 12px; background: #ef4444; color: #fff; padding: 3px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 700;">
                                <?php echo htmlspecialchars($t('shop.sold_out', 'Ausverkauft')); ?>
                            </span>
                        <?php elseif (!empty($p['unlimited'])): ?>
                            <span style="position: absolute; top: 12px; right: 12px; background: #3b82f6; color: #fff; padding: 3px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 700;">
                                <?php echo htmlspecialchars($t('shop.in_stock', 'Sofort verfügbar')); ?>
                            </span>
                        <?php elseif ($stockCount <= 3): ?>
                            <span style="position: absolute; top: 12px; right: 12px; background: #f59e0b; color: #fff; padding: 3px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 700;">
                                <?php echo htmlspecialchars($t('shop.only_left', 'Nur noch {count} Stück', ['count' => $stockCount])); ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Produkt-Details -->
                    <div style="padding: 1.25rem; display: flex; flex-direction: column; flex-grow: 1;">
                        <h3 style="font-size: 1.15rem; margin: 0 0 6px; font-weight: 700; color: var(--text-primary); line-height: 1.35;">
                            <?php echo htmlspecialchars($p['title']); ?>
                        </h3>
                        <p style="font-size: 0.88rem; color: var(--text-secondary); line-height: 1.5; margin: 0 0 1rem; flex-grow: 1;">
                            <?php echo nl2br(htmlspecialchars($p['description'])); ?>
                        </p>

                        <!-- Preis & Kaufen-Aktion -->
                        <div style="display: flex; align-items: flex-end; justify-content: space-between; gap: 10px; border-top: 1px solid var(--border-color); padding-top: 1rem; margin-top: auto;">
                            <div>
                                <div style="font-size: 1.35rem; font-weight: 800; color: var(--text-primary);">
                                    <?php echo number_format($p['price'], 2, ',', '.'); ?> €
                                </div>
                                <div style="font-size: 0.75rem; color: var(--text-secondary);">
                                    <?php if ($isSmallBiz): ?>
                                        <?php echo htmlspecialchars($t('shop.tax_exempt', 'Gem. § 19 UStG steuerfrei')); ?>
                                    <?php else: ?>
                                        <?php echo htmlspecialchars($t('shop.tax_incl', 'inkl. {rate} % MwSt.', ['rate' => (int)($p['tax_rate'] ?? 19)])); ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div style="display:flex; align-items:center; gap:6px;">
                                <button type="button"
                                        class="btn btn-outline shop-wishlist-btn"
                                        data-wishlist-id="<?php echo htmlspecialchars($p['id']); ?>"
                                        onclick="shopToggleWishlist('<?php echo htmlspecialchars($p['id']); ?>')"
                                        title="<?php echo htmlspecialchars($t('shop.wishlist_add_tip', 'Auf Beobachtungsliste setzen')); ?>"
                                        style="padding: 8px 10px; border-radius: 10px; font-size: 0.95rem; line-height: 1;">
                                    🤍
                                </button>
                                <button type="button" 
                                        class="btn btn-primary shop-add-cart-btn" 
                                        <?php echo !$inStock ? 'disabled' : ''; ?>
                                        onclick="shopAddToCart('<?php echo htmlspecialchars($p['id']); ?>', '<?php echo htmlspecialchars(addslashes($p['title'])); ?>', <?php echo (float)$p['price']; ?>, this)"
                                        style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; font-size: 0.9rem; font-weight: 700; border-radius: 10px; <?php echo !$inStock ? 'opacity: 0.5; cursor: not-allowed;' : ''; ?>">
                                    <span class="material-icons" style="font-size: 18px;">add_shopping_cart</span>
                                    <span><?php echo htmlspecialchars($inStock ? $t('shop.buy_btn', 'Kaufen') : $t('shop.sold_btn', 'Weg')); ?></span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- ========================================================================= -->
<!-- SCHWEBENDER WARENKORB-BUTTON (FLOATING CART TRIGGER)                     -->
<!-- ========================================================================= -->
<div id="shop-cart-floating" onclick="toggleShopCartDrawer()" style="position: fixed; bottom: 28px; right: 28px; z-index: 998; cursor: pointer; transition: transform 0.2s ease;">
    <div style="width: 58px; height: 58px; border-radius: 50%; background: var(--primary); color: #fff; box-shadow: 0 10px 25px rgba(0,0,0,0.25); display: flex; align-items: center; justify-content: center; position: relative;">
        <span class="material-icons" style="font-size: 26px;">shopping_cart</span>
        <span id="shop-cart-count-badge" style="position: absolute; top: -4px; right: -4px; background: #ef4444; color: #fff; font-size: 0.72rem; font-weight: 800; min-width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 2px solid #fff; box-shadow: 0 2px 6px rgba(0,0,0,0.2);">
            0
        </span>
    </div>
</div>

<!-- ========================================================================= -->
<!-- WARENKORB SLIDE-OUT DRAWER                                               -->
<!-- ========================================================================= -->
<div id="shop-cart-backdrop" onclick="toggleShopCartDrawer()" style="display:none; position: fixed; inset: 0; background: rgba(0,0,0,0.45); backdrop-filter: blur(3px); z-index: 1000;"></div>

<div id="shop-cart-drawer" style="position: fixed; top: 0; right: -420px; width: 100%; max-width: 400px; height: 100%; background: var(--card-bg, #fff); z-index: 1001; box-shadow: -10px 0 35px rgba(0,0,0,0.2); transition: right 0.3s cubic-bezier(0.16, 1, 0.3, 1); display: flex; flex-direction: column;">
    <!-- Drawer Header -->
    <div style="display: flex; align-items: center; justify-content: space-between; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); background: rgba(0,0,0,0.015);">
        <div style="display: flex; align-items: center; gap: 8px;">
            <span class="material-icons" style="color: var(--primary); font-size: 24px;">shopping_bag</span>
            <h3 style="margin: 0; font-size: 1.2rem; font-weight: 700; color: var(--text-primary);"><?php echo htmlspecialchars($t('shop.cart_title', 'Dein Warenkorb')); ?></h3>
        </div>
        <button type="button" onclick="toggleShopCartDrawer()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: var(--text-secondary); padding: 4px; border-radius: 6px;">
            &times;
        </button>
    </div>

    <!-- Drawer Body / Artikel-Liste -->
    <div id="shop-cart-items-container" style="flex-grow: 1; overflow-y: auto; padding: 1.25rem 1.5rem;">
        <div id="shop-cart-empty-msg" style="text-align: center; padding: 4rem 1rem; color: var(--text-secondary);">
            <span class="material-icons" style="font-size: 52px; opacity: 0.4; margin-bottom: 0.5rem;">remove_shopping_cart</span>
            <p style="margin: 0; font-size: 0.95rem;"><?php echo htmlspecialchars($t('shop.cart_empty', 'Dein Warenkorb ist noch leer.')); ?></p>
        </div>
        <div id="shop-cart-items-list"></div>
        <?php
        if (class_exists('PluginManager')) {
            PluginManager::doAction('shop_cart_after_items', $config);
        }
        ?>
    </div>

    <!-- Drawer Footer / Summen & Checkout-Button -->
    <div style="padding: 1.25rem 1.5rem; border-top: 1px solid var(--border-color); background: rgba(0,0,0,0.015);">
        <div style="display: flex; justify-content: space-between; font-size: 0.9rem; color: var(--text-secondary); margin-bottom: 6px;">
            <span>Zwischensumme:</span>
            <span id="shop-cart-subtotal" style="font-weight: 600; color: var(--text-primary);">0,00 €</span>
        </div>
        <div style="display: flex; justify-content: space-between; font-size: 0.9rem; color: var(--text-secondary); margin-bottom: 8px;">
            <span>Versandkosten:</span>
            <span id="shop-cart-shipping" style="font-weight: 600; color: var(--text-primary);">0,00 €</span>
        </div>
        <?php
        if (class_exists('PluginManager')) {
            PluginManager::doAction('shop_cart_summary_rows', $config);
        }
        ?>
        <div style="display: flex; justify-content: space-between; font-size: 1.2rem; font-weight: 800; color: var(--text-primary); border-top: 1px dashed var(--border-color); padding-top: 8px; margin-bottom: 1.25rem;">
            <span><?php echo htmlspecialchars($t('shop.cart_total', 'Gesamtbetrag')); ?>:</span>
            <span id="shop-cart-total" style="color: var(--primary);">0,00 €</span>
        </div>

        <button type="button" id="shop-checkout-btn" onclick="openShopCheckout()" class="btn btn-primary" style="width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px; padding: 12px; font-size: 1rem; font-weight: 700; border-radius: 10px;">
            <span class="material-icons">lock</span>
            <span><?php echo htmlspecialchars($t('shop.checkout_btn', 'Sicher zur Kasse gehen')); ?></span>
        </button>
    </div>
</div>

<!-- ========================================================================= -->
<!-- CHECKOUT & BEZAHL-MODAL (Kreditkarte, PayPal, WERO)                      -->
<!-- ========================================================================= -->
<div id="shop-checkout-modal" style="display:none; position: fixed; inset: 0; z-index: 1050; background: rgba(0,0,0,0.6); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 1rem; overflow-y: auto;">
    <div style="background: var(--card-bg, #fff); border: 1px solid var(--border-color); border-radius: 18px; width: 100%; max-width: 620px; box-shadow: 0 20px 50px rgba(0,0,0,0.3); overflow: hidden; margin: auto; animation: modalFadeIn 0.25s ease;">
        
        <!-- Modal Header -->
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 1.25rem 1.75rem; border-bottom: 1px solid var(--border-color); background: rgba(0,0,0,0.02);">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span class="material-icons" style="color: var(--primary); font-size: 26px;">verified_user</span>
                <div>
                    <h3 style="margin:0; font-size: 1.25rem; font-weight: 700;">Sichere WeaveCMS Kasse</h3>
                    <div style="font-size: 0.8rem; color: var(--text-secondary);">SSL-verschlüsselte Bestellung & Zahlung</div>
                </div>
            </div>
            <button type="button" onclick="closeShopCheckout()" style="background:none; border:none; font-size: 26px; cursor: pointer; color: var(--text-secondary);">&times;</button>
        </div>

        <!-- Modal Body (Schritte) -->
        <div id="shop-checkout-body" style="padding: 1.75rem; max-height: 75vh; overflow-y: auto;">
            
            <!-- Schritt 1: Adresse & Kundendaten -->
            <div id="checkout-step-1">
                <div style="font-weight: 700; font-size: 1rem; margin-bottom: 1rem; display: flex; align-items: center; gap: 8px;">
                    <span style="width: 24px; height: 24px; border-radius: 50%; background: var(--primary); color: #fff; font-size: 0.8rem; display: inline-flex; align-items: center; justify-content: center;">1</span>
                    <span>Rechnungs- & Lieferadresse</span>
                </div>

                <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                    <div>
                        <label style="font-size: 0.82rem; font-weight: 600; display: block; margin-bottom: 4px;">Vollständiger Name *</label>
                        <input type="text" id="cust_name" class="form-control" placeholder="Max Mustermann" required>
                    </div>
                    <div>
                        <label style="font-size: 0.82rem; font-weight: 600; display: block; margin-bottom: 4px;">E-Mail-Adresse *</label>
                        <input type="email" id="cust_email" class="form-control" placeholder="max@beispiel.de" required>
                    </div>
                </div>

                <div style="margin-bottom: 10px;">
                    <label style="font-size: 0.82rem; font-weight: 600; display: block; margin-bottom: 4px;">Straße & Hausnummer *</label>
                    <input type="text" id="cust_street" class="form-control" placeholder="Musterstraße 12" required>
                </div>

                <div class="grid" style="grid-template-columns: 120px 1fr; gap: 10px; margin-bottom: 1.25rem;">
                    <div>
                        <label style="font-size: 0.82rem; font-weight: 600; display: block; margin-bottom: 4px;">PLZ *</label>
                        <input type="text" id="cust_zip" class="form-control" placeholder="12345" required>
                    </div>
                    <div>
                        <label style="font-size: 0.82rem; font-weight: 600; display: block; margin-bottom: 4px;">Stadt *</label>
                        <input type="text" id="cust_city" class="form-control" placeholder="Musterstadt" required>
                    </div>
                </div>

                <?php if ($showBillingFields): ?>
                <div style="background: rgba(0,0,0,0.02); border: 1px solid var(--border-color); border-radius: 12px; padding: 12px 14px; margin-bottom: 1.25rem;">
                    <div style="font-size: 0.84rem; font-weight: 700; margin-bottom: 8px; color: var(--text-primary);">Optionale Rechnungsdaten (B2B / Behörden)</div>
                    <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 8px;">
                        <input type="text" id="cust_company" class="form-control" placeholder="Firma / Organisation (optional)">
                        <input type="text" id="cust_vat_id" class="form-control" placeholder="USt-IdNr. (z. B. DE123456789)">
                    </div>
                    <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 8px;">
                        <input type="text" id="cust_leitweg_id" class="form-control" placeholder="Leitweg-ID (für XRechnung / B2G)">
                        <?php if ($allowFormatChoice): ?>
                            <select id="cust_invoice_format" class="form-control">
                                <option value="zugferd" <?php echo $defInvFormat === 'zugferd' ? 'selected' : ''; ?>>Rechnung: PDF + ZUGFeRD (EN 16931)</option>
                                <option value="xrechnung" <?php echo $defInvFormat === 'xrechnung' ? 'selected' : ''; ?>>Rechnung: PDF + XRechnung (XML)</option>
                                <option value="pdf" <?php echo $defInvFormat === 'pdf' ? 'selected' : ''; ?>>Rechnung: Klassisches PDF</option>
                            </select>
                        <?php else: ?>
                            <input type="hidden" id="cust_invoice_format" value="<?php echo htmlspecialchars($defInvFormat); ?>">
                        <?php endif; ?>
                    </div>
                    <label style="display:flex; align-items:center; gap:6px; font-size:0.82rem; font-weight:600; cursor:pointer;">
                        <input type="checkbox" id="cust_diff_billing" onchange="document.getElementById('shop-billing-extra').style.display = this.checked ? 'grid' : 'none';">
                        <span>Abweichende Rechnungsadresse angeben</span>
                    </label>
                    <div id="shop-billing-extra" class="grid" style="display:none; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 8px;">
                        <input type="text" id="cust_billing_name" class="form-control" placeholder="Rechnungsempfänger Name">
                        <input type="text" id="cust_billing_street" class="form-control" placeholder="Rechnung Straße &amp; Nr.">
                        <input type="text" id="cust_billing_zip" class="form-control" placeholder="Rechnung PLZ">
                        <input type="text" id="cust_billing_city" class="form-control" placeholder="Rechnung Stadt">
                    </div>
                </div>
                <?php endif; ?>

                <!-- Optional: Konto beim Bestellvorgang anlegen (für Gäste) -->
                <div id="checkout-create-account-box" style="background: rgba(46,98,72,0.04); border: 1px solid rgba(46,98,72,0.22); border-radius: 12px; padding: 12px 14px; margin-bottom: 1.25rem;">
                    <label style="display:flex; align-items:center; gap:8px; font-size:0.86rem; font-weight:700; cursor:pointer;">
                        <input type="checkbox" id="cust_create_account" onchange="document.getElementById('cust_account_pw_wrap').style.display = this.checked ? 'block' : 'none';">
                        <span><?php echo htmlspecialchars($t('shop.checkout_create_account', 'Beim Bestellen direkt ein Kundenkonto anlegen (für Bestellhistorie & Merkzettel)')); ?></span>
                    </label>
                    <div id="cust_account_pw_wrap" style="display:none; margin-top:8px;">
                        <input type="password" id="cust_account_password" class="form-control" placeholder="<?php echo htmlspecialchars($t('shop.checkout_account_pw_ph', 'Passwort für dein Konto (mind. 8 Zeichen)')); ?>">
                    </div>
                </div>

                <!-- Schritt 2: Zahlungsart wählen -->
                <div style="font-weight: 700; font-size: 1rem; margin-bottom: 1rem; display: flex; align-items: center; gap: 8px;">
                    <span style="width: 24px; height: 24px; border-radius: 50%; background: var(--primary); color: #fff; font-size: 0.8rem; display: inline-flex; align-items: center; justify-content: center;">2</span>
                    <span>Zahlungsmethode auswählen</span>
                </div>

                <?php if (empty($enabledPayMethods)): ?>
                    <div style="padding: 14px; border-radius: 10px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 0.88rem; margin-bottom: 1.25rem;">
                        Aktuell ist im Shop keine Zahlungsmethode aktiviert. Bitte kontaktiere den Shop-Betreiber.
                    </div>
                <?php else: ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px; margin-bottom: 1.25rem;">
                    <?php if ($cc_enabled): $isDef = ($defaultPaymentMethod === 'credit_card'); ?>
                    <!-- Kreditkarte -->
                    <label class="shop-method-card" id="label-pay-cc" style="border: <?= $isDef ? '2px solid var(--primary)' : '1px solid var(--border-color)' ?>; border-radius: 12px; padding: 12px 10px; text-align: center; cursor: pointer; background: <?= $isDef ? 'rgba(46,98,72,0.06)' : 'var(--card-bg, #fff)' ?>; transition: all 0.2s ease;">
                        <input type="radio" name="pay_method" value="credit_card" <?= $isDef ? 'checked' : '' ?> onchange="selectPaymentMethod('credit_card')" style="display:none;">
                        <div style="font-size: 22px; margin-bottom: 4px;">💳</div>
                        <div style="font-weight: 700; font-size: 0.88rem;">Kreditkarte</div>
                        <div style="font-size: 0.72rem; color: var(--text-secondary); margin-top: 2px;">Visa, Mastercard</div>
                    </label>
                    <?php endif; ?>

                    <?php if ($pp_enabled): $isDef = ($defaultPaymentMethod === 'paypal'); ?>
                    <!-- PayPal -->
                    <label class="shop-method-card" id="label-pay-pp" style="border: <?= $isDef ? '2px solid var(--primary)' : '1px solid var(--border-color)' ?>; border-radius: 12px; padding: 12px 10px; text-align: center; cursor: pointer; background: <?= $isDef ? 'rgba(46,98,72,0.06)' : 'var(--card-bg, #fff)' ?>; transition: all 0.2s ease;">
                        <input type="radio" name="pay_method" value="paypal" <?= $isDef ? 'checked' : '' ?> onchange="selectPaymentMethod('paypal')" style="display:none;">
                        <div style="font-size: 22px; margin-bottom: 4px;">🅿️</div>
                        <div style="font-weight: 700; font-size: 0.88rem;">PayPal</div>
                        <div style="font-size: 0.72rem; color: var(--text-secondary); margin-top: 2px;">Express & Käuferschutz</div>
                    </label>
                    <?php endif; ?>

                    <?php if ($wero_enabled): $isDef = ($defaultPaymentMethod === 'wero'); ?>
                    <!-- WERO -->
                    <label class="shop-method-card" id="label-pay-wero" style="border: <?= $isDef ? '2px solid var(--primary)' : '1px solid var(--border-color)' ?>; border-radius: 12px; padding: 12px 10px; text-align: center; cursor: pointer; background: <?= $isDef ? 'rgba(46,98,72,0.06)' : 'var(--card-bg, #fff)' ?>; transition: all 0.2s ease;">
                        <input type="radio" name="pay_method" value="wero" <?= $isDef ? 'checked' : '' ?> onchange="selectPaymentMethod('wero')" style="display:none;">
                        <div style="font-size: 22px; margin-bottom: 4px;">🇪🇺</div>
                        <div style="font-weight: 700; font-size: 0.88rem; color: #1e3a8a;">WERO</div>
                        <div style="font-size: 0.72rem; color: var(--text-secondary); margin-top: 2px;">Bank-Sofortzahlung</div>
                    </label>
                    <?php endif; ?>

                    <?php if ($bt_enabled): $isDef = ($defaultPaymentMethod === 'bank_transfer'); ?>
                    <!-- Vorkasse / Überweisung -->
                    <label class="shop-method-card" id="label-pay-bt" data-pay-method="bank_transfer" style="border: <?= $isDef ? '2px solid var(--primary)' : '1px solid var(--border-color)' ?>; border-radius: 12px; padding: 12px 10px; text-align: center; cursor: pointer; background: <?= $isDef ? 'rgba(46,98,72,0.06)' : 'var(--card-bg, #fff)' ?>; transition: all 0.2s ease;">
                        <input type="radio" name="pay_method" value="bank_transfer" <?= $isDef ? 'checked' : '' ?> onchange="selectPaymentMethod('bank_transfer')" style="display:none;">
                        <div style="font-size: 22px; margin-bottom: 4px;">🏦</div>
                        <div style="font-weight: 700; font-size: 0.88rem;">Vorkasse</div>
                        <div style="font-size: 0.72rem; color: var(--text-secondary); margin-top: 2px;">Banküberweisung</div>
                    </label>
                    <?php endif; ?>

                    <?php foreach ($customPayMethods as $cm):
                        $cmId = (string)$cm['id'];
                        $isDef = ($defaultPaymentMethod === $cmId);
                    ?>
                    <label class="shop-method-card" id="label-pay-<?php echo htmlspecialchars($cmId); ?>" data-pay-method="<?php echo htmlspecialchars($cmId); ?>" style="border: <?= $isDef ? '2px solid var(--primary)' : '1px solid var(--border-color)' ?>; border-radius: 12px; padding: 12px 10px; text-align: center; cursor: pointer; background: <?= $isDef ? 'rgba(46,98,72,0.06)' : 'var(--card-bg, #fff)' ?>; transition: all 0.2s ease;">
                        <input type="radio" name="pay_method" value="<?php echo htmlspecialchars($cmId); ?>" <?= $isDef ? 'checked' : '' ?> onchange="selectPaymentMethod('<?php echo htmlspecialchars($cmId); ?>')" style="display:none;">
                        <div style="font-size: 22px; margin-bottom: 4px;"><?php echo htmlspecialchars((string)($cm['icon'] ?? '💠')); ?></div>
                        <div style="font-weight: 700; font-size: 0.88rem;"><?php echo htmlspecialchars((string)($cm['title'] ?? '')); ?></div>
                        <?php if (!empty($cm['subtitle'])): ?>
                            <div style="font-size: 0.72rem; color: var(--text-secondary); margin-top: 2px;"><?php echo htmlspecialchars((string)$cm['subtitle']); ?></div>
                        <?php endif; ?>
                    </label>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Zahlungsdetails-Formulare -->
                
                <!-- 1. Kreditkarten-Formular -->
                <div id="pay-fields-credit_card" style="display:<?= $defaultPaymentMethod === 'credit_card' ? 'block' : 'none' ?>; background: rgba(0,0,0,0.02); border: 1px solid var(--border-color); border-radius: 12px; padding: 1.25rem; margin-bottom: 1.25rem;">
                    <div style="font-size: 0.85rem; font-weight: 700; margin-bottom: 8px;">Kartendaten eingeben:</div>
                    <div style="margin-bottom: 8px;">
                        <input type="text" id="cc_holder" class="form-control" placeholder="Karteninhaber (z. B. Max Mustermann)">
                    </div>
                    <div style="margin-bottom: 8px;">
                        <input type="text" id="cc_number" class="form-control" placeholder="Kartennummer (z. B. 4532 0000 0000 0000)" maxlength="19">
                    </div>
                    <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 8px;">
                        <div style="display: flex; gap: 4px;">
                            <input type="number" id="cc_month" class="form-control" placeholder="MM" min="1" max="12" style="text-align:center;">
                            <input type="number" id="cc_year" class="form-control" placeholder="YY" min="25" max="40" style="text-align:center;">
                        </div>
                        <div>
                            <input type="password" id="cc_cvc" class="form-control" placeholder="CVC / Prüfziffer" maxlength="4" style="text-align:center;">
                        </div>
                    </div>
                </div>

                <!-- 2. PayPal Info -->
                <div id="pay-fields-paypal" style="display:<?= $defaultPaymentMethod === 'paypal' ? 'block' : 'none' ?>; background: rgba(0,112,186,0.06); border: 1px solid rgba(0,112,186,0.2); border-radius: 12px; padding: 1.25rem; margin-bottom: 1.25rem; text-align: center;">
                    <div style="font-size: 28px; margin-bottom: 6px;">🅿️</div>
                    <div style="font-weight: 700; color: #0070ba; margin-bottom: 4px;">PayPal Express Checkout</div>
                    <p style="font-size: 0.85rem; color: var(--text-secondary); margin: 0;">
                        Nach Klick auf „Zahlungspflichtig bestellen“ wird deine Zahlung sicher über PayPal abgewickelt und direkt autorisiert.
                    </p>
                </div>

                <!-- 3. WERO European Instant Payment Info -->
                <div id="pay-fields-wero" style="display:<?= $defaultPaymentMethod === 'wero' ? 'block' : 'none' ?>; background: rgba(30,58,138,0.06); border: 1px solid rgba(30,58,138,0.25); border-radius: 12px; padding: 1.25rem; margin-bottom: 1.25rem; text-align: center;">
                    <div style="font-size: 28px; margin-bottom: 6px;">🇪🇺</div>
                    <div style="font-weight: 800; color: #1e3a8a; margin-bottom: 4px;">WERO – Das neue europäische Zahlverfahren</div>
                    <p style="font-size: 0.85rem; color: var(--text-secondary); margin: 0 0 10px;">
                        Direkte Konto-zu-Konto Sofortzahlung deiner europäischen Bank (Sparkassen, Volksbanken, Deutsche Bank, BNP, uvm.) per QR-Code oder Banking-App.
                    </p>
                    <div style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 20px; background: #fff; border: 1px solid #1e3a8a; color: #1e3a8a; font-size: 0.78rem; font-weight: 700;">
                        <span class="material-icons" style="font-size: 16px;">qr_code_2</span> Instant Payment in Sekunden
                    </div>
                </div>

                <!-- 4. Vorkasse Banküberweisung Info -->
                <div id="pay-fields-bank_transfer" class="shop-pay-fields" style="display:<?= $defaultPaymentMethod === 'bank_transfer' ? 'block' : 'none' ?>; background: rgba(46,98,72,0.05); border: 1px solid rgba(46,98,72,0.25); border-radius: 12px; padding: 1.25rem; margin-bottom: 1.25rem;">
                    <div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;">
                        <span style="font-size:24px;">🏦</span>
                        <div>
                            <div style="font-weight: 700; color: var(--primary);">Zahlung per Banküberweisung (Vorkasse)</div>
                            <div style="font-size: 0.8rem; color: var(--text-secondary);">Du erhältst unsere Kontodaten nach der Bestellung zusätzlich per E-Mail.</div>
                        </div>
                    </div>
                    <?php if (!empty($bt_iban)): ?>
                    <div style="background:#fff; border:1px solid var(--border-color); border-radius:8px; padding:10px 14px; font-size:0.85rem; margin-top:8px;">
                        <?php if (!empty($bt_holder)): ?><div>Empfänger: <strong><?php echo htmlspecialchars($bt_holder); ?></strong></div><?php endif; ?>
                        <?php if (!empty($bt_bank)): ?><div>Bank: <strong><?php echo htmlspecialchars($bt_bank); ?></strong></div><?php endif; ?>
                        <div>IBAN: <code style="font-weight:700; color:var(--primary);"><?php echo htmlspecialchars($bt_iban); ?></code></div>
                        <?php if (!empty($bt_bic)): ?><div>BIC: <strong><?php echo htmlspecialchars($bt_bic); ?></strong></div><?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <p style="font-size: 0.82rem; color: var(--text-secondary); margin: 8px 0 0 0;">
                        <?php echo htmlspecialchars($bt_instruction); ?>
                    </p>
                </div>

                <?php foreach ($customPayMethods as $cm):
                    $cmId = (string)$cm['id'];
                    $isDef = ($defaultPaymentMethod === $cmId);
                ?>
                <div id="pay-fields-<?php echo htmlspecialchars($cmId); ?>" class="shop-pay-fields" style="display:<?= $isDef ? 'block' : 'none' ?>; background: rgba(0,0,0,0.025); border: 1px solid var(--border-color); border-radius: 12px; padding: 1.25rem; margin-bottom: 1.25rem;">
                    <div style="font-weight:700; margin-bottom:4px;"><?php echo htmlspecialchars((string)($cm['icon'] ?? '💠') . ' ' . (string)($cm['title'] ?? '')); ?></div>
                    <?php if (!empty($cm['instruction'])): ?>
                        <p style="font-size:0.84rem; color:var(--text-secondary); margin:0;"><?php echo nl2br(htmlspecialchars((string)$cm['instruction'])); ?></p>
                    <?php else: ?>
                        <p style="font-size:0.84rem; color:var(--text-secondary); margin:0;">Zahlung über „<?php echo htmlspecialchars((string)($cm['title'] ?? '')); ?>“ nach Bestellabschluss.</p>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>

                <?php
                if (class_exists('PluginManager')) {
                    PluginManager::doAction('shop_checkout_payment_fields', $config);
                }
                ?>

                <!-- Gesamtsumme & Bestellen-Button -->
                <div style="border-top: 1px solid var(--border-color); padding-top: 1rem; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                    <div>
                        <div style="font-size: 0.82rem; color: var(--text-secondary);">Zu zahlender Endbetrag:</div>
                        <div id="checkout-modal-total" style="font-size: 1.4rem; font-weight: 800; color: var(--primary);">0,00 €</div>
                    </div>
                    <button type="button" id="submit-order-btn" onclick="submitShopOrder()" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; font-size: 1rem; font-weight: 700; border-radius: 10px;">
                        <span class="material-icons">check_circle</span>
                        <span>Zahlungspflichtig bestellen</span>
                    </button>
                </div>
            </div>

            <!-- Schritt 2 (Erfolg / WERO QR / Bestellbestätigung) -->
            <div id="checkout-success-view" style="display:none; text-align: center; padding: 1.5rem 0;">
                <div style="width: 64px; height: 64px; border-radius: 50%; background: #dcfce7; color: #15803d; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                    <span class="material-icons" style="font-size: 36px;">done_all</span>
                </div>
                <h3 style="font-size: 1.4rem; font-weight: 800; margin: 0 0 6px; color: var(--text-primary);">Bestellung erfolgreich abgeschlossen!</h3>
                <p id="order-success-msg" style="color: var(--text-secondary); font-size: 0.95rem; margin: 0 0 1.5rem;">
                    Vielen Dank für deine Bestellung. Wir haben dir eine Bestätigung per E-Mail gesendet.
                </p>

                <!-- WERO QR-Code Box falls mit WERO bezahlt -->
                <div id="wero-qr-container" style="display:none; background: rgba(30,58,138,0.04); border: 2px dashed #1e3a8a; border-radius: 14px; padding: 1.5rem; max-width: 440px; margin: 0 auto 1.5rem;">
                    <div style="font-weight: 800; color: #1e3a8a; margin-bottom: 6px;">WERO / SEPA Instant-Zahlung</div>
                    <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 12px;">
                        Nutze den QR-Code oder die folgenden EPC/SEPA-Überweisungsdaten direkt in deiner Banking- bzw. WERO-App<?php if ($wero_sandbox): ?> <strong>(Sandbox-/Vorschaumodus)</strong><?php endif; ?>:
                    </p>
                    <div id="wero-qr-canvas-wrapper" style="background:#fff; padding:12px; border-radius:10px; display:inline-block; box-shadow:0 4px 12px rgba(0,0,0,0.08);">
                        <canvas id="wero-qr-canvas" width="180" height="180" style="display:block;"></canvas>
                    </div>
                    <div style="font-size:0.82rem; line-height:1.55; background:#fff; padding:10px 14px; border-radius:8px; border:1px solid #bfdbfe; margin-top:12px; text-align:left;">
                        <div>Empfänger: <strong><?php echo htmlspecialchars($wero_merchant); ?></strong></div>
                        <?php if (!empty($wero_iban)): ?><div>IBAN: <strong style="color:#1e3a8a;"><?php echo htmlspecialchars($wero_iban); ?></strong></div><?php endif; ?>
                        <?php if (!empty($wero_bic)): ?><div>BIC: <strong><?php echo htmlspecialchars($wero_bic); ?></strong></div><?php endif; ?>
                        <div>Verwendungszweck: <strong id="wero-ref-code" style="color:#1e3a8a; font-family:monospace;"></strong></div>
                    </div>
                </div>

                <!-- Vorkasse Banküberweisung Box -->
                <div id="bt-transfer-container" style="display:none; background: rgba(46,98,72,0.05); border: 2px dashed var(--primary); border-radius: 14px; padding: 1.5rem; max-width: 440px; margin: 0 auto 1.5rem; text-align: left;">
                    <div style="font-weight: 800; color: var(--primary); margin-bottom: 6px; text-align: center;">🏦 Überweisungsinformationen</div>
                    <p style="font-size: 0.82rem; color: var(--text-secondary); margin-bottom: 12px; text-align: center;">
                        Bitte überweise den Gesamtbetrag unter Angabe deiner Bestellnummer auf folgendes Konto:
                    </p>
                    <div style="font-size: 0.85rem; line-height: 1.6; background: #fff; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--border-color);">
                        <?php if (!empty($bt_holder)): ?><div>Empfänger: <strong><?php echo htmlspecialchars($bt_holder); ?></strong></div><?php endif; ?>
                        <?php if (!empty($bt_bank)): ?><div>Bank: <strong><?php echo htmlspecialchars($bt_bank); ?></strong></div><?php endif; ?>
                        <div>IBAN: <strong style="color:var(--primary);"><?php echo htmlspecialchars($bt_iban); ?></strong></div>
                        <?php if (!empty($bt_bic)): ?><div>BIC: <strong><?php echo htmlspecialchars($bt_bic); ?></strong></div><?php endif; ?>
                        <div>Verwendungszweck: <strong id="bt-success-ref" style="color:var(--primary);"></strong></div>
                    </div>
                </div>

                <!-- Eigene Bezahlfunktion Hinweis & Weiterleitung -->
                <div id="custom-pay-success-container" style="display:none; background: rgba(46,98,72,0.05); border: 2px dashed var(--primary); border-radius: 14px; padding: 1.25rem; max-width: 440px; margin: 0 auto 1.5rem; text-align:left;">
                    <div id="custom-pay-success-title" style="font-weight:800; color:var(--primary); margin-bottom:6px;"></div>
                    <div id="custom-pay-success-text" style="font-size:0.86rem; color:var(--text-secondary); margin-bottom:10px;"></div>
                    <a id="custom-pay-redirect-btn" href="#" target="_blank" rel="noopener" class="btn btn-primary" style="display:none; width:100%; text-align:center; padding:10px 16px; border-radius:10px; font-weight:700; text-decoration:none;">
                        <?php echo htmlspecialchars($t('shop.custom_pay_redirect_btn', 'Jetzt Zahlung abschließen →')); ?>
                    </a>
                </div>

                <!-- Bestelldaten Kachel -->
                <div style="background: rgba(0,0,0,0.02); border: 1px solid var(--border-color); border-radius: 12px; padding: 1rem 1.25rem; text-align: left; max-width: 440px; margin: 0 auto 1.5rem; font-size: 0.88rem;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                        <span style="color:var(--text-secondary);">Bestellnummer:</span>
                        <strong id="success-order-id">ORD-...</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                        <span style="color:var(--text-secondary);">Zahlungsart:</span>
                        <strong id="success-payment-method">Kreditkarte</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color:var(--text-secondary);">Gesamtbetrag:</span>
                        <strong id="success-order-total" style="color: var(--primary);">0,00 €</strong>
                    </div>
                </div>

                <button type="button" onclick="closeShopCheckout()" class="btn btn-outline" style="padding: 10px 24px; border-radius: 10px; font-weight: 700;">
                    Zurück zum Shop
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- BEOBACHTUNGSLISTE MODAL                                                   -->
<!-- ========================================================================= -->
<div id="shop-wishlist-modal" style="display:none; position:fixed; inset:0; z-index:1060; background:rgba(0,0,0,0.6); backdrop-filter:blur(4px); align-items:center; justify-content:center; padding:1rem;">
    <div style="background:var(--card-bg,#fff); border:1px solid var(--border-color); border-radius:18px; width:100%; max-width:560px; max-height:82vh; display:flex; flex-direction:column; overflow:hidden;">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:1.1rem 1.5rem; border-bottom:1px solid var(--border-color);">
            <h3 style="margin:0; font-size:1.15rem; font-weight:800;"><?php echo htmlspecialchars($t('shop.wishlist_title', '❤️ Beobachtungsliste')); ?></h3>
            <button type="button" onclick="document.getElementById('shop-wishlist-modal').style.display='none'" style="background:none; border:none; font-size:24px; cursor:pointer;">&times;</button>
        </div>
        <div id="shop-wishlist-body" style="padding:1.25rem 1.5rem; overflow-y:auto;"></div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- BESTELLUNG VERFOLGEN MODAL (Gast & Kunde)                                 -->
<!-- ========================================================================= -->
<div id="shop-track-modal" style="display:none; position:fixed; inset:0; z-index:1060; background:rgba(0,0,0,0.6); backdrop-filter:blur(4px); align-items:center; justify-content:center; padding:1rem;">
    <div style="background:var(--card-bg,#fff); border:1px solid var(--border-color); border-radius:18px; width:100%; max-width:540px; max-height:85vh; display:flex; flex-direction:column; overflow:hidden;">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:1.1rem 1.5rem; border-bottom:1px solid var(--border-color);">
            <h3 style="margin:0; font-size:1.15rem; font-weight:800;"><?php echo htmlspecialchars($t('shop.track_title', '📦 Bestellung nachverfolgen')); ?></h3>
            <button type="button" onclick="document.getElementById('shop-track-modal').style.display='none'" style="background:none; border:none; font-size:24px; cursor:pointer;">&times;</button>
        </div>
        <div style="padding:1.25rem 1.5rem; overflow-y:auto;">
            <div style="display:grid; gap:10px; margin-bottom:1rem;">
                <input type="text" id="track_order_id" class="form-control" placeholder="<?php echo htmlspecialchars($t('shop.track_id_ph', 'Bestellnummer (z. B. ORD-20261210-...)')); ?>">
                <input type="email" id="track_order_email" class="form-control" placeholder="<?php echo htmlspecialchars($t('shop.track_email_ph', 'E-Mail-Adresse der Bestellung')); ?>">
                <button type="button" onclick="submitTrackOrder()" class="btn btn-primary" style="padding:9px 16px; font-weight:700;"><?php echo htmlspecialchars($t('shop.track_submit', 'Status prüfen')); ?></button>
            </div>
            <div id="track-order-result" style="font-size:0.88rem;"></div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- KUNDENKONTO MODAL (Login, Registrierung, Bestellungen, Daten & 2FA)       -->
<!-- ========================================================================= -->
<div id="shop-account-modal" style="display:none; position:fixed; inset:0; z-index:1060; background:rgba(0,0,0,0.6); backdrop-filter:blur(4px); align-items:center; justify-content:center; padding:1rem;">
    <div style="background:var(--card-bg,#fff); border:1px solid var(--border-color); border-radius:18px; width:100%; max-width:680px; max-height:88vh; display:flex; flex-direction:column; overflow:hidden;">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:1.1rem 1.5rem; border-bottom:1px solid var(--border-color);">
            <h3 style="margin:0; font-size:1.15rem; font-weight:800;"><?php echo htmlspecialchars($t('shop.account_title', '👤 Mein Shop-Konto')); ?></h3>
            <button type="button" onclick="document.getElementById('shop-account-modal').style.display='none'" style="background:none; border:none; font-size:24px; cursor:pointer;">&times;</button>
        </div>
        <div style="padding:1.25rem 1.5rem; overflow-y:auto;">
            <!-- Nicht angemeldet -->
            <div id="shop-acc-auth-view">
                <div style="display:flex; gap:8px; margin-bottom:1rem;">
                    <button type="button" class="btn btn-primary" id="btn-show-cust-login" onclick="toggleShopAuthMode('login')" style="padding:6px 14px; font-size:0.85rem;"><?php echo htmlspecialchars($t('shop.auth_login', 'Anmelden')); ?></button>
                    <button type="button" class="btn btn-outline" id="btn-show-cust-reg" onclick="toggleShopAuthMode('register')" style="padding:6px 14px; font-size:0.85rem;"><?php echo htmlspecialchars($t('shop.auth_register', 'Konto registrieren')); ?></button>
                </div>
                <div id="shop-cust-login-form" style="display:grid; gap:10px;">
                    <input type="email" id="cust_login_email" class="form-control" placeholder="E-Mail">
                    <input type="password" id="cust_login_pw" class="form-control" placeholder="Passwort">
                    <div id="cust_login_2fa_wrap" style="display:none;">
                        <input type="text" id="cust_login_2fa" class="form-control" placeholder="6-stelliger 2FA-Code / Backup-Code">
                    </div>
                    <button type="button" onclick="submitCustomerLogin()" class="btn btn-primary" style="padding:9px 16px; font-weight:700;"><?php echo htmlspecialchars($t('shop.auth_login', 'Anmelden')); ?></button>
                </div>
                <div id="shop-cust-reg-form" style="display:none; gap:10px;">
                    <input type="text" id="cust_reg_name" class="form-control" placeholder="Name *">
                    <input type="email" id="cust_reg_email" class="form-control" placeholder="E-Mail *">
                    <input type="password" id="cust_reg_pw" class="form-control" placeholder="<?php echo htmlspecialchars($t('shop.checkout_account_pw_ph', 'Passwort (mind. 8 Zeichen)')); ?> *">
                    <button type="button" onclick="submitCustomerRegister()" class="btn btn-primary" style="padding:9px 16px; font-weight:700;"><?php echo htmlspecialchars($t('shop.auth_register', 'Konto registrieren')); ?></button>
                </div>
                <div id="shop-acc-auth-msg" style="margin-top:10px; font-size:0.86rem; color:#dc2626;"></div>
            </div>

            <!-- Angemeldet -->
            <div id="shop-acc-logged-view" style="display:none;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:1rem; padding-bottom:0.75rem; border-bottom:1px solid var(--border-color);">
                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                        <button type="button" class="btn btn-primary" onclick="switchShopAccTab('orders')" style="padding:5px 11px; font-size:0.82rem;"><?php echo htmlspecialchars($t('shop.acc_tab_orders', 'Bestellungen')); ?></button>
                        <button type="button" class="btn btn-outline" onclick="switchShopAccTab('profile')" style="padding:5px 11px; font-size:0.82rem;"><?php echo htmlspecialchars($t('shop.acc_tab_profile', 'Kontodaten ändern')); ?></button>
                        <button type="button" class="btn btn-outline" onclick="switchShopAccTab('2fa')" style="padding:5px 11px; font-size:0.82rem;"><?php echo htmlspecialchars($t('shop.acc_tab_2fa', '2FA-Sicherheit')); ?></button>
                    </div>
                    <button type="button" class="btn btn-outline" onclick="submitCustomerLogout()" style="padding:5px 11px; font-size:0.82rem; color:#dc2626;"><?php echo htmlspecialchars($t('shop.auth_logout', 'Abmelden')); ?></button>
                </div>

                <div id="shop-acc-tab-orders"></div>

                <div id="shop-acc-tab-profile" style="display:none;">
                    <div style="display:grid; gap:8px;">
                        <div class="grid" style="grid-template-columns:1fr 1fr; gap:8px;">
                            <input type="text" id="prof_name" class="form-control" placeholder="Name *">
                            <input type="email" id="prof_email" class="form-control" placeholder="E-Mail *">
                        </div>
                        <input type="text" id="prof_street" class="form-control" placeholder="Straße &amp; Hausnummer">
                        <div class="grid" style="grid-template-columns:120px 1fr; gap:8px;">
                            <input type="text" id="prof_zip" class="form-control" placeholder="PLZ">
                            <input type="text" id="prof_city" class="form-control" placeholder="Stadt">
                        </div>
                        <input type="password" id="prof_new_pw" class="form-control" placeholder="Neues Passwort (optional)">
                        <div style="padding:10px; border-radius:8px; background:rgba(245,158,11,0.08); border:1px solid rgba(245,158,11,0.3); font-size:0.83rem;">
                            <strong id="prof_verify_label"><?php echo htmlspecialchars($t('shop.acc_verify_pw', 'Bestätigung erforderlich (aktuelles Passwort):')); ?></strong>
                            <div class="grid" style="grid-template-columns:1fr 1fr; gap:8px; margin-top:6px;">
                                <input type="password" id="prof_cur_pw" class="form-control" placeholder="Passwort">
                                <input type="text" id="prof_totp_code" class="form-control" placeholder="2FA-Code" style="display:none;">
                            </div>
                        </div>
                        <button type="button" onclick="submitCustomerProfile()" class="btn btn-primary" style="padding:9px 16px; font-weight:700;"><?php echo htmlspecialchars($t('shop.acc_save_btn', 'Änderungen speichern')); ?></button>
                        <div id="prof_save_msg" style="font-size:0.85rem;"></div>
                    </div>
                </div>

                <div id="shop-acc-tab-2fa" style="display:none;">
                    <div id="shop-2fa-status-box"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- JAVASCRIPT ENGINE FÜR WARENKORB & CHECKOUT                                -->
<!-- ========================================================================= -->
<script>
// Lokaler Warenkorb im localStorage
let shopCart = [];
try {
    shopCart = JSON.parse(localStorage.getItem('weave_shop_cart') || '[]');
} catch(e) {
    shopCart = [];
}

let activePaymentMethod = <?php echo json_encode($defaultPaymentMethod); ?>;

function escapeShopHtml(str) {
    return String(str == null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function saveShopCart() {
    localStorage.setItem('weave_shop_cart', JSON.stringify(shopCart));
    renderShopCartUI();
}

function shopAddToCart(id, title, price, btnEl) {
    const existing = shopCart.find(i => i.id === id);
    if (existing) {
        existing.qty += 1;
    } else {
        shopCart.push({ id: id, qty: 1 });
    }
    saveShopCart();

    // Button Feedback
    if (btnEl) {
        const origText = btnEl.innerHTML;
        btnEl.innerHTML = '<span class="material-icons" style="font-size:18px;">check</span> <span>Im Korb!</span>';
        btnEl.style.background = '#15803d';
        setTimeout(() => {
            btnEl.innerHTML = origText;
            btnEl.style.background = '';
        }, 1200);
    }
}

function updateShopCartQty(id, delta) {
    const idx = shopCart.findIndex(i => i.id === id);
    if (idx !== -1) {
        shopCart[idx].qty += delta;
        if (shopCart[idx].qty <= 0) {
            shopCart.splice(idx, 1);
        }
    }
    saveShopCart();
}

function removeShopCartItem(id) {
    shopCart = shopCart.filter(i => i.id !== id);
    saveShopCart();
}

function toggleShopCartDrawer() {
    const drawer = document.getElementById('shop-cart-drawer');
    const backdrop = document.getElementById('shop-cart-backdrop');
    if (!drawer || !backdrop) return;

    const isOpen = drawer.style.right === '0px';
    if (isOpen) {
        drawer.style.right = '-420px';
        backdrop.style.display = 'none';
    } else {
        drawer.style.right = '0px';
        backdrop.style.display = 'block';
        fetchCartCalculation();
    }
}

function renderShopCartUI() {
    const countBadge = document.getElementById('shop-cart-count-badge');
    const totalCount = shopCart.reduce((sum, i) => sum + i.qty, 0);
    if (countBadge) {
        countBadge.innerText = totalCount;
        countBadge.style.display = totalCount > 0 ? 'flex' : 'none';
    }

    const emptyMsg = document.getElementById('shop-cart-empty-msg');
    const checkoutBtn = document.getElementById('shop-checkout-btn');
    if (emptyMsg && checkoutBtn) {
        if (shopCart.length === 0) {
            emptyMsg.style.display = 'block';
            checkoutBtn.disabled = true;
            checkoutBtn.style.opacity = '0.5';
        } else {
            emptyMsg.style.display = 'none';
            checkoutBtn.disabled = false;
            checkoutBtn.style.opacity = '1';
        }
    }
}

async function fetchCartCalculation() {
    renderShopCartUI();
    if (shopCart.length === 0) {
        const listEl = document.getElementById('shop-cart-items-list');
        if (listEl) listEl.innerHTML = '';
        document.getElementById('shop-cart-subtotal').innerText = '0,00 €';
        document.getElementById('shop-cart-shipping').innerText = '0,00 €';
        document.getElementById('shop-cart-total').innerText = '0,00 €';
        return;
    }

    try {
        const res = await fetch('api/shop.php?action=calculate_cart', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ items: shopCart })
        });
        const data = await res.json();
        if (data.success && data.cart) {
            const c = data.cart;
            document.getElementById('shop-cart-subtotal').innerText = c.subtotal.toFixed(2).replace('.', ',') + ' €';
            document.getElementById('shop-cart-shipping').innerText = c.shipping > 0 ? (c.shipping.toFixed(2).replace('.', ',') + ' €') : 'Kostenlos';
            document.getElementById('shop-cart-total').innerText = c.total.toFixed(2).replace('.', ',') + ' €';
            document.getElementById('checkout-modal-total').innerText = c.total.toFixed(2).replace('.', ',') + ' €';

            // Items rendern
            const listEl = document.getElementById('shop-cart-items-list');
            if (listEl) {
                listEl.innerHTML = c.items.map(item => `
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; padding: 10px 0; border-bottom: 1px solid var(--border-color);">
                        <div style="flex-grow:1;">
                            <div style="font-weight:700; font-size:0.92rem; color:var(--text-primary);">${escapeShopHtml(item.title)}</div>
                            <div style="font-size:0.8rem; color:var(--text-secondary);">${item.price.toFixed(2).replace('.', ',')} € / Stk.</div>
                        </div>
                        <div style="display:flex; align-items:center; gap:6px;">
                            <button type="button" onclick="updateShopCartQty('${item.id}', -1)" style="width:24px; height:24px; border-radius:4px; border:1px solid var(--border-color); background:none; cursor:pointer;">-</button>
                            <span style="font-size:0.88rem; font-weight:700; min-width:18px; text-align:center;">${item.qty}</span>
                            <button type="button" onclick="updateShopCartQty('${item.id}', 1)" style="width:24px; height:24px; border-radius:4px; border:1px solid var(--border-color); background:none; cursor:pointer;">+</button>
                            <button type="button" onclick="removeShopCartItem('${item.id}')" style="background:none; border:none; color:#ef4444; cursor:pointer; margin-left:4px;">
                                <span class="material-icons" style="font-size:18px;">delete</span>
                            </button>
                        </div>
                    </div>
                `).join('');
            }
        }
    } catch(err) {
        console.error('Fehler bei der Warenkorb-Berechnung:', err);
    }
}

function openShopCheckout() {
    toggleShopCartDrawer();
    document.getElementById('shop-checkout-modal').style.display = 'flex';
    document.getElementById('checkout-step-1').style.display = 'block';
    document.getElementById('checkout-success-view').style.display = 'none';
}

function closeShopCheckout() {
    document.getElementById('shop-checkout-modal').style.display = 'none';
}

function selectPaymentMethod(method) {
    activePaymentMethod = method;
    document.querySelectorAll('.shop-pay-fields, [id^="pay-fields-"]').forEach(el => {
        el.style.display = (el.id === 'pay-fields-' + method) ? 'block' : 'none';
    });
    document.querySelectorAll('.shop-method-card').forEach(labelEl => {
        const radio = labelEl.querySelector('input[type="radio"]');
        const isMatch = radio && radio.value === method;
        labelEl.style.borderColor = isMatch ? 'var(--primary)' : 'var(--border-color)';
        labelEl.style.borderWidth = isMatch ? '2px' : '1px';
        labelEl.style.background = isMatch ? 'rgba(46,98,72,0.06)' : 'var(--card-bg, #fff)';
    });
}

async function submitShopOrder() {
    if (!activePaymentMethod) {
        alert('Aktuell ist keine Zahlungsmethode aktiviert.');
        return;
    }
    const btn = document.getElementById('submit-order-btn');
    const name = document.getElementById('cust_name').value.trim();
    const email = document.getElementById('cust_email').value.trim();
    const street = document.getElementById('cust_street').value.trim();
    const zip = document.getElementById('cust_zip').value.trim();
    const city = document.getElementById('cust_city').value.trim();

    if (!name || !email || !street || !zip || !city) {
        alert('Bitte fülle alle Pflichtfelder der Adresse aus.');
        return;
    }

    let paymentDetails = {};
    if (activePaymentMethod === 'credit_card') {
        const holder = document.getElementById('cc_holder').value.trim();
        const number = document.getElementById('cc_number').value.replace(/\s+/g, '');
        const month = document.getElementById('cc_month').value.trim();
        const year = document.getElementById('cc_year').value.trim();
        const cvc = document.getElementById('cc_cvc').value.trim();

        if (!holder || !number || !month || !year || !cvc) {
            alert('Bitte fülle alle Kreditkartendaten aus.');
            return;
        }

        paymentDetails = {
            card_holder: holder,
            card_number: number,
            card_exp_month: month,
            card_exp_year: year,
            card_cvc: cvc
        };
    }

    const createAccount = !!document.getElementById('cust_create_account')?.checked;
    const accountPassword = document.getElementById('cust_account_password')?.value || '';
    if (createAccount && accountPassword.length < 8) {
        alert('Das Passwort für dein neues Kundenkonto muss mindestens 8 Zeichen lang sein.');
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<span class="material-icons rotating">autorenew</span> <span>Wird verarbeitet...</span>';

    try {
        const res = await fetch('api/shop.php?action=checkout', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                name: name,
                email: email,
                street: street,
                zip: zip,
                city: city,
                company: document.getElementById('cust_company')?.value.trim() || '',
                vat_id: document.getElementById('cust_vat_id')?.value.trim() || '',
                leitweg_id: document.getElementById('cust_leitweg_id')?.value.trim() || '',
                invoice_format: document.getElementById('cust_invoice_format')?.value || '',
                different_billing: !!document.getElementById('cust_diff_billing')?.checked,
                billing_name: document.getElementById('cust_billing_name')?.value.trim() || '',
                billing_street: document.getElementById('cust_billing_street')?.value.trim() || '',
                billing_zip: document.getElementById('cust_billing_zip')?.value.trim() || '',
                billing_city: document.getElementById('cust_billing_city')?.value.trim() || '',
                create_account: createAccount,
                account_password: accountPassword,
                wishlist: shopWishlist,
                payment_method: activePaymentMethod,
                payment_details: paymentDetails,
                items: shopCart
            })
        });

        const data = await res.json();
        if (data.success && data.order) {
            // Warenkorb leeren
            shopCart = [];
            saveShopCart();

            // Erfolgsansicht anzeigen
            document.getElementById('checkout-step-1').style.display = 'none';
            document.getElementById('checkout-success-view').style.display = 'block';

            if (data.message) {
                const msgEl = document.getElementById('order-success-msg');
                if (msgEl) msgEl.innerText = data.message;
            }

            document.getElementById('success-order-id').innerText = data.order.order_id;
            document.getElementById('success-payment-method').innerText = (activePaymentMethod === 'bank_transfer' ? 'Vorkasse / Überweisung' : activePaymentMethod.toUpperCase());
            document.getElementById('success-order-total').innerText = data.order.total.toFixed(2).replace('.', ',') + ' €';

            // Falls WERO: QR-Code zeichnen
            if (activePaymentMethod === 'wero') {
                const weroContainer = document.getElementById('wero-qr-container');
                if (weroContainer) {
                    weroContainer.style.display = 'block';
                    document.getElementById('wero-ref-code').innerText = data.order.payment_ref || '';
                    drawWeroQrCode(data.order.payment_ref || 'WERO');
                }
            } else {
                const weroContainer = document.getElementById('wero-qr-container');
                if (weroContainer) weroContainer.style.display = 'none';
            }

            // Falls Vorkasse: Überweisungshinweise anzeigen
            const btContainer = document.getElementById('bt-transfer-container');
            if (btContainer) {
                if (activePaymentMethod === 'bank_transfer') {
                    btContainer.style.display = 'block';
                    const btRef = document.getElementById('bt-success-ref');
                    if (btRef) btRef.innerText = data.order.order_id;
                } else {
                    btContainer.style.display = 'none';
                }
            }
            const customContainer = document.getElementById('custom-pay-success-container');
            if (customContainer) {
                const pi = data.payment_info || {};
                if (pi.custom_title || data.redirect_url) {
                    customContainer.style.display = 'block';
                    document.getElementById('custom-pay-success-title').innerText = pi.custom_title || 'Zahlungsinformationen';
                    document.getElementById('custom-pay-success-text').innerText = pi.custom_instruction || '';
                    const rBtn = document.getElementById('custom-pay-redirect-btn');
                    if (data.redirect_url) {
                        rBtn.href = data.redirect_url;
                        rBtn.style.display = 'block';
                    } else {
                        rBtn.style.display = 'none';
                    }
                } else {
                    customContainer.style.display = 'none';
                }
            }
            if (data.customer) {
                await refreshShopCustomerState();
            }
        } else {
            alert(data.message || 'Die Bezahlung konnte nicht autorisiert werden.');
        }
    } catch(err) {
        console.error('Bestellfehler:', err);
        alert('Verbindungsfehler beim Verarbeiten der Bestellung.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<span class="material-icons">check_circle</span> <span>Zahlungspflichtig bestellen</span>';
    }
}

// Zeichnet einen stylischen WERO Instant-Payment QR-Code auf Canvas
function drawWeroQrCode(ref) {
    const canvas = document.getElementById('wero-qr-canvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const size = canvas.width;
    ctx.clearRect(0, 0, size, size);

    // Weißer Hintergrund
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, size, size);

    // Matrix Simulation für QR-Code
    const matrix = 21;
    const cellSize = size / matrix;
    ctx.fillStyle = '#1e3a8a';

    // Pseudozufällige Muster basierend auf Ref-Hash
    let hash = 0;
    for (let i = 0; i < ref.length; i++) {
        hash = ((hash << 5) - hash) + ref.charCodeAt(i);
        hash |= 0;
    }

    for (let r = 0; r < matrix; r++) {
        for (let c = 0; c < matrix; c++) {
            // Ecken-Markierungen (Finder Patterns)
            const isTopLeft = (r < 7 && c < 7);
            const isTopRight = (r < 7 && c >= matrix - 7);
            const isBottomLeft = (r >= matrix - 7 && c < 7);

            if (isTopLeft || isTopRight || isBottomLeft) {
                const border = (r === 0 || r === 6 || c === 0 || c === 6 || 
                                (isTopRight && (r === 0 || r === 6 || c === matrix - 7 || c === matrix - 1)) ||
                                (isBottomLeft && (r === matrix - 7 || r === matrix - 1 || c === 0 || c === 6)));
                const center = (r >= 2 && r <= 4 && c >= 2 && c <= 4) ||
                               (isTopRight && r >= 2 && r <= 4 && c >= matrix - 5 && c <= matrix - 3) ||
                               (isBottomLeft && r >= matrix - 5 && r <= matrix - 3 && c >= 2 && c <= 4);
                if (border || center) {
                    ctx.fillRect(c * cellSize, r * cellSize, cellSize, cellSize);
                }
            } else {
                // Daten-Pixel
                const val = (Math.sin(r * 13 + c * 7 + hash) * 10000) % 1;
                if (Math.abs(val) > 0.45) {
                    ctx.fillRect(c * cellSize, r * cellSize, cellSize, cellSize);
                }
            }
        }
    }
}

function filterShopCategory(category, btn) {
    const cards = document.querySelectorAll('.shop-product-card');
    cards.forEach(card => {
        if (category === 'Alle' || card.getAttribute('data-category') === category) {
            card.style.display = 'flex';
        } else {
            card.style.display = 'none';
        }
    });

    const buttons = document.querySelectorAll('.shop-cat-btn');
    buttons.forEach(b => {
        b.style.background = 'var(--card-bg, #fff)';
        b.style.color = 'var(--text-primary)';
    });
    if (btn) {
        btn.style.background = 'var(--primary)';
        btn.style.color = '#fff';
    }
}

// Beobachtungsliste, Bestellverfolgung & Kundenkonto (Gast + Konto + 2FA)
const SHOP_I18N = <?php echo json_encode([
    'account_btn'       => $t('shop.account_btn', 'Mein Konto / Anmelden'),
    'wishlist_empty'    => $t('shop.wishlist_empty', 'Deine Beobachtungsliste ist aktuell leer.'),
    'wishlist_to_cart'  => $t('shop.wishlist_to_cart', 'In Warenkorb'),
    'wishlist_remove'   => $t('shop.wishlist_remove', 'Entfernen'),
    'acc_no_orders'     => $t('shop.acc_no_orders', 'Du hast bisher noch keine Bestellungen aufgegeben.'),
    'acc_verify_pw'     => $t('shop.acc_verify_pw', 'Bestätigung erforderlich (aktuelles Passwort):'),
    'acc_verify_2fa'    => $t('shop.acc_verify_pw_or_2fa', 'Bestätigung erforderlich (aktuelles Passwort ODER 2FA-Code):'),
    'acc_2fa_active'    => $t('shop.acc_2fa_active', '✅ 2FA (TOTP) ist für dein Konto aktiviert.'),
    'acc_2fa_setup'     => $t('shop.acc_2fa_setup_title', '🔐 2FA-Authenticator einrichten (optional)'),
    'acc_2fa_setup_btn' => $t('shop.acc_2fa_setup_btn', '2FA jetzt einrichten'),
    'acc_2fa_disable'   => $t('shop.acc_2fa_disable_btn', '2FA deaktivieren'),
], JSON_UNESCAPED_UNICODE); ?>;

const SHOP_PRODUCTS_CATALOG = <?php echo json_encode(array_values(array_map(fn($p) => [
    'id'    => (string)($p['id'] ?? ''),
    'title' => (string)($p['title'] ?? ''),
    'price' => (float)($p['price'] ?? 0),
    'stock' => (int)($p['stock'] ?? 0),
    'unlimited' => !empty($p['unlimited']),
], $activeProducts)), JSON_UNESCAPED_UNICODE); ?>;

let shopWishlist = [];
try { shopWishlist = JSON.parse(localStorage.getItem('weave_shop_wishlist') || '[]'); } catch(e) { shopWishlist = []; }
let shopCustomer = null;
let shopCustomerOrders = [];

function escHtml(s) {
    return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

function renderShopWishlistUI() {
    const badge = document.getElementById('shop-wishlist-count-badge');
    if (badge) badge.textContent = String(shopWishlist.length);
    document.querySelectorAll('.shop-wishlist-btn').forEach(btn => {
        const pid = btn.getAttribute('data-wishlist-id');
        const active = shopWishlist.includes(pid);
        btn.textContent = active ? '❤️' : '🤍';
        btn.style.borderColor = active ? '#ef4444' : 'var(--border-color)';
    });
}

async function shopToggleWishlist(productId) {
    if (shopCustomer) {
        const res = await fetch('api/shop.php?action=customer_wishlist_toggle', {
            method: 'POST', headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ product_id: productId })
        }).then(r => r.json()).catch(() => null);
        if (res && res.success) {
            shopWishlist = res.wishlist || [];
        }
    } else {
        if (shopWishlist.includes(productId)) {
            shopWishlist = shopWishlist.filter(id => id !== productId);
        } else {
            shopWishlist.push(productId);
        }
    }
    localStorage.setItem('weave_shop_wishlist', JSON.stringify(shopWishlist));
    renderShopWishlistUI();
}

function shopAddToCartFromWishlist(productId, btn) {
    const p = SHOP_PRODUCTS_CATALOG.find(item => item.id === productId);
    if (!p) return;
    shopAddToCart(p.id, p.title, p.price, btn);
}

function openShopWishlistModal() {
    const body = document.getElementById('shop-wishlist-body');
    const items = SHOP_PRODUCTS_CATALOG.filter(p => shopWishlist.includes(p.id));
    if (!items.length) {
        body.innerHTML = `<p style="color:var(--text-secondary); text-align:center; padding:1.5rem 0;">${escHtml(SHOP_I18N.wishlist_empty)}</p>`;
    } else {
        body.innerHTML = items.map(p => `
            <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding:10px 0; border-bottom:1px solid var(--border-color);">
                <div>
                    <div style="font-weight:700;">${escHtml(p.title)}</div>
                    <div style="font-size:0.84rem; color:var(--primary); font-weight:700;">${p.price.toFixed(2).replace('.', ',')} €</div>
                </div>
                <div style="display:flex; gap:6px;">
                    <button type="button" class="btn btn-primary" style="padding:5px 10px; font-size:0.8rem;" onclick="shopAddToCartFromWishlist('${escHtml(p.id)}', this)">${escHtml(SHOP_I18N.wishlist_to_cart)}</button>
                    <button type="button" class="btn btn-outline" style="padding:5px 9px; font-size:0.8rem;" onclick="shopToggleWishlist('${escHtml(p.id)}').then(openShopWishlistModal)">${escHtml(SHOP_I18N.wishlist_remove)}</button>
                </div>
            </div>
        `).join('');
    }
    document.getElementById('shop-wishlist-modal').style.display = 'flex';
}

function openShopTrackModal() {
    document.getElementById('shop-track-modal').style.display = 'flex';
}

async function submitTrackOrder() {
    const oid = document.getElementById('track_order_id').value.trim();
    const email = document.getElementById('track_order_email').value.trim();
    const box = document.getElementById('track-order-result');
    box.innerHTML = 'Wird geprüft...';
    const res = await fetch('api/shop.php?action=track_order', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ order_id: oid, email: email })
    }).then(r => r.json()).catch(() => null);
    if (!res || !res.success) {
        box.innerHTML = `<div style="color:#dc2626; padding:10px; background:#fef2f2; border-radius:8px;">${escHtml(res?.message || 'Fehler bei der Abfrage.')}</div>`;
        return;
    }
    const o = res.order;
    const trk = o.tracking_number ? `<div>Sendungsverfolgung: <strong>${escHtml(o.tracking_carrier || 'Paket')} ${escHtml(o.tracking_number)}</strong></div>` : '';
    const lines = (o.items || []).map(it => `<li>${it.qty}× ${escHtml(it.title)} (${Number(it.total).toFixed(2).replace('.', ',')} €)</li>`).join('');
    box.innerHTML = `
        <div style="padding:12px; border:1px solid var(--border-color); border-radius:10px; background:rgba(0,0,0,0.02);">
            <div><strong>${escHtml(o.order_id)}</strong> &bull; Status: <strong>${escHtml(o.status)}</strong></div>
            <div style="font-size:0.82rem; color:var(--text-secondary);">Datum: ${escHtml(o.created_at)} &bull; Summe: ${Number(o.total).toFixed(2).replace('.', ',')} €</div>
            ${trk}
            <ul style="margin:8px 0 0 18px;">${lines}</ul>
        </div>`;
}

function openShopAccountModal() {
    document.getElementById('shop-account-modal').style.display = 'flex';
    refreshShopCustomerState();
}

function toggleShopAuthMode(mode) {
    document.getElementById('shop-cust-login-form').style.display = mode === 'login' ? 'grid' : 'none';
    document.getElementById('shop-cust-reg-form').style.display = mode === 'register' ? 'grid' : 'none';
    document.getElementById('shop-acc-auth-msg').textContent = '';
}

function switchShopAccTab(tab) {
    ['orders', 'profile', '2fa'].forEach(t => {
        const el = document.getElementById('shop-acc-tab-' + t);
        if (el) el.style.display = (t === tab) ? 'block' : 'none';
    });
}

async function refreshShopCustomerState() {
    const res = await fetch('api/shop.php?action=customer_status').then(r => r.json()).catch(() => null);
    if (!res || !res.success) return;
    shopCustomer = res.logged_in ? res.customer : null;
    shopCustomerOrders = res.orders || [];
    const lbl = document.getElementById('shop-account-btn-label');
    const createBox = document.getElementById('checkout-create-account-box');
    if (shopCustomer) {
        if (lbl) lbl.textContent = shopCustomer.name;
        if (createBox) createBox.style.display = 'none';
        if (Array.isArray(shopCustomer.wishlist)) {
            shopWishlist = Array.from(new Set([...shopWishlist, ...shopCustomer.wishlist]));
            localStorage.setItem('weave_shop_wishlist', JSON.stringify(shopWishlist));
        }
        if (document.getElementById('cust_name') && !document.getElementById('cust_name').value) {
            document.getElementById('cust_name').value = shopCustomer.name || '';
            document.getElementById('cust_email').value = shopCustomer.email || '';
            document.getElementById('cust_street').value = shopCustomer.street || '';
            document.getElementById('cust_zip').value = shopCustomer.zip || '';
            document.getElementById('cust_city').value = shopCustomer.city || '';
        }
        document.getElementById('shop-acc-auth-view').style.display = 'none';
        document.getElementById('shop-acc-logged-view').style.display = 'block';
        renderCustomerAccountPanels();
    } else {
        if (lbl) lbl.textContent = SHOP_I18N.account_btn;
        if (createBox) createBox.style.display = 'block';
        document.getElementById('shop-acc-auth-view').style.display = 'block';
        document.getElementById('shop-acc-logged-view').style.display = 'none';
    }
    renderShopWishlistUI();
}

function renderCustomerAccountPanels() {
    if (!shopCustomer) return;
    const ordBox = document.getElementById('shop-acc-tab-orders');
    if (!shopCustomerOrders.length) {
        ordBox.innerHTML = `<p style="color:var(--text-secondary);">${escHtml(SHOP_I18N.acc_no_orders)}</p>`;
    } else {
        ordBox.innerHTML = shopCustomerOrders.map(o => `
            <div style="padding:10px 12px; border:1px solid var(--border-color); border-radius:10px; margin-bottom:8px; font-size:0.86rem;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:6px;">
                    <strong>${escHtml(o.order_id)}</strong>
                    <span>Status: <strong>${escHtml(o.status)}</strong> &bull; <strong>${Number(o.total).toFixed(2).replace('.', ',')} €</strong></span>
                </div>
                <div style="font-size:0.78rem; color:var(--text-secondary);">${escHtml(o.created_at)}${o.tracking_number ? ' &bull; Tracking: ' + escHtml(o.tracking_carrier || '') + ' ' + escHtml(o.tracking_number) : ''}</div>
            </div>
        `).join('');
    }
    document.getElementById('prof_name').value = shopCustomer.name || '';
    document.getElementById('prof_email').value = shopCustomer.email || '';
    document.getElementById('prof_street').value = shopCustomer.street || '';
    document.getElementById('prof_zip').value = shopCustomer.zip || '';
    document.getElementById('prof_city').value = shopCustomer.city || '';
    const totpInp = document.getElementById('prof_totp_code');
    const vLbl = document.getElementById('prof_verify_label');
    if (shopCustomer.two_factor_enabled) {
        totpInp.style.display = 'block';
        vLbl.textContent = SHOP_I18N.acc_verify_2fa;
    } else {
        totpInp.style.display = 'none';
        vLbl.textContent = SHOP_I18N.acc_verify_pw;
    }
    const twoFaBox = document.getElementById('shop-2fa-status-box');
    if (shopCustomer.two_factor_enabled) {
        twoFaBox.innerHTML = `
            <div style="padding:12px; border:1px solid #10b981; background:rgba(16,185,129,0.06); border-radius:10px; margin-bottom:10px;">
                <strong>${escHtml(SHOP_I18N.acc_2fa_active)}</strong>
                <div style="display:flex; gap:8px; margin-top:10px;">
                    <input type="text" id="disable_2fa_auth" class="form-control" placeholder="Passwort / 2FA-Code">
                    <button type="button" onclick="disableCustomer2fa()" class="btn btn-outline" style="color:#dc2626;">${escHtml(SHOP_I18N.acc_2fa_disable)}</button>
                </div>
            </div>`;
    } else {
        twoFaBox.innerHTML = `
            <div style="padding:12px; border:1px solid var(--border-color); border-radius:10px;">
                <strong>${escHtml(SHOP_I18N.acc_2fa_setup)}</strong>
                <div style="margin-top:10px;">
                    <button type="button" onclick="beginCustomer2fa()" class="btn btn-primary" style="padding:7px 14px; font-size:0.85rem;">${escHtml(SHOP_I18N.acc_2fa_setup_btn)}</button>
                </div>
                <div id="shop-2fa-setup-area" style="margin-top:12px;"></div>
            </div>`;
    }
}

async function submitCustomerLogin() {
    const res = await fetch('api/shop.php?action=customer_login', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            email: document.getElementById('cust_login_email').value.trim(),
            password: document.getElementById('cust_login_pw').value,
            totp_code: document.getElementById('cust_login_2fa').value.trim(),
            wishlist: shopWishlist,
        })
    }).then(r => r.json()).catch(() => null);
    if (res && res.requires_2fa) {
        document.getElementById('cust_login_2fa_wrap').style.display = 'block';
    }
    if (!res || !res.success) {
        document.getElementById('shop-acc-auth-msg').textContent = res?.message || 'Anmeldung fehlgeschlagen.';
        return;
    }
    document.getElementById('shop-acc-auth-msg').textContent = '';
    await refreshShopCustomerState();
}

async function submitCustomerRegister() {
    const res = await fetch('api/shop.php?action=customer_register', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            name: document.getElementById('cust_reg_name').value.trim(),
            email: document.getElementById('cust_reg_email').value.trim(),
            password: document.getElementById('cust_reg_pw').value,
            wishlist: shopWishlist,
        })
    }).then(r => r.json()).catch(() => null);
    if (!res || !res.success) {
        document.getElementById('shop-acc-auth-msg').textContent = res?.message || 'Registrierung fehlgeschlagen.';
        return;
    }
    await refreshShopCustomerState();
}

async function submitCustomerLogout() {
    await fetch('api/shop.php?action=customer_logout', { method: 'POST' });
    shopCustomer = null;
    shopCustomerOrders = [];
    await refreshShopCustomerState();
}

async function submitCustomerProfile() {
    const msgEl = document.getElementById('prof_save_msg');
    const res = await fetch('api/shop.php?action=customer_update_profile', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            name: document.getElementById('prof_name').value.trim(),
            email: document.getElementById('prof_email').value.trim(),
            street: document.getElementById('prof_street').value.trim(),
            zip: document.getElementById('prof_zip').value.trim(),
            city: document.getElementById('prof_city').value.trim(),
            new_password: document.getElementById('prof_new_pw').value,
            current_password: document.getElementById('prof_cur_pw').value,
            totp_code: document.getElementById('prof_totp_code').value.trim(),
        })
    }).then(r => r.json()).catch(() => null);
    msgEl.style.color = (res && res.success) ? '#15803d' : '#dc2626';
    msgEl.textContent = res?.message || 'Fehler beim Speichern.';
    if (res && res.success) {
        document.getElementById('prof_cur_pw').value = '';
        document.getElementById('prof_totp_code').value = '';
        document.getElementById('prof_new_pw').value = '';
        await refreshShopCustomerState();
    }
}

async function beginCustomer2fa() {
    const res = await fetch('api/shop.php?action=customer_2fa_begin', { method: 'POST' }).then(r => r.json()).catch(() => null);
    if (!res || !res.success) return;
    document.getElementById('shop-2fa-setup-area').innerHTML = `
        <div style="display:grid; gap:8px;">
            <div>${res.qr_svg}</div>
            <div style="font-size:0.8rem;">Manueller Code: <code>${escHtml(res.secret)}</code></div>
            <input type="text" id="enable_2fa_code" class="form-control" placeholder="6-stelliger Code aus der App">
            <input type="password" id="enable_2fa_pw" class="form-control" placeholder="Aktuelles Passwort zur Bestätigung">
            <button type="button" onclick="enableCustomer2fa('${escHtml(res.secret)}')" class="btn btn-primary" style="padding:7px 14px;">2FA aktivieren</button>
            <div id="shop-2fa-msg" style="font-size:0.84rem;"></div>
        </div>`;
}

async function enableCustomer2fa(secret) {
    const res = await fetch('api/shop.php?action=customer_2fa_enable', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            secret: secret,
            code: document.getElementById('enable_2fa_code').value.trim(),
            current_password: document.getElementById('enable_2fa_pw').value,
        })
    }).then(r => r.json()).catch(() => null);
    if (!res || !res.success) {
        document.getElementById('shop-2fa-msg').style.color = '#dc2626';
        document.getElementById('shop-2fa-msg').textContent = res?.message || 'Aktivierung fehlgeschlagen.';
        return;
    }
    alert('2FA aktiviert! Bitte sichere deine Backup-Codes:\n\n' + (res.backup_codes || []).join('\n'));
    await refreshShopCustomerState();
}

async function disableCustomer2fa() {
    const res = await fetch('api/shop.php?action=customer_2fa_disable', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ password_or_code: document.getElementById('disable_2fa_auth').value.trim() })
    }).then(r => r.json()).catch(() => null);
    if (!res || !res.success) {
        alert(res?.message || 'Fehler beim Deaktivieren.');
        return;
    }
    await refreshShopCustomerState();
}

// Initialer Aufruf
document.addEventListener('DOMContentLoaded', () => {
    renderShopCartUI();
    renderShopWishlistUI();
    refreshShopCustomerState();
});
</script>
