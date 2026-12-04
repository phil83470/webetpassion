<?php
declare(strict_types=1);

require_once __DIR__ . '/../trial/trial-core.php';

$trialCheck = wp_resolve_trial('calculateur-devis');
$token = $trialCheck['token'];
$trialStatus = $trialCheck['status'];
$trial = $trialCheck['trial'];

$isBlocked = ($trialStatus === 'expired' || $trialStatus === 'invalid');
$isTrialActive = ($trialStatus === 'valid' && is_array($trial));

$message_statut = '';
$type_alerte = '';

if ($isTrialActive && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_profile') {
    $updated = wp_update_trial_profile($token, 'calculateur-devis', [
        'prenom'     => $_POST['profile_prenom'] ?? '',
        'nom'        => $_POST['profile_nom'] ?? '',
        'email'      => $_POST['profile_email'] ?? '',
        'entreprise' => $_POST['profile_entreprise'] ?? '',
        'adresse'    => $_POST['profile_adresse'] ?? '',
        'telephone'  => $_POST['profile_telephone'] ?? '',
    ]);
    if ($updated !== null) {
        $trial = $updated;
        $message_statut = 'Vos coordonnées d’essai ont bien été mises à jour et enregistrées.';
        $type_alerte = 'success';
    } else {
        $message_statut = 'Merci de renseigner tous les champs obligatoires avec un e-mail valide.';
        $type_alerte = 'error';
    }
}

$prospectEntreprise = $isTrialActive ? $trial['entreprise'] : '';
$prospectNomComplet = $isTrialActive ? trim($trial['prenom'] . ' ' . $trial['nom']) : '';
$prospectEmail      = $isTrialActive ? $trial['email'] : '';
$prospectTel        = $isTrialActive ? ($trial['telephone'] ?? '') : '';
$prospectAdresse    = $isTrialActive ? $trial['adresse'] : '';

if (!$isBlocked && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') !== 'save_profile') {
    $honeypot = trim((string)($_POST['website_url_hp'] ?? ''));

    if ($honeypot !== '') {
        $message_statut = 'Votre estimation a bien été enregistrée.';
        $type_alerte = 'success';
    } else {
        $nom              = wp_clean_input((string)($_POST['client_nom'] ?? ''), 100);
        $telephone        = wp_clean_input((string)($_POST['client_tel'] ?? ''), 40);
        $email            = str_replace(["\r", "\n"], '', trim((string)($_POST['client_email'] ?? '')));
        $ville            = wp_clean_input((string)($_POST['client_ville'] ?? ''), 140);
        $prestation       = wp_clean_input((string)($_POST['type_travaux'] ?? ''), 100);
        $surface          = isset($_POST['surface_m2']) ? intval($_POST['surface_m2']) : 0;
        $etat             = wp_clean_input((string)($_POST['etat_support'] ?? ''), 100);
        $estimation_total = wp_clean_input((string)($_POST['estimation_calculee'] ?? ''), 40);

        if ($nom === '' || $telephone === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $surface <= 0) {
            $message_statut = 'Veuillez remplir correctement tous les champs obligatoires.';
            $type_alerte = 'error';
        } else {
            // En essai actif, le chiffrage de test est envoyé au prospect lui-même (zéro fuite de données tiers).
            $destinataire = $isTrialActive ? $trial['email'] : $email;
            $nomEntrepriseDoc = $isTrialActive ? $trial['entreprise'] : 'Votre Entreprise (Test)';
            $sujet = "Estimation de devis ({$nomEntrepriseDoc}) — {$nom}";

            $corps_mail  = "Récapitulatif de votre estimation générée depuis le Calculateur de Devis :\r\n\r\n";
            $corps_mail .= "Entreprise émettrice : {$nomEntrepriseDoc}\r\n\r\n";
            $corps_mail .= "--- COORDONNÉES DU DEMANDEUR ---\r\n";
            $corps_mail .= "Nom       : {$nom}\r\n";
            $corps_mail .= "Téléphone : {$telephone}\r\n";
            $corps_mail .= "E-mail    : {$email}\r\n";
            $corps_mail .= "Lieu      : {$ville}\r\n\r\n";
            $corps_mail .= "--- DÉTAILS DU CHANTIER ---\r\n";
            $corps_mail .= "Prestation          : {$prestation}\r\n";
            $corps_mail .= "Surface             : {$surface} m²\r\n";
            $corps_mail .= "État du support     : {$etat}\r\n";
            $corps_mail .= "Estimation calculée : {$estimation_total} €\r\n";

            if (wp_send_mail($destinataire, $sujet, $corps_mail, $email)) {
                $message_statut = 'Votre estimation détaillée (' . wp_esc($estimation_total) . ' €) a bien été envoyée à ' . wp_esc($destinataire) . '.';
                $type_alerte = 'success';
            } elseif (in_array($_SERVER['SERVER_NAME'] ?? '', ['127.0.0.1', 'localhost'], true)) {
                $message_statut = 'Test local validé : estimation de ' . wp_esc($estimation_total) . ' € prête pour envoi sur serveur.';
                $type_alerte = 'success';
            } else {
                $message_statut = "Impossible d'envoyer l'estimation par e-mail pour le moment. Merci de réessayer.";
                $type_alerte = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calculateur de Devis Express<?= $isTrialActive ? ' — ' . wp_esc($prospectEntreprise) : '' ?> | Web &amp; Passion</title>
    <meta name="description" content="Application de calcul de devis instantané pour artisans du bâtiment et entreprises de rénovation.">
    <meta name="robots" content="index, follow">
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#1e3a8a">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header class="app-header">
        <div class="header-container">
            <a href="../../applications.html" class="brand-logo">
                <?= $isTrialActive ? wp_esc($prospectEntreprise) : 'Calculateur Devis' ?>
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
                    <li><a href="../essai.php?app=calculateur-devis">Essai 7 jours</a></li>
                    <li><button type="button" id="installPwaBtn" class="btn-pwa-install" style="display: none;">Installer sur mobile</button></li>
                    <li><a href="../../contact.html?app=Calculateur+de+Devis+Express" class="nav-cta">Acheter cette App (190 €)</a></li>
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
                        ? 'La période d’évaluation de 7 jours pour cette application a expiré. Vous pouvez commander la licence complète (190 €, paiement unique, zéro abonnement) ou activer un nouvel essai.'
                        : 'Ce jeton d’accès n’est pas reconnu. Activez gratuitement votre propre espace d’essai en 30 secondes pour tester l’application avec vos coordonnées.' ?>
                </p>
                <div class="trial-gate-actions">
                    <a href="../../contact.html?app=Calculateur+de+Devis+Express" class="trial-gate-btn">Commander l’application (190 €)</a>
                    <a href="../essai.php?app=calculateur-devis" class="trial-gate-btn secondary">Activer un essai 7 jours</a>
                </div>
            </section>
        <?php else: ?>
            <?php if ($isTrialActive): ?>
                <div class="trial-banner" role="status">
                    <div>
                        <strong>Essai gratuit actif :</strong> <?= wp_esc($prospectEntreprise) ?> (<?= wp_esc($prospectNomComplet) ?>) — Expire le <strong><?= date('d/m/Y à H:i', (int)$trial['expires_at']) ?></strong>.
                    </div>
                    <a href="../../contact.html?app=Calculateur+de+Devis+Express" class="trial-banner-cta">Commander la licence (190 €) →</a>
                </div>

                <details class="trial-profile-edit">
                    <summary>Modifier &amp; sauvegarder mes coordonnées d’essai</summary>
                    <form method="POST" action="index.php?trial=<?= rawurlencode($token) ?>" class="trial-profile-form">
                        <input type="hidden" name="action" value="save_profile">
                        <input type="hidden" name="trial_token" value="<?= wp_esc($token) ?>">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="profile_prenom">Prénom *</label>
                                <input type="text" id="profile_prenom" name="profile_prenom" value="<?= wp_esc($trial['prenom']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="profile_nom">Nom *</label>
                                <input type="text" id="profile_nom" name="profile_nom" value="<?= wp_esc($trial['nom']) ?>" required>
                            </div>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="profile_entreprise">Entreprise *</label>
                                <input type="text" id="profile_entreprise" name="profile_entreprise" value="<?= wp_esc($trial['entreprise']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="profile_email">E-mail *</label>
                                <input type="email" id="profile_email" name="profile_email" value="<?= wp_esc($trial['email']) ?>" required>
                            </div>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="profile_telephone">Téléphone</label>
                                <input type="tel" id="profile_telephone" name="profile_telephone" value="<?= wp_esc($trial['telephone'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label for="profile_adresse">Adresse *</label>
                                <input type="text" id="profile_adresse" name="profile_adresse" value="<?= wp_esc($trial['adresse']) ?>" required>
                            </div>
                        </div>
                        <button type="submit" class="btn-submit">Enregistrer mes coordonnées</button>
                    </form>
                </details>
            <?php else: ?>
                <div class="trial-banner" role="status">
                    <div>
                        <strong>Mode aperçu :</strong> personnalisez ce calculateur avec le nom et l’e-mail de votre entreprise pendant 7 jours gratuits.
                    </div>
                    <a href="../essai.php?app=calculateur-devis" class="trial-banner-cta">Activer mon essai 7 jours →</a>
                </div>
            <?php endif; ?>

            <section class="intro-banner">
                <h1>Simulateur de Devis Travaux &amp; Rénovation</h1>
                <p>Chiffrez vos chantiers en 30 secondes sur site ou sur mobile et recevez un récapitulatif instantané.</p>
            </section>

            <?php if ($message_statut !== ''): ?>
                <div class="alert-box <?= wp_esc($type_alerte) ?>" role="alert">
                    <?= $message_statut ?>
                </div>
            <?php endif; ?>

            <div class="calculator-layout">
                <section class="calc-card" aria-labelledby="titre-config">
                    <h2 id="titre-config">1. Configurez le chantier</h2>

                    <form id="devisForm" method="POST" action="index.php<?= $isTrialActive ? '?trial=' . rawurlencode($token) : '' ?>" novalidate>
                        <?php if ($isTrialActive): ?>
                            <input type="hidden" name="trial_token" value="<?= wp_esc($token) ?>">
                        <?php endif; ?>

                        <div class="hp-field" aria-hidden="true">
                            <label for="website_url_hp">Ne pas remplir ce champ</label>
                            <input type="text" id="website_url_hp" name="website_url_hp" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="form-group">
                            <label for="type_travaux">Type de prestation</label>
                            <select id="type_travaux" name="type_travaux" required>
                                <option value="Peinture intérieure" data-prix="32">Peinture intérieure (Murs &amp; Plafonds) - 32 €/m²</option>
                                <option value="Ravalement de façade" data-prix="65">Ravalement de façade &amp; Enduit - 65 €/m²</option>
                                <option value="Pose de carrelage" data-prix="55">Pose de carrelage sol (hors fourniture) - 55 €/m²</option>
                                <option value="Isolation placo" data-prix="48">Isolation thermique &amp; Placo - 48 €/m²</option>
                                <option value="Rénovation complète" data-prix="450">Rénovation complète intérieure - 450 €/m²</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="surface_m2">Surface à traiter : <strong id="surfaceValeur">40</strong> m²</label>
                            <input type="range" id="surface_m2" name="surface_m2" min="5" max="300" value="40" step="1">
                            <div class="range-labels">
                                <span>5 m²</span>
                                <span>150 m²</span>
                                <span>300 m²</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>État actuel du support</label>
                            <div class="radio-group">
                                <label class="radio-card">
                                    <input type="radio" name="etat_support" value="Bon état (préparation standard)" data-coeff="1" checked>
                                    <span>Bon état (Standard)</span>
                                </label>
                                <label class="radio-card">
                                    <input type="radio" name="etat_support" value="État moyen (rebouchage / ponçage)" data-coeff="1.2">
                                    <span>À préparer (+20 %)</span>
                                </label>
                                <label class="radio-card">
                                    <input type="radio" name="etat_support" value="Dégradé (remise à neuf complète)" data-coeff="1.45">
                                    <span>Très abîmé (+45 %)</span>
                                </label>
                            </div>
                        </div>

                        <input type="hidden" id="estimation_calculee" name="estimation_calculee" value="1280">

                        <hr class="divider">

                        <h3>2. Recevoir ce chiffrage par e-mail</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="client_nom">Nom complet *</label>
                                <input type="text" id="client_nom" name="client_nom" placeholder="Ex. : Camille Martin" value="<?= wp_esc($prospectNomComplet) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="client_tel">Téléphone *</label>
                                <input type="tel" id="client_tel" name="client_tel" placeholder="Ex. : 06 12 34 56 78" value="<?= wp_esc($prospectTel) ?>" required>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="client_email">Adresse e-mail *</label>
                                <input type="email" id="client_email" name="client_email" placeholder="Ex. : contact@entreprise.fr" value="<?= wp_esc($prospectEmail) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="client_ville">Commune / Adresse du chantier *</label>
                                <input type="text" id="client_ville" name="client_ville" placeholder="Ex. : 12 rue de la République, Saint-Maximin" value="<?= wp_esc($prospectAdresse) ?>" required>
                            </div>
                        </div>

                        <button type="submit" id="devisSubmitBtn" class="btn-submit">Valider et envoyer l'estimation</button>
                    </form>
                </section>

                <aside class="result-card" aria-labelledby="titre-resultat">
                    <h2 id="titre-resultat">Estimation en direct</h2>
                    <div class="price-display">
                        <span id="prixTotalAffiche">1 280</span> €
                    </div>
                    <span class="price-range" id="fourchettePrix">Fourchette estimée : 1 152 € à 1 408 €</span>

                    <ul class="summary-list">
                        <li><strong>Prestation :</strong> <span id="recapPrestation">Peinture intérieure</span></li>
                        <li><strong>Surface :</strong> <span id="recapSurface">40 m²</span></li>
                        <li><strong>Support :</strong> <span id="recapEtat">Bon état (préparation standard)</span></li>
                    </ul>

                    <div class="artisan-promo-box">
                        <h3>Vous souhaitez l'installer sur votre site ?</h3>
                        <p>Recevez les fichiers complets prêts à héberger sur votre domaine avec vos propres tarifs.</p>
                        <p class="tva-mention">Licence professionnelle, nominative et non cessible : <strong>190 €</strong> (TVA non applicable, art. 293 B du CGI).</p>
                        <a href="../../contact.html?app=Calculateur+de+Devis+Express" class="btn-buy-now">Commander mon application</a>
                    </div>
                </aside>
            </div>
        <?php endif; ?>
    </main>

    <footer class="app-footer">
        <p>&copy; <?= date('Y') ?> Web &amp; Passion — <a href="../../mentions-legales.html">Mentions légales</a> | <a href="../../cgv.html">CGV</a></p>
    </footer>

    <script src="app.js"></script>
</body>
</html>
