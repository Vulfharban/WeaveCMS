<?php
/**
 * ============================================================================
 * WeaveCMS Shop & E-Commerce Plugin – ShopCustomerManager
 * ============================================================================
 * Verwaltet Shop-Kundenkonten (unabhängig vom CMS-Admin), Beobachtungslisten
 * (Wishlist), Bestellzuordnung und optionale 2FA-Absicherung (TOTP).
 * ============================================================================
 */

class ShopCustomerManager {

    protected static ?string $testFileOverride = null;

    public static function setTestFile(?string $path): void {
        self::$testFileOverride = $path;
    }

    protected static function getCustomersFile(): string {
        if (self::$testFileOverride !== null) {
            return self::$testFileOverride;
        }
        return dirname(__DIR__, 2) . '/data/shop_customers.json';
    }

    public static function getCustomers(): array {
        $file = self::getCustomersFile();
        if (self::$testFileOverride === null && class_exists('StorageManager')) {
            $data = StorageManager::loadPluginData('shop_customers', null, $file);
            return is_array($data) ? $data : [];
        }
        if (!file_exists($file)) {
            return [];
        }
        $raw = @file_get_contents($file);
        $data = json_decode((string)$raw, true);
        return is_array($data) ? $data : [];
    }

    public static function saveCustomers(array $customers): bool {
        $file = self::getCustomersFile();
        if (self::$testFileOverride === null && class_exists('StorageManager')) {
            return StorageManager::savePluginData('shop_customers', $customers, $file);
        }
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $json = json_encode(array_values($customers), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $tmp = $file . '.tmp.' . bin2hex(random_bytes(6));
        if (file_put_contents($tmp, $json) === false) {
            return false;
        }
        return rename($tmp, $file);
    }

    public static function findById(string $id): ?array {
        if ($id === '') {
            return null;
        }
        foreach (self::getCustomers() as $c) {
            if (($c['id'] ?? '') === $id) {
                return $c;
            }
        }
        return null;
    }

    public static function findByEmail(string $email): ?array {
        $email = strtolower(trim($email));
        if ($email === '') {
            return null;
        }
        foreach (self::getCustomers() as $c) {
            if (strtolower(trim((string)($c['email'] ?? ''))) === $email) {
                return $c;
            }
        }
        return null;
    }

    public static function sanitizeForClient(?array $customer): ?array {
        if (!$customer) {
            return null;
        }
        return [
            'id'                 => (string)($customer['id'] ?? ''),
            'name'               => (string)($customer['name'] ?? ''),
            'email'              => (string)($customer['email'] ?? ''),
            'street'             => (string)($customer['street'] ?? ''),
            'zip'                => (string)($customer['zip'] ?? ''),
            'city'               => (string)($customer['city'] ?? ''),
            'country'            => (string)($customer['country'] ?? 'Deutschland'),
            'company'            => (string)($customer['company'] ?? ''),
            'vat_id'             => (string)($customer['vat_id'] ?? ''),
            'wishlist'           => array_values(array_unique(array_map('strval', $customer['wishlist'] ?? []))),
            'two_factor_enabled' => !empty($customer['two_factor_enabled']),
            'created_at'         => (string)($customer['created_at'] ?? ''),
        ];
    }

    public static function getCurrentCustomer(): ?array {
        $cid = (string)($_SESSION['shop_customer_id'] ?? '');
        if ($cid === '') {
            return null;
        }
        return self::findById($cid);
    }

    public static function register(array $input, bool $autoLogin = true): array {
        $name = trim((string)($input['name'] ?? ''));
        $email = strtolower(trim((string)($input['email'] ?? '')));
        $password = (string)($input['password'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Bitte gib einen gültigen Namen und eine gültige E-Mail-Adresse an.'];
        }
        if (strlen($password) < 8) {
            return ['success' => false, 'message' => 'Das Passwort muss mindestens 8 Zeichen lang sein.'];
        }
        if (self::findByEmail($email) !== null) {
            return ['success' => false, 'message' => 'Für diese E-Mail-Adresse existiert bereits ein Kundenkonto.'];
        }

        $customers = self::getCustomers();
        $id = 'cust_' . bin2hex(random_bytes(6));
        $wishlist = [];
        if (!empty($input['wishlist']) && is_array($input['wishlist'])) {
            $wishlist = array_values(array_unique(array_filter(array_map('strval', $input['wishlist']))));
        }

        $record = [
            'id'                      => $id,
            'name'                    => $name,
            'email'                   => $email,
            'password_hash'           => password_hash($password, PASSWORD_DEFAULT),
            'street'                  => trim((string)($input['street'] ?? '')),
            'zip'                     => trim((string)($input['zip'] ?? '')),
            'city'                    => trim((string)($input['city'] ?? '')),
            'country'                 => trim((string)($input['country'] ?? 'Deutschland')) ?: 'Deutschland',
            'company'                 => trim((string)($input['company'] ?? '')),
            'vat_id'                  => preg_replace('/\s+/', '', strtoupper(trim((string)($input['vat_id'] ?? '')))),
            'wishlist'                => $wishlist,
            'two_factor_enabled'      => false,
            'two_factor_secret'       => '',
            'two_factor_backup_codes' => [],
            'created_at'              => date('Y-m-d H:i:s'),
            'updated_at'              => date('Y-m-d H:i:s'),
        ];

        $customers[] = $record;
        if (!self::saveCustomers($customers)) {
            return ['success' => false, 'message' => 'Kundenkonto konnte nicht gespeichert werden.'];
        }

        if ($autoLogin && session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['shop_customer_id'] = $id;
        }

        return ['success' => true, 'customer' => self::sanitizeForClient($record)];
    }

    public static function verifyCredentials(array $customer, string $password = '', string $totpCode = ''): array {
        if ($password !== '' && password_verify($password, (string)($customer['password_hash'] ?? ''))) {
            return ['ok' => true, 'used_backup_index' => null];
        }
        if (!empty($customer['two_factor_enabled']) && $totpCode !== '' && class_exists('TotpManager')) {
            $secret = (string)($customer['two_factor_secret'] ?? '');
            if ($secret !== '' && TotpManager::verifyCode($secret, $totpCode)) {
                return ['ok' => true, 'used_backup_index' => null];
            }
            $backups = is_array($customer['two_factor_backup_codes'] ?? null) ? $customer['two_factor_backup_codes'] : [];
            $norm = strtoupper(trim($totpCode));
            foreach ($backups as $idx => $entry) {
                $hash = is_array($entry) ? (string)($entry['hash'] ?? '') : (string)$entry;
                $used = is_array($entry) ? !empty($entry['used']) : false;
                if (!$used && $hash !== '' && password_verify($norm, $hash)) {
                    return ['ok' => true, 'used_backup_index' => $idx];
                }
            }
        }
        return ['ok' => false, 'used_backup_index' => null];
    }

    public static function login(string $email, string $password, string $totpCode = ''): array {
        $customer = self::findByEmail($email);
        if (!$customer || !password_verify($password, (string)($customer['password_hash'] ?? ''))) {
            return ['success' => false, 'message' => 'E-Mail-Adresse oder Passwort ungültig.'];
        }

        if (!empty($customer['two_factor_enabled'])) {
            $totpCode = trim($totpCode);
            if ($totpCode === '') {
                return [
                    'success'      => false,
                    'requires_2fa' => true,
                    'message'      => 'Bitte gib deinen 6-stelligen 2FA-Authenticator-Code oder einen Backup-Code ein.',
                ];
            }
            $chk = self::verifyCredentials($customer, '', $totpCode);
            if (empty($chk['ok'])) {
                return [
                    'success'      => false,
                    'requires_2fa' => true,
                    'message'      => 'Der eingegebene 2FA-Code ist ungültig.',
                ];
            }
            if ($chk['used_backup_index'] !== null) {
                self::consumeBackupCode($customer['id'], (int)$chk['used_backup_index']);
            }
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['shop_customer_id'] = (string)$customer['id'];
        }
        return ['success' => true, 'customer' => self::sanitizeForClient($customer)];
    }

    public static function logout(): void {
        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION['shop_customer_id']);
        }
    }

    protected static function consumeBackupCode(string $customerId, int $index): void {
        $customers = self::getCustomers();
        foreach ($customers as &$c) {
            if (($c['id'] ?? '') === $customerId && isset($c['two_factor_backup_codes'][$index])) {
                if (is_array($c['two_factor_backup_codes'][$index])) {
                    $c['two_factor_backup_codes'][$index]['used'] = true;
                } else {
                    unset($c['two_factor_backup_codes'][$index]);
                    $c['two_factor_backup_codes'] = array_values($c['two_factor_backup_codes']);
                }
                break;
            }
        }
        unset($c);
        self::saveCustomers($customers);
    }

    public static function updateProfile(string $customerId, array $input): array {
        $customers = self::getCustomers();
        $targetIdx = null;
        foreach ($customers as $idx => $c) {
            if (($c['id'] ?? '') === $customerId) {
                $targetIdx = $idx;
                break;
            }
        }
        if ($targetIdx === null) {
            return ['success' => false, 'message' => 'Kundenkonto nicht gefunden.'];
        }
        $customer = $customers[$targetIdx];

        $curPassword = (string)($input['current_password'] ?? '');
        $totpCode = trim((string)($input['totp_code'] ?? ''));
        $auth = self::verifyCredentials($customer, $curPassword, $totpCode);
        if (empty($auth['ok'])) {
            $hint = !empty($customer['two_factor_enabled'])
                ? 'Zur Bestätigung ist dein aktuelles Passwort oder ein gültiger 2FA-Code erforderlich.'
                : 'Zur Bestätigung deiner Änderungen ist die Eingabe deines aktuellen Passworts erforderlich.';
            return ['success' => false, 'message' => $hint];
        }
        if ($auth['used_backup_index'] !== null) {
            if (is_array($customer['two_factor_backup_codes'][$auth['used_backup_index']] ?? null)) {
                $customer['two_factor_backup_codes'][$auth['used_backup_index']]['used'] = true;
            }
        }

        $newName = trim((string)($input['name'] ?? $customer['name']));
        $newEmail = strtolower(trim((string)($input['email'] ?? $customer['email'])));
        if ($newName === '' || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Bitte gib einen gültigen Namen und eine gültige E-Mail-Adresse an.'];
        }
        foreach ($customers as $otherIdx => $other) {
            if ($otherIdx !== $targetIdx && strtolower((string)($other['email'] ?? '')) === $newEmail) {
                return ['success' => false, 'message' => 'Diese E-Mail-Adresse wird bereits von einem anderen Konto verwendet.'];
            }
        }

        $newPassword = (string)($input['new_password'] ?? '');
        if ($newPassword !== '') {
            if (strlen($newPassword) < 8) {
                return ['success' => false, 'message' => 'Das neue Passwort muss mindestens 8 Zeichen lang sein.'];
            }
            $customer['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $customer['name'] = $newName;
        $customer['email'] = $newEmail;
        if (isset($input['street'])) $customer['street'] = trim((string)$input['street']);
        if (isset($input['zip'])) $customer['zip'] = trim((string)$input['zip']);
        if (isset($input['city'])) $customer['city'] = trim((string)$input['city']);
        if (isset($input['country'])) $customer['country'] = trim((string)$input['country']) ?: 'Deutschland';
        if (isset($input['company'])) $customer['company'] = trim((string)$input['company']);
        if (isset($input['vat_id'])) $customer['vat_id'] = preg_replace('/\s+/', '', strtoupper(trim((string)$input['vat_id'])));
        $customer['updated_at'] = date('Y-m-d H:i:s');

        $customers[$targetIdx] = $customer;
        if (!self::saveCustomers($customers)) {
            return ['success' => false, 'message' => 'Änderungen konnten nicht gespeichert werden.'];
        }

        return ['success' => true, 'customer' => self::sanitizeForClient($customer), 'message' => 'Kontodaten erfolgreich aktualisiert.'];
    }

    public static function beginTotpSetup(string $customerId, string $issuer = 'WeaveCMS Shop'): array {
        $customer = self::findById($customerId);
        if (!$customer || !class_exists('TotpManager')) {
            return ['success' => false, 'message' => '2FA-Setup nicht verfügbar.'];
        }
        $secret = TotpManager::generateSecret();
        $label = (string)($customer['email'] ?? $customer['name'] ?? 'customer');
        $uri = TotpManager::getOtpAuthUrl($label, $secret, $issuer);
        $qrSvg = TotpManager::generateQrSvg($uri, 180);

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['shop_2fa_pending_secret'] = $secret;
        }

        return [
            'success' => true,
            'secret'  => $secret,
            'uri'     => $uri,
            'qr_svg'  => $qrSvg,
        ];
    }

    public static function enableTotp(string $customerId, string $secret, string $code, string $currentPassword): array {
        if (!class_exists('TotpManager')) {
            return ['success' => false, 'message' => 'TotpManager nicht verfügbar.'];
        }
        $customers = self::getCustomers();
        $targetIdx = null;
        foreach ($customers as $idx => $c) {
            if (($c['id'] ?? '') === $customerId) {
                $targetIdx = $idx;
                break;
            }
        }
        if ($targetIdx === null) {
            return ['success' => false, 'message' => 'Kundenkonto nicht gefunden.'];
        }
        $customer = $customers[$targetIdx];

        if (!password_verify($currentPassword, (string)($customer['password_hash'] ?? ''))) {
            return ['success' => false, 'message' => 'Bitte bestätige die 2FA-Aktivierung mit deinem aktuellen Passwort.'];
        }
        if ($secret === '' || !TotpManager::verifyCode($secret, $code)) {
            return ['success' => false, 'message' => 'Der eingegebene 6-stellige Authenticator-Code ist ungültig.'];
        }

        $plainBackups = TotpManager::generateBackupCodes(8);
        $hashedBackups = [];
        foreach ($plainBackups as $bCode) {
            $hashedBackups[] = [
                'hash' => password_hash(strtoupper($bCode), PASSWORD_DEFAULT),
                'used' => false,
            ];
        }

        $customer['two_factor_enabled'] = true;
        $customer['two_factor_secret'] = $secret;
        $customer['two_factor_backup_codes'] = $hashedBackups;
        $customer['updated_at'] = date('Y-m-d H:i:s');
        $customers[$targetIdx] = $customer;
        self::saveCustomers($customers);

        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION['shop_2fa_pending_secret']);
        }

        return [
            'success'      => true,
            'backup_codes' => $plainBackups,
            'customer'     => self::sanitizeForClient($customer),
            'message'      => '2FA erfolgreich aktiviert! Bitte sichere deine Notfall-Backup-Codes.',
        ];
    }

    public static function disableTotp(string $customerId, string $passwordOrCode): array {
        $customers = self::getCustomers();
        $targetIdx = null;
        foreach ($customers as $idx => $c) {
            if (($c['id'] ?? '') === $customerId) {
                $targetIdx = $idx;
                break;
            }
        }
        if ($targetIdx === null) {
            return ['success' => false, 'message' => 'Kundenkonto nicht gefunden.'];
        }
        $customer = $customers[$targetIdx];
        $auth = self::verifyCredentials($customer, $passwordOrCode, $passwordOrCode);
        if (empty($auth['ok'])) {
            return ['success' => false, 'message' => 'Zum Deaktivieren ist dein Passwort oder ein gültiger 2FA-Code erforderlich.'];
        }

        $customer['two_factor_enabled'] = false;
        $customer['two_factor_secret'] = '';
        $customer['two_factor_backup_codes'] = [];
        $customer['updated_at'] = date('Y-m-d H:i:s');
        $customers[$targetIdx] = $customer;
        self::saveCustomers($customers);

        return ['success' => true, 'customer' => self::sanitizeForClient($customer), 'message' => '2FA wurde deaktiviert.'];
    }

    public static function syncWishlist(string $customerId, array $productIds, bool $replace = false): array {
        $customers = self::getCustomers();
        foreach ($customers as &$c) {
            if (($c['id'] ?? '') === $customerId) {
                $existing = is_array($c['wishlist'] ?? null) ? $c['wishlist'] : [];
                $incoming = array_values(array_unique(array_filter(array_map('strval', $productIds))));
                $c['wishlist'] = $replace ? $incoming : array_values(array_unique(array_merge($existing, $incoming)));
                $c['updated_at'] = date('Y-m-d H:i:s');
                self::saveCustomers($customers);
                return $c['wishlist'];
            }
        }
        unset($c);
        return [];
    }

    public static function toggleWishlistItem(string $customerId, string $productId): array {
        $customers = self::getCustomers();
        foreach ($customers as &$c) {
            if (($c['id'] ?? '') === $customerId) {
                $list = is_array($c['wishlist'] ?? null) ? $c['wishlist'] : [];
                if (in_array($productId, $list, true)) {
                    $list = array_values(array_filter($list, fn($x) => $x !== $productId));
                    $added = false;
                } else {
                    $list[] = $productId;
                    $added = true;
                }
                $c['wishlist'] = $list;
                $c['updated_at'] = date('Y-m-d H:i:s');
                self::saveCustomers($customers);
                return ['success' => true, 'added' => $added, 'wishlist' => $list];
            }
        }
        unset($c);
        return ['success' => false, 'added' => false, 'wishlist' => []];
    }
}
