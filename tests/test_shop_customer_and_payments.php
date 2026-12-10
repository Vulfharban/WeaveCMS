<?php
/**
 * ============================================================================
 * Automatisierte Test-Suite: Shop-Kundenkonto, 2FA, Merkzettel & eigene Zahlungsarten
 * ============================================================================
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/libs/php/TotpManager.php';
require_once dirname(__DIR__) . '/plugins/weave-shop/ShopManager.php';
require_once dirname(__DIR__) . '/plugins/weave-shop/ShopCustomerManager.php';

function assert_true(bool $cond, string $msg): void {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
}

$tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'weave_shop_cust_' . bin2hex(random_bytes(4));
@mkdir($tmpDir, 0755, true);
ShopCustomerManager::setTestFile($tmpDir . '/shop_customers.json');

try {
    // 1. Eigene Bezahlfunktionen testen (Manuell + Redirect)
    $shopConfig = [
        'currency' => 'EUR',
        'custom_payment_methods' => [
            [
                'id'             => 'custom_bar',
                'enabled'        => true,
                'title'          => 'Barzahlung bei Abholung',
                'subtitle'       => 'Vor Ort bezahlen',
                'icon'           => '💶',
                'mode'           => 'manual',
                'initial_status' => 'pending',
                'instruction'    => 'Bitte passend mitbringen.',
            ],
            [
                'id'             => 'custom_stripe_link',
                'enabled'        => true,
                'title'          => 'Stripe Checkout',
                'subtitle'       => 'Kreditkarte / Apple Pay',
                'icon'           => '⚡',
                'mode'           => 'external_redirect',
                'initial_status' => 'pending',
                'redirect_url'   => 'https://pay.example.com/?order={order_id}&amt={total}',
            ],
        ],
    ];

    $gateways = ShopManager::getPaymentGateways($shopConfig);
    assert_true(isset($gateways['custom_bar'], $gateways['custom_stripe_link']), 'Custom gateways registered');

    $payBar = ShopManager::processPayment('custom_bar', 42.50, ['customer' => ['email' => 'a@b.de']], $shopConfig);
    assert_true(!empty($payBar['success']) && $payBar['status'] === 'pending', 'Manual custom payment works');

    $payStripe = ShopManager::processPayment('custom_stripe_link', 99.00, ['customer' => ['email' => 'a@b.de']], $shopConfig);
    assert_true(!empty($payStripe['success']) && strpos($payStripe['redirect_url_template'], '{order_id}') !== false, 'Redirect custom payment returns template');

    // 2. Kundenkonto anlegen, Merkzettel & Profiländerung mit Passwortpflicht
    $reg = ShopCustomerManager::register([
        'name'     => 'Erika Mustermann',
        'email'    => 'erika@example.com',
        'password' => 'SuperSecret123!',
        'street'   => 'Hauptstr. 1',
        'zip'      => '10115',
        'city'     => 'Berlin',
        'wishlist' => ['prod_korb01'],
    ], false);
    assert_true(!empty($reg['success']) && !empty($reg['customer']['id']), 'Customer registration works');
    $cid = $reg['customer']['id'];

    // Beobachtungsliste togglen
    $wl1 = ShopCustomerManager::toggleWishlistItem($cid, 'prod_korb02');
    assert_true($wl1['added'] === true && count($wl1['wishlist']) === 2, 'Wishlist add works');
    $wl2 = ShopCustomerManager::toggleWishlistItem($cid, 'prod_korb01');
    assert_true($wl2['added'] === false && count($wl2['wishlist']) === 1, 'Wishlist remove works');

    // Profiländerung ohne gültiges Passwort muss scheitern
    $badUpd = ShopCustomerManager::updateProfile($cid, [
        'name'             => 'Hack',
        'current_password' => 'WrongPassword',
    ]);
    assert_true(empty($badUpd['success']), 'Profile update blocked with wrong password');

    // Profiländerung mit korrektem Passwort muss funktionieren
    $goodUpd = ShopCustomerManager::updateProfile($cid, [
        'name'             => 'Erika Neu',
        'city'             => 'Hamburg',
        'current_password' => 'SuperSecret123!',
    ]);
    assert_true(!empty($goodUpd['success']) && $goodUpd['customer']['city'] === 'Hamburg', 'Profile update succeeds with valid password');

    // 3. 2FA (TOTP) Einrichtung & Login + Profilbestätigung per 2FA-Code
    $begin = ShopCustomerManager::beginTotpSetup($cid);
    assert_true(!empty($begin['success']) && !empty($begin['secret']) && strpos($begin['qr_svg'], '<svg') !== false, '2FA setup generates secret and QR SVG');

    $codeNow = TotpManager::calculateCode($begin['secret']);
    $en = ShopCustomerManager::enableTotp($cid, $begin['secret'], $codeNow, 'SuperSecret123!');
    assert_true(!empty($en['success']) && count($en['backup_codes']) === 8, '2FA enabled with 8 backup codes');

    // Login ohne 2FA-Code muss requires_2fa verlangen
    $loginNeed2fa = ShopCustomerManager::login('erika@example.com', 'SuperSecret123!');
    assert_true(empty($loginNeed2fa['success']) && !empty($loginNeed2fa['requires_2fa']), 'Login requires 2FA code when enabled');

    // Login mit gültigem TOTP-Code muss klappen
    $loginOk = ShopCustomerManager::login('erika@example.com', 'SuperSecret123!', TotpManager::calculateCode($begin['secret']));
    assert_true(!empty($loginOk['success']), 'Login succeeds with valid TOTP code');

    // Profiländerung mit TOTP-Code statt Passwort bestätigen
    $totpUpd = ShopCustomerManager::updateProfile($cid, [
        'city'      => 'München',
        'totp_code' => TotpManager::calculateCode($begin['secret']),
    ]);
    assert_true(!empty($totpUpd['success']) && $totpUpd['customer']['city'] === 'München', 'Profile update succeeds with TOTP code');

    // Backup-Code-Nutzung + Deaktivierung
    $dis = ShopCustomerManager::disableTotp($cid, $en['backup_codes'][0]);
    assert_true(!empty($dis['success']) && empty($dis['customer']['two_factor_enabled']), '2FA disabled via backup code');

    echo "OK: weave-shop custom payments, customer accounts, wishlist & 2FA suite passed!\n";
} finally {
    ShopCustomerManager::setTestFile(null);
    @unlink($tmpDir . '/shop_customers.json');
    @rmdir($tmpDir);
}
