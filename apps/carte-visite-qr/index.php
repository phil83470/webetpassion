<?php
declare(strict_types=1);

require_once __DIR__ . '/../trial/trial-core.php';

$trialCheck = wp_resolve_trial('carte-visite-qr');
$token = $trialCheck['token'];
$trialStatus = $trialCheck['status'];
$trial = $trialCheck['trial'];

$isBlocked = ($trialStatus === 'expired' || $trialStatus === 'invalid');
$isTrialActive = ($trialStatus === 'valid' && is_array($trial));

$profileStatusMsg = '';
$profileStatusType = '';

if ($isTrialActive && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_profile') {
    $updated = wp_update_trial_profile($token, 'carte-visite-qr', [
        'prenom'     => $_POST['profile_prenom'] ?? '',
        'nom'        => $_POST['profile_nom'] ?? '',
        'email'      => $_POST['profile_email'] ?? '',
        'entreprise' => $_POST['profile_entreprise'] ?? '',
        'adresse'    => $_POST['profile_adresse'] ?? '',
        'telephone'  => $_POST['profile_telephone'] ?? '',
    ]);
    if ($updated !== null) {
        $trial = $updated;
        $profileStatusMsg = 'Votre carte de visite a bien été mise à jour et sauvegardée.';
        $profileStatusType = 'success';
    } else {
        $profileStatusMsg = 'Merci de renseigner tous les champs obligatoires avec un e-mail valide.';
        $profileStatusType = 'error';
    }
}

// Profil affiché : 100 % personnalisé avec les données du prospect en essai,
// ou exemple neutre (zéro coordonnée personnelle de l'éditeur).
$profile = $isTrialActive ? [
    'prenom'     => $trial['prenom'],
    'nom'        => $trial['nom'],
    'fullName'   => trim($trial['prenom'] . ' ' . $trial['nom']),
    'entreprise' => $trial['entreprise'],
    'titre'      => 'Dirigeant / Professionnel',
    'telephone'  => $trial['telephone'] ?: '06 00 00 00 00',
    'email'      => $trial['email'],
    'adresse'    => $trial['adresse'],
    'url'        => wp_build_app_url('carte-visite-qr', $token),
    'slug'       => preg_replace('/[^a-z0-9-]+/i', '-', strtolower(trim($trial['prenom'] . '-' . $trial['nom']))) ?: 'contact',
] : [
    'prenom'     => 'Camille',
    'nom'        => 'Martin',
    'fullName'   => 'Camille Martin',
    'entreprise' => 'Atelier Martin Rénovation',
    'titre'      => 'Artisan &amp; Dirigeant (Exemple)',
    'telephone'  => '06 12 34 56 78',
    'email'      => 'contact@exemple-entreprise.fr',
    'adresse'    => '12 rue de la République, 83470 Saint-Maximin',
    'url'        => 'https://webetpassion.fr/apps/carte-visite-qr/',
    'slug'       => 'camille-martin-exemple',
];

// Téléchargement direct du fichier vCard (.vcf) avec les données du profil actif
if (!$isBlocked && isset($_GET['action']) && $_GET['action'] === 'vcard') {
    $safeFile = trim($profile['slug'], '-') ?: 'contact';
    header('Content-Type: text/vcard; charset=utf-8');
    header('Content-Disposition: attachment; filename="contact-' . $safeFile . '.vcf"');

    $vClean = static function (string $s): string {
        return str_replace(["\r", "\n", ';'], [' ', ' ', ','], $s);
    };

    echo "BEGIN:VCARD\r\n";
    echo "VERSION:3.0\r\n";
    echo 'N:' . $vClean($profile['nom']) . ';' . $vClean($profile['prenom']) . ";;;\r\n";
    echo 'FN:' . $vClean($profile['fullName']) . "\r\n";
    echo 'ORG:' . $vClean($profile['entreprise']) . "\r\n";
    echo 'TEL;TYPE=CELL:' . $vClean($profile['telephone']) . "\r\n";
    echo 'EMAIL:' . $vClean($profile['email']) . "\r\n";
    echo 'URL:' . $vClean($profile['url']) . "\r\n";
    echo 'ADR;TYPE=WORK:;;' . $vClean($profile['adresse']) . ";;;;France\r\n";
    echo "END:VCARD\r\n";
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carte de Visite Digitale &amp; QR Code Pro<?= $isTrialActive ? ' — ' . wp_esc($profile['entreprise']) : '' ?></title>
    <meta name="description" content="Démonstration interactive d'une carte de visite digitale professionnelle avec fiche vCard et QR Code haute définition.">
    <meta name="robots" content="index, follow">
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#1e3a8a">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header class="app-header">
        <div class="header-container">
            <a href="../../applications.html" class="brand-logo">
                <?= $isTrialActive ? wp_esc($profile['entreprise']) : 'Carte Digitale QR' ?>
                <span><?= $isTrialActive ? 'Essai 7j' : 'Démo' ?></span>
            </a>

            <button class="burger-btn" id="burgerBtn" aria-label="Ouvrir le menu" aria-expanded="false">
                <span class="burger-line"></span>
                <span class="burger-line"></span>
                <span class="burger-line"></span>
            </button>

            <nav class="app-nav" id="appNav">
                <ul>
                    <li><a href="../../applications.html">Applications</a></li>
                    <li><a href="../essai.php?app=carte-visite-qr">Essai 7 jours</a></li>
                    <li><button type="button" id="installPwaBtn" class="btn-pwa-install" hidden>Installer sur mobile</button></li>
                    <li><a href="../../contact.html?app=Carte+de+Visite+Digitale+%26+QR+Code+Pro" class="nav-cta">Acheter cette App (89 €)</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="app-main">
        <?php if ($isBlocked): ?>
            <section class="trial-gate-card" role="region" aria-label="Accès essai expiré ou invalide">
                <h2><?= $trialStatus === 'expired' ? 'Votre essai gratuit de 7 jours est terminé' : 'Lien d’essai invalide ou introuvable' ?></h2>
                <p>
                    <?= $trialStatus === 'expired'
                        ? 'La période d’évaluation de 7 jours pour votre Carte de Visite Digitale a expiré. Commandez votre licence complète (89 €, paiement unique) ou activez un nouvel essai.'
                        : 'Ce jeton d’accès n’est pas reconnu. Activez votre essai gratuit de 7 jours pour générer une carte personnalisée à votre nom.' ?>
                </p>
                <div class="trial-gate-actions">
                    <a href="../../contact.html?app=Carte+de+Visite+Digitale+%26+QR+Code+Pro" class="trial-gate-btn">Commander l’application (89 €)</a>
                    <a href="../essai.php?app=carte-visite-qr" class="trial-gate-btn secondary">Activer un essai 7 jours</a>
                </div>
            </section>
        <?php else: ?>
            <?php if ($isTrialActive): ?>
                <div class="trial-banner" role="status">
                    <div>
                        <strong>Essai gratuit actif :</strong> <?= wp_esc($profile['entreprise']) ?> — Expire le <strong><?= date('d/m/Y à H:i', (int)$trial['expires_at']) ?></strong>.
                    </div>
                    <a href="../../contact.html?app=Carte+de+Visite+Digitale+%26+QR+Code+Pro" class="trial-banner-cta">Commander la licence (89 €) →</a>
                </div>

                <?php if ($profileStatusMsg !== ''): ?>
                    <div class="trial-banner" role="alert">
                        <strong><?= wp_esc($profileStatusMsg) ?></strong>
                    </div>
                <?php endif; ?>

                <details class="trial-profile-edit">
                    <summary>Modifier &amp; sauvegarder ma carte de visite</summary>
                    <form method="POST" action="index.php?trial=<?= rawurlencode($token) ?>" class="trial-profile-form">
                        <input type="hidden" name="action" value="save_profile">
                        <input type="hidden" name="trial_token" value="<?= wp_esc($token) ?>">
                        <div class="trial-edit-grid">
                            <label>Prénom * <input type="text" name="profile_prenom" value="<?= wp_esc($trial['prenom']) ?>" required></label>
                            <label>Nom * <input type="text" name="profile_nom" value="<?= wp_esc($trial['nom']) ?>" required></label>
                            <label>Entreprise * <input type="text" name="profile_entreprise" value="<?= wp_esc($trial['entreprise']) ?>" required></label>
                            <label>E-mail * <input type="email" name="profile_email" value="<?= wp_esc($trial['email']) ?>" required></label>
                            <label>Téléphone <input type="tel" name="profile_telephone" value="<?= wp_esc($trial['telephone'] ?? '') ?>"></label>
                            <label>Adresse * <input type="text" name="profile_adresse" value="<?= wp_esc($trial['adresse']) ?>" required></label>
                        </div>
                        <button type="submit" class="trial-banner-cta">Enregistrer mes modifications</button>
                    </form>
                </details>
            <?php else: ?>
                <div class="trial-banner" role="status">
                    <div>
                        <strong>Aperçu avec profil fictif :</strong> générez votre propre carte &amp; QR Code avec vos coordonnées pendant 7 jours gratuits.
                    </div>
                    <a href="../essai.php?app=carte-visite-qr" class="trial-banner-cta">Personnaliser ma carte (7j gratuits) →</a>
                </div>
            <?php endif; ?>

            <section class="intro-banner">
                <h1>Carte de Visite Digitale &amp; QR Code Pro</h1>
                <p>Voici la fiche interactive que vos clients ouvrent en scannant votre QR Code sur votre véhicule, devis ou vitrine.</p>
            </section>

            <div class="card-demo-layout">
                <section class="vcard-container" aria-label="Aperçu de la carte de visite digitale">
                    <article class="digital-card">
                        <div class="card-cover">
                            <span class="pro-badge"><?= wp_esc($profile['entreprise']) ?></span>
                        </div>

                        <div class="card-avatar-wrap">
                            <img src="../../assets/logo-web-passion.webp" alt="Logo <?= wp_esc($profile['entreprise']) ?>" class="card-avatar" width="110" height="110">
                        </div>

                        <div class="card-identity">
                            <h2><?= wp_esc($profile['fullName']) ?></h2>
                            <p class="card-title"><?= wp_esc(html_entity_decode($profile['titre'], ENT_QUOTES, 'UTF-8')) ?></p>
                            <p class="card-company"><?= wp_esc($profile['entreprise']) ?></p>
                        </div>

                        <div class="card-primary-action">
                            <a href="index.php?action=vcard<?= $isTrialActive ? '&amp;trial=' . rawurlencode($token) : '' ?>" id="saveContactLink" class="btn-add-contact">
                                <span class="btn-icon">👤</span>
                                <span>Ajouter à mes contacts (.vcf)</span>
                            </a>
                            <small class="hint-text">Enregistre nom, numéro, e-mail et adresse en 1 clic</small>
                        </div>

                        <div class="card-quick-actions">
                            <a href="tel:<?= wp_esc(preg_replace('/\s+/', '', $profile['telephone'])) ?>" class="quick-btn btn-call" aria-label="Appeler <?= wp_esc($profile['fullName']) ?>">
                                <span class="action-emoji">📞</span>
                                <span class="action-label">Appeler</span>
                            </a>
                            <a href="mailto:<?= wp_esc($profile['email']) ?>" class="quick-btn btn-email" aria-label="Envoyer un e-mail">
                                <span class="action-emoji">✉️</span>
                                <span class="action-label">E-mail</span>
                            </a>
                            <a href="../../applications.html" class="quick-btn btn-site" aria-label="Voir les applications">
                                <span class="action-emoji">🌐</span>
                                <span class="action-label">Site Web</span>
                            </a>
                            <button type="button" id="shareBtn" class="quick-btn btn-share" aria-label="Partager cette carte">
                                <span class="action-emoji">📤</span>
                                <span class="action-label">Partager</span>
                            </button>
                        </div>

                        <div class="card-details-list">
                            <div class="detail-item">
                                <span class="detail-icon">📍</span>
                                <div class="detail-content">
                                    <strong>Adresse</strong>
                                    <span><?= wp_esc($profile['adresse']) ?></span>
                                </div>
                            </div>

                            <div class="detail-item">
                                <span class="detail-icon">✉️</span>
                                <div class="detail-content">
                                    <strong>E-mail</strong>
                                    <span><?= wp_esc($profile['email']) ?></span>
                                </div>
                            </div>

                            <div class="detail-item">
                                <span class="detail-icon">📞</span>
                                <div class="detail-content">
                                    <strong>Téléphone</strong>
                                    <span><?= wp_esc($profile['telephone']) ?></span>
                                </div>
                            </div>
                        </div>
                    </article>
                </section>

                <aside class="qr-aside-card" aria-labelledby="titre-qr">
                    <h2 id="titre-qr">Votre QR Code Pro Haute Définition</h2>
                    <p class="qr-description">À coller sur votre véhicule, vos devis papier, vos factures et vos cartes de visite.</p>

                    <div class="qr-frame">
                        <div id="qrcodeCanvasWrap" class="qr-box"></div>
                        <span class="qr-scan-hint">Scannez avec l'appareil photo du smartphone</span>
                    </div>

                    <div class="qr-download-actions">
                        <button type="button" id="downloadQrSvgBtn" class="btn-download-qr">
                            📥 Télécharger le QR Code (Format SVG vectoriel)
                        </button>
                        <button type="button" id="downloadQrPngBtn" class="btn-download-qr secondary">
                            📥 Télécharger en image HD (PNG 1000px)
                        </button>
                    </div>

                    <div class="promo-order-box">
                        <h3>Commandez votre Carte Digitale</h3>
                        <ul class="promo-benefits">
                            <li>Fichiers complets prêts à héberger sur votre domaine</li>
                            <li>Fichier vCard automatique inclus</li>
                            <li>QR Code vectoriel SVG &amp; PNG HD inclus</li>
                            <li><strong>Zéro abonnement mensuel</strong> (licence professionnelle, nominative et non cessible)</li>
                        </ul>
                        <div class="price-tag">
                            <span class="amount">89 €</span>
                            <span class="tva-mention">Paiement unique — TVA non applicable, art. 293 B du CGI</span>
                        </div>
                        <a href="../../contact.html?app=Carte+de+Visite+Digitale+%26+QR+Code+Pro" class="btn-order-cta">Commander cette application</a>
                    </div>
                </aside>
            </div>
        <?php endif; ?>
    </main>

    <footer class="app-footer">
        <p>&copy; <?= date('Y') ?> Web &amp; Passion — <a href="../../mentions-legales.html">Mentions légales</a> | <a href="../../cgv.html">CGV</a></p>
    </footer>

    <script>
        window.WP_CARD_PROFILE = <?= json_encode($profile, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>
    <script src="app.js"></script>
</body>
</html>
