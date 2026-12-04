<?php
declare(strict_types=1);

require_once __DIR__ . '/trial/trial-core.php';

$catalog = wp_trial_apps_catalog();
$requestedApp = wp_clean_input((string)($_GET['app'] ?? $_POST['app_slug'] ?? 'calculateur-devis'), 60);
if (!isset($catalog[$requestedApp])) {
    $requestedApp = 'calculateur-devis';
}

$errors = [];
$formData = [
    'app_slug'   => $requestedApp,
    'prenom'     => '',
    'nom'        => '',
    'email'      => '',
    'entreprise' => '',
    'adresse'    => '',
    'telephone'  => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $honeypot = trim((string)($_POST['website_hp'] ?? ''));

    // Protection honeypot : si rempli par un bot, redirection neutre sans création
    if ($honeypot !== '') {
        header('Location: ../applications.html');
        exit;
    }

    $formData['app_slug']   = wp_clean_input((string)($_POST['app_slug'] ?? 'calculateur-devis'), 60);
    $formData['prenom']     = wp_clean_input((string)($_POST['prenom'] ?? ''), 80);
    $formData['nom']        = wp_clean_input((string)($_POST['nom'] ?? ''), 80);
    $formData['email']      = str_replace(["\r", "\n"], '', trim((string)($_POST['email'] ?? '')));
    $formData['entreprise'] = wp_clean_input((string)($_POST['entreprise'] ?? ''), 120);
    $formData['adresse']    = wp_clean_input((string)($_POST['adresse'] ?? ''), 200);
    $formData['telephone']  = wp_clean_input((string)($_POST['telephone'] ?? ''), 40);
    $rgpdOk                 = isset($_POST['rgpd_consent']) && $_POST['rgpd_consent'] === '1';

    if (!isset($catalog[$formData['app_slug']])) {
        $errors[] = 'Application sélectionnée invalide.';
    }
    if ($formData['prenom'] === '') {
        $errors[] = 'Le prénom est obligatoire.';
    }
    if ($formData['nom'] === '') {
        $errors[] = 'Le nom est obligatoire.';
    }
    if (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Veuillez saisir une adresse e-mail valide.';
    }
    if ($formData['entreprise'] === '') {
        $errors[] = 'Le nom de l’entreprise est obligatoire.';
    }
    if ($formData['adresse'] === '') {
        $errors[] = 'L’adresse professionnelle est obligatoire.';
    }
    if (!$rgpdOk) {
        $errors[] = 'Veuillez accepter l’utilisation de vos données pour activer l’essai.';
    }

    if (empty($errors)) {
        try {
            $trial = wp_create_trial($formData);
            wp_set_trial_cookie($trial['app_slug'], $trial['token'], (int)$trial['expires_at']);
            $accessUrl = wp_build_app_url($trial['app_slug'], $trial['token']);
            wp_send_trial_emails($trial, $accessUrl);

            header('Location: ' . $accessUrl);
            exit;
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
}

$selectedApp = $catalog[$formData['app_slug']] ?? $catalog['calculateur-devis'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Activer votre essai gratuit 7 jours — <?= wp_esc($selectedApp['label']) ?> | Web &amp; Passion</title>
  <meta name="robots" content="noindex, nofollow">
  <link rel="icon" type="image/webp" href="../assets/logo-web-passion.webp">
  <style>
    :root {
      --primary: #1d4ed8;
      --primary-dark: #1e3a8a;
      --text: #0f172a;
      --text-soft: #334155;
      --border: #cbd5e1;
      --bg: #f1f5f9;
      --card: #ffffff;
      --error-bg: #fef2f2;
      --error-text: #991b1b;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background: linear-gradient(135deg, #eff6ff 0%, #f1f5f9 55%, #e2e8f0 100%);
      color: var(--text);
      line-height: 1.55;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    .topbar {
      background: #0f172a;
      color: #ffffff;
      padding: 14px 16px;
    }

    .topbar-inner {
      max-width: 760px;
      margin: 0 auto;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
    }

    .brand {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      color: #ffffff;
      text-decoration: none;
      font-weight: 700;
      font-size: 1rem;
    }

    .brand img {
      width: 34px;
      height: 34px;
      border-radius: 8px;
    }

    .back-link {
      color: #cbd5e1;
      text-decoration: none;
      font-size: 0.9rem;
    }

    .back-link:hover {
      color: #ffffff;
      text-decoration: underline;
    }

    .main-wrap {
      flex: 1;
      width: 100%;
      max-width: 760px;
      margin: 24px auto;
      padding: 0 14px;
    }

    .trial-card {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 24px 20px;
      box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08);
    }

    .badge {
      display: inline-block;
      background: rgba(29, 78, 216, 0.1);
      color: var(--primary);
      font-weight: 700;
      font-size: 0.78rem;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      padding: 4px 10px;
      border-radius: 999px;
      margin-bottom: 10px;
    }

    h1 {
      font-size: 1.45rem;
      line-height: 1.25;
      margin-bottom: 8px;
      color: var(--text);
    }

    .subtitle {
      color: var(--text-soft);
      font-size: 0.95rem;
      margin-bottom: 20px;
    }

    .alert-error {
      background: var(--error-bg);
      color: var(--error-text);
      border: 1px solid #fecaca;
      border-radius: 10px;
      padding: 12px 14px;
      margin-bottom: 18px;
      font-size: 0.92rem;
    }

    .alert-error ul {
      padding-left: 18px;
      margin-top: 4px;
    }

    .form-row {
      display: grid;
      grid-template-columns: 1fr;
      gap: 14px;
      margin-bottom: 14px;
    }

    @media (min-width: 600px) {
      .trial-card {
        padding: 32px;
      }
      .form-row.two-cols {
        grid-template-columns: 1fr 1fr;
      }
    }

    .field {
      display: flex;
      flex-direction: column;
      gap: 6px;
    }

    label {
      font-weight: 600;
      font-size: 0.9rem;
      color: var(--text);
    }

    input[type="text"],
    input[type="email"],
    input[type="tel"],
    select {
      width: 100%;
      min-height: 44px;
      padding: 10px 12px;
      font-size: 1rem;
      font-family: inherit;
      color: var(--text);
      background: #ffffff;
      border: 1px solid var(--border);
      border-radius: 10px;
      transition: border-color 0.2s, box-shadow 0.2s;
    }

    input::placeholder {
      color: #94a3b8;
    }

    input:focus,
    select:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.15);
    }

    .hp-field {
      position: absolute;
      left: -9999px;
      width: 1px;
      height: 1px;
      overflow: hidden;
    }

    .consent-row {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      margin: 16px 0 20px;
      font-size: 0.88rem;
      color: var(--text-soft);
    }

    .consent-row input[type="checkbox"] {
      width: 18px;
      height: 18px;
      margin-top: 2px;
      flex-shrink: 0;
    }

    .consent-row a {
      color: var(--primary);
    }

    .submit-btn {
      width: 100%;
      min-height: 48px;
      border: none;
      border-radius: 10px;
      background: var(--primary);
      color: #ffffff;
      font-size: 1rem;
      font-weight: 700;
      cursor: pointer;
      padding: 12px 18px;
      transition: background 0.2s, opacity 0.2s;
    }

    .submit-btn:hover {
      background: var(--primary-dark);
    }

    .submit-btn:disabled {
      opacity: 0.65;
      cursor: wait;
    }

    .trust-note {
      margin-top: 12px;
      text-align: center;
      font-size: 0.84rem;
      color: var(--text-soft);
    }

    .footer-min {
      text-align: center;
      padding: 16px;
      font-size: 0.82rem;
      color: var(--text-soft);
    }
  </style>
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <a class="brand" href="../applications.html">
        <img src="../assets/logo-web-passion.webp" alt="Logo Web &amp; Passion" width="34" height="34">
        <span>Web &amp; Passion</span>
      </a>
      <a class="back-link" href="../applications.html">← Retour aux applications</a>
    </div>
  </header>

  <main class="main-wrap">
    <section class="trial-card">
      <span class="badge">Essai gratuit 7 jours • Accès immédiat</span>
      <h1>Activez votre espace de test personnalisé</h1>
      <p class="subtitle">
        Vos coordonnées servent uniquement à pré-configurer l’application avec l’identité de votre entreprise et à vous envoyer votre lien d’accès personnel valable 7 jours.
      </p>

      <?php if (!empty($errors)): ?>
        <div class="alert-error" role="alert">
          <strong>Merci de corriger les points suivants :</strong>
          <ul>
            <?php foreach ($errors as $err): ?>
              <li><?= wp_esc($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form id="trialForm" method="POST" action="essai.php" novalidate>
        <div class="hp-field" aria-hidden="true">
          <label for="website_hp">Site web</label>
          <input type="text" id="website_hp" name="website_hp" tabindex="-1" autocomplete="off">
        </div>

        <div class="form-row">
          <div class="field">
            <label for="app_slug">Application à tester *</label>
            <select id="app_slug" name="app_slug" required>
              <?php foreach ($catalog as $slug => $appInfo): ?>
                <option value="<?= wp_esc($slug) ?>" <?= $formData['app_slug'] === $slug ? 'selected' : '' ?>>
                  <?= wp_esc($appInfo['label']) ?> (<?= wp_esc($appInfo['price']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-row two-cols">
          <div class="field">
            <label for="prenom">Prénom *</label>
            <input type="text" id="prenom" name="prenom" placeholder="Ex. : Camille" value="<?= wp_esc($formData['prenom']) ?>" autocomplete="given-name" required>
          </div>
          <div class="field">
            <label for="nom">Nom *</label>
            <input type="text" id="nom" name="nom" placeholder="Ex. : Martin" value="<?= wp_esc($formData['nom']) ?>" autocomplete="family-name" required>
          </div>
        </div>

        <div class="form-row two-cols">
          <div class="field">
            <label for="email">E-mail professionnel *</label>
            <input type="email" id="email" name="email" placeholder="Ex. : camille@entreprise.fr" value="<?= wp_esc($formData['email']) ?>" autocomplete="email" required>
          </div>
          <div class="field">
            <label for="telephone">Téléphone (facultatif)</label>
            <input type="tel" id="telephone" name="telephone" placeholder="Ex. : 06 12 34 56 78" value="<?= wp_esc($formData['telephone']) ?>" autocomplete="tel">
          </div>
        </div>

        <div class="form-row">
          <div class="field">
            <label for="entreprise">Nom de l’entreprise *</label>
            <input type="text" id="entreprise" name="entreprise" placeholder="Ex. : Atelier Martin Rénovation" value="<?= wp_esc($formData['entreprise']) ?>" autocomplete="organization" required>
          </div>
        </div>

        <div class="form-row">
          <div class="field">
            <label for="adresse">Adresse ou ville d’activité *</label>
            <input type="text" id="adresse" name="adresse" placeholder="Ex. : 12 rue de la République, 83470 Saint-Maximin" value="<?= wp_esc($formData['adresse']) ?>" autocomplete="street-address" required>
          </div>
        </div>

        <label class="consent-row">
          <input type="checkbox" id="rgpd_consent" name="rgpd_consent" value="1" required>
          <span>
            J’accepte que ces informations soient utilisées pour générer mon essai gratuit de 7 jours et m’envoyer mon lien d’accès, conformément à la <a href="../politique-confidentialite.html" target="_blank" rel="noopener">politique de confidentialité</a>.
          </span>
        </label>

        <button type="submit" id="trialSubmitBtn" class="submit-btn">
          Activer et ouvrir mon application (7 jours gratuits) →
        </button>

        <p class="trust-note">
          Accès immédiat sans carte bancaire • Zéro engagement • Expire automatiquement après 7 jours.
        </p>
      </form>
    </section>
  </main>

  <footer class="footer-min">
    © 2026 Web &amp; Passion — <a href="../cgv.html">CGV</a> • <a href="../mentions-legales.html">Mentions légales</a>
  </footer>

  <script>
    document.addEventListener("DOMContentLoaded", function () {
      const form = document.getElementById("trialForm");
      const btn = document.getElementById("trialSubmitBtn");
      if (!form || !btn) return;

      let submitted = false;
      form.addEventListener("submit", function (e) {
        if (submitted) {
          e.preventDefault();
          return;
        }
        if (!form.checkValidity()) {
          e.preventDefault();
          form.reportValidity();
          return;
        }
        submitted = true;
        btn.disabled = true;
        btn.textContent = "Activation de votre essai en cours…";
      });
    });
  </script>
</body>
</html>
