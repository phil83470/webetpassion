<?php
declare(strict_types=1);

/**
 * Moteur centralisé d'essai gratuit 7 jours — Web & Passion
 * Environnement cible : o2switch (PHP 8.x, SQLite PDO avec repli JSON verrouillé).
 */

const WP_TRIAL_DAYS = 7;
const WP_ADMIN_EMAIL = 'bonjour@webetpassion.fr';
const WP_SITE_BASE_URL = 'https://webetpassion.fr';

// En-têtes anti-cache systématiques pour éviter tout conflit avec LiteSpeed (o2switch)
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

function wp_trial_apps_catalog(): array
{
    return [
        'calculateur-devis' => [
            'slug'      => 'calculateur-devis',
            'label'     => 'Calculateur de Devis Express',
            'price'     => '190 €',
            'path'      => '/apps/calculateur-devis/index.php',
            'buy_url'   => '../../contact.html?app=Calculateur+de+Devis+Express',
        ],
        'carte-visite-qr' => [
            'slug'      => 'carte-visite-qr',
            'label'     => 'Carte de Visite Digitale & QR Code Pro',
            'price'     => '89 €',
            'path'      => '/apps/carte-visite-qr/index.php',
            'buy_url'   => '../../contact.html?app=Carte+de+Visite+Digitale+%26+QR+Code+Pro',
        ],
        'cryptaedre' => [
            'slug'      => 'cryptaedre',
            'label'     => 'Cryptaedre — Coffre-Fort Zero-Knowledge',
            'price'     => '150 €',
            'path'      => '/cryptaedre/index.html',
            'buy_url'   => '../../contact.html?app=Cryptaedre',
        ],
    ];
}

function wp_trial_data_dir(): string
{
    $dir = is_dir('/home/jiph2812') ? '/home/jiph2812/trial_data_webetpassion' : (__DIR__ . '/data');
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    return $dir;
}

function wp_clean_input(string $value, int $maxLen = 200): string
{
    $cleaned = strip_tags(trim($value));
    $cleaned = str_replace(["\r", "\n", "\0"], ' ', $cleaned);
    $cleaned = preg_replace('/\s+/u', ' ', $cleaned) ?? $cleaned;
    if (function_exists('mb_substr')) {
        return mb_substr($cleaned, 0, $maxLen, 'UTF-8');
    }
    return substr($cleaned, 0, $maxLen);
}

function wp_esc(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function wp_client_ip_hash(): string
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return hash('sha256', $ip . '|wp_trial_salt_2026');
}

function wp_trial_pdo(): ?PDO
{
    if (!extension_loaded('pdo_sqlite')) {
        return null;
    }

    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dbPath = wp_trial_data_dir() . '/trials.sqlite';
    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS trials (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            token TEXT NOT NULL UNIQUE,
            app_slug TEXT NOT NULL,
            prenom TEXT NOT NULL,
            nom TEXT NOT NULL,
            email TEXT NOT NULL,
            entreprise TEXT NOT NULL,
            adresse TEXT NOT NULL,
            telephone TEXT NOT NULL DEFAULT "",
            created_at INTEGER NOT NULL,
            expires_at INTEGER NOT NULL,
            ip_hash TEXT NOT NULL
        )'
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_trials_token ON trials(token)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_trials_email_app ON trials(email, app_slug)');

    return $pdo;
}

function wp_trial_json_read(): array
{
    $file = wp_trial_data_dir() . '/trials.json';
    if (!is_file($file)) {
        return [];
    }
    $fp = @fopen($file, 'rb');
    if (!$fp) {
        return [];
    }
    flock($fp, LOCK_SH);
    $raw = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    $data = json_decode((string)$raw, true);
    return is_array($data) ? $data : [];
}

function wp_trial_json_write(array $rows): bool
{
    $file = wp_trial_data_dir() . '/trials.json';
    $fp = @fopen($file, 'cb');
    if (!$fp) {
        return false;
    }
    flock($fp, LOCK_EX);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode(array_values($rows), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return true;
}

function wp_count_recent_ip_trials(string $ipHash): int
{
    $since = time() - 3600;
    $pdo = wp_trial_pdo();
    if ($pdo instanceof PDO) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM trials WHERE ip_hash = :ip AND created_at >= :since');
        $stmt->execute([':ip' => $ipHash, ':since' => $since]);
        return (int)$stmt->fetchColumn();
    }

    $count = 0;
    foreach (wp_trial_json_read() as $row) {
        if (($row['ip_hash'] ?? '') === $ipHash && (int)($row['created_at'] ?? 0) >= $since) {
            $count++;
        }
    }
    return $count;
}

function wp_find_active_trial_by_email(string $email, string $appSlug): ?array
{
    $now = time();
    $normalized = strtolower($email);
    $pdo = wp_trial_pdo();
    if ($pdo instanceof PDO) {
        $stmt = $pdo->prepare(
            'SELECT * FROM trials WHERE LOWER(email) = :email AND app_slug = :app AND expires_at > :now ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([':email' => $normalized, ':app' => $appSlug, ':now' => $now]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    foreach (array_reverse(wp_trial_json_read()) as $row) {
        if (
            strtolower((string)($row['email'] ?? '')) === $normalized &&
            ($row['app_slug'] ?? '') === $appSlug &&
            (int)($row['expires_at'] ?? 0) > $now
        ) {
            return $row;
        }
    }
    return null;
}

function wp_create_trial(array $input): array
{
    $now = time();
    $expiresAt = $now + (WP_TRIAL_DAYS * 86400);
    $ipHash = wp_client_ip_hash();

    $existing = wp_find_active_trial_by_email($input['email'], $input['app_slug']);
    if ($existing !== null) {
        return $existing;
    }

    if (wp_count_recent_ip_trials($ipHash) >= 5) {
        throw new RuntimeException('Trop de demandes d’essai depuis cette connexion. Merci de réessayer dans une heure.');
    }

    $token = bin2hex(random_bytes(32));
    $record = [
        'token'      => $token,
        'app_slug'   => $input['app_slug'],
        'prenom'     => $input['prenom'],
        'nom'        => $input['nom'],
        'email'      => $input['email'],
        'entreprise' => $input['entreprise'],
        'adresse'    => $input['adresse'],
        'telephone'  => $input['telephone'] ?? '',
        'created_at' => $now,
        'expires_at' => $expiresAt,
        'ip_hash'    => $ipHash,
    ];

    $pdo = wp_trial_pdo();
    if ($pdo instanceof PDO) {
        $stmt = $pdo->prepare(
            'INSERT INTO trials (token, app_slug, prenom, nom, email, entreprise, adresse, telephone, created_at, expires_at, ip_hash)
             VALUES (:token, :app_slug, :prenom, :nom, :email, :entreprise, :adresse, :telephone, :created_at, :expires_at, :ip_hash)'
        );
        $stmt->execute([
            ':token'      => $record['token'],
            ':app_slug'   => $record['app_slug'],
            ':prenom'     => $record['prenom'],
            ':nom'        => $record['nom'],
            ':email'      => $record['email'],
            ':entreprise' => $record['entreprise'],
            ':adresse'    => $record['adresse'],
            ':telephone'  => $record['telephone'],
            ':created_at' => $record['created_at'],
            ':expires_at' => $record['expires_at'],
            ':ip_hash'    => $record['ip_hash'],
        ]);
        return $record;
    }

    $rows = wp_trial_json_read();
    $rows[] = $record;
    if (!wp_trial_json_write($rows)) {
        throw new RuntimeException('Impossible d’enregistrer votre essai pour le moment.');
    }
    return $record;
}

function wp_verify_trial(?string $token, string $expectedApp): array
{
    $token = trim((string)$token);
    if ($token === '') {
        return ['status' => 'missing', 'trial' => null];
    }

    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return ['status' => 'invalid', 'trial' => null];
    }

    $found = null;
    $pdo = wp_trial_pdo();
    if ($pdo instanceof PDO) {
        $stmt = $pdo->prepare('SELECT * FROM trials WHERE token = :token AND app_slug = :app LIMIT 1');
        $stmt->execute([':token' => $token, ':app' => $expectedApp]);
        $row = $stmt->fetch();
        if (is_array($row)) {
            $found = $row;
        }
    } else {
        foreach (wp_trial_json_read() as $row) {
            if (($row['token'] ?? '') === $token && ($row['app_slug'] ?? '') === $expectedApp) {
                $found = $row;
                break;
            }
        }
    }

    if ($found === null) {
        return ['status' => 'invalid', 'trial' => null];
    }

    if (time() > (int)($found['expires_at'] ?? 0)) {
        return ['status' => 'expired', 'trial' => $found];
    }

    return ['status' => 'valid', 'trial' => $found];
}

function wp_build_app_url(string $appSlug, string $token): string
{
    $catalog = wp_trial_apps_catalog();
    $path = $catalog[$appSlug]['path'] ?? '/applications.html';
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    $isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['127.0.0.1', 'localhost'], true);

    if ($isLocal && $host !== '') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        return $scheme . '://' . $host . $path . '?trial=' . rawurlencode($token);
    }

    return WP_SITE_BASE_URL . $path . '?trial=' . rawurlencode($token);
}

function wp_trial_cookie_name(string $appSlug): string
{
    return 'wp_trial_' . preg_replace('/[^a-z0-9_]/', '_', strtolower($appSlug));
}

function wp_set_trial_cookie(string $appSlug, string $token, int $expiresAt): void
{
    if (headers_sent()) {
        return;
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    setcookie(wp_trial_cookie_name($appSlug), $token, [
        'expires'  => $expiresAt,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function wp_clear_trial_cookie(string $appSlug): void
{
    if (headers_sent()) {
        return;
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    setcookie(wp_trial_cookie_name($appSlug), '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/**
 * Résout et vérifie le jeton d'essai depuis GET (?trial= ou ?token=), POST ou Cookie sécurisé.
 */
function wp_resolve_trial(string $expectedApp): array
{
    $urlToken = trim((string)($_GET['trial'] ?? $_GET['token'] ?? $_POST['trial_token'] ?? ''));
    $cookieName = wp_trial_cookie_name($expectedApp);
    $cookieToken = trim((string)($_COOKIE[$cookieName] ?? ''));

    $token = $urlToken !== '' ? $urlToken : $cookieToken;
    $check = wp_verify_trial($token, $expectedApp);

    if ($check['status'] === 'valid' && is_array($check['trial'])) {
        if ($cookieToken !== $token) {
            wp_set_trial_cookie($expectedApp, $token, (int)$check['trial']['expires_at']);
        }
    } elseif (($check['status'] === 'invalid' || $check['status'] === 'expired') && $urlToken === '' && $cookieToken !== '') {
        // Si un vieux cookie est invalide, on le nettoie tout en conservant le statut
        if ($check['status'] === 'invalid') {
            wp_clear_trial_cookie($expectedApp);
        }
    }

    $check['token'] = $token;
    return $check;
}

/**
 * Met à jour les coordonnées du prospect pour un essai actif.
 */
function wp_update_trial_profile(string $token, string $expectedApp, array $fields): ?array
{
    $check = wp_verify_trial($token, $expectedApp);
    if ($check['status'] !== 'valid' || !is_array($check['trial'])) {
        return null;
    }

    $prenom     = wp_clean_input((string)($fields['prenom'] ?? ''), 120);
    $nom        = wp_clean_input((string)($fields['nom'] ?? ''), 120);
    $email      = wp_clean_input((string)($fields['email'] ?? ''), 120);
    $entreprise = wp_clean_input((string)($fields['entreprise'] ?? ''), 120);
    $adresse    = wp_clean_input((string)($fields['adresse'] ?? ''), 120);
    $telephone  = wp_clean_input((string)($fields['telephone'] ?? ''), 120);

    if ($prenom === '' || $nom === '' || $entreprise === '' || $adresse === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return null;
    }

    $pdo = wp_trial_pdo();
    if ($pdo instanceof PDO) {
        $stmt = $pdo->prepare(
            'UPDATE trials SET prenom = :prenom, nom = :nom, email = :email, entreprise = :entreprise, adresse = :adresse, telephone = :telephone
             WHERE token = :token AND app_slug = :app'
        );
        $stmt->execute([
            ':prenom'     => $prenom,
            ':nom'        => $nom,
            ':email'      => $email,
            ':entreprise' => $entreprise,
            ':adresse'    => $adresse,
            ':telephone'  => $telephone,
            ':token'      => $token,
            ':app'        => $expectedApp,
        ]);
        $updated = wp_verify_trial($token, $expectedApp);
        return $updated['trial'] ?? null;
    }

    $rows = wp_trial_json_read();
    $updatedRow = null;
    foreach ($rows as &$row) {
        if (($row['token'] ?? '') === $token && ($row['app_slug'] ?? '') === $expectedApp) {
            $row['prenom']     = $prenom;
            $row['nom']        = $nom;
            $row['email']      = $email;
            $row['entreprise'] = $entreprise;
            $row['adresse']    = $adresse;
            $row['telephone']  = $telephone;
            $updatedRow = $row;
            break;
        }
    }
    unset($row);

    if ($updatedRow !== null) {
        wp_trial_json_write($rows);
    }
    return $updatedRow;
}

/**
 * Envoi d'e-mail avec en-têtes propres anti-spam.
 * Structure isolée : si vous installez PHPMailer + SMTP o2switch plus tard,
 * il suffit de remplacer l'appel mail() ci-dessous sans toucher aux pages.
 */
function wp_send_mail(string $to, string $subject, string $body, string $replyTo = WP_ADMIN_EMAIL): bool
{
    $safeTo = str_replace(["\r", "\n"], '', trim($to));
    $safeReplyTo = str_replace(["\r", "\n"], '', trim($replyTo));
    if (!filter_var($safeTo, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $headers .= "Content-Transfer-Encoding: 8bit\r\n";
    $headers .= 'From: Web & Passion <' . WP_ADMIN_EMAIL . ">\r\n";
    if (filter_var($safeReplyTo, FILTER_VALIDATE_EMAIL)) {
        $headers .= 'Reply-To: ' . $safeReplyTo . "\r\n";
    }
    $headers .= 'X-Mailer: PHP/' . phpversion() . "\r\n";

    return @mail($safeTo, $encodedSubject, $body, $headers);
}

function wp_send_trial_emails(array $trial, string $accessUrl): void
{
    $catalog = wp_trial_apps_catalog();
    $appLabel = $catalog[$trial['app_slug']]['label'] ?? $trial['app_slug'];
    $expiresFormatted = date('d/m/Y à H:i', (int)$trial['expires_at']);

    // 1. E-mail au prospect avec son lien d'accès direct
    $prospectSubject = 'Votre accès essai gratuit 7 jours — ' . $appLabel;
    $prospectBody  = "Bonjour {$trial['prenom']} {$trial['nom']},\r\n\r\n";
    $prospectBody .= "Votre essai gratuit de 7 jours pour « {$appLabel} » est activé.\r\n\r\n";
    $prospectBody .= "Lien d'accès direct (pré-configuré avec vos coordonnées) :\r\n";
    $prospectBody .= "{$accessUrl}\r\n\r\n";
    $prospectBody .= "Entreprise : {$trial['entreprise']}\r\n";
    $prospectBody .= "Date d'expiration : {$expiresFormatted}\r\n\r\n";
    $prospectBody .= "Cet essai est sans engagement et sans abonnement.\r\n";
    $prospectBody .= "Si vous souhaitez commander la licence complète ou poser une question, répondez directement à cet e-mail.\r\n\r\n";
    $prospectBody .= "Web & Passion — https://webetpassion.fr\r\n";

    wp_send_mail($trial['email'], $prospectSubject, $prospectBody, WP_ADMIN_EMAIL);

    // 2. Notification à l'administrateur
    $adminSubject = "[Essai 7j activé] {$appLabel} — {$trial['entreprise']}";
    $adminBody  = "Nouvel essai 7 jours activé automatiquement :\r\n\r\n";
    $adminBody .= "Application : {$appLabel}\r\n";
    $adminBody .= "Prospect    : {$trial['prenom']} {$trial['nom']}\r\n";
    $adminBody .= "Entreprise  : {$trial['entreprise']}\r\n";
    $adminBody .= "E-mail      : {$trial['email']}\r\n";
    if (!empty($trial['telephone'])) {
        $adminBody .= "Téléphone   : {$trial['telephone']}\r\n";
    }
    $adminBody .= "Adresse     : {$trial['adresse']}\r\n";
    $adminBody .= "Expire le   : {$expiresFormatted}\r\n";
    $adminBody .= "Lien actif  : {$accessUrl}\r\n";

    wp_send_mail(WP_ADMIN_EMAIL, $adminSubject, $adminBody, $trial['email']);
}
