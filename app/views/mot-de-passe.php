<?php
$token = strtolower(trim((string)($_GET['token'] ?? '')));
$hasToken = array_key_exists('token', $_GET);
$isReset = preg_match('/^[a-f0-9]{64}$/', $token) === 1;
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="referrer" content="no-referrer">
  <meta name="robots" content="noindex,nofollow">
  <title><?= $isReset ? 'Nouveau mot de passe' : 'Mot de passe oubli&eacute;' ?> ? O&apos;Shop</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="css/mot-de-passe.css">
</head>
<body>
  <main class="password-page">
    <a class="brand" href="index.php"><span class="brand-mark">o<span>?</span></span><span class="brand-name">shop<span class="brand-dot">.</span></span></a>
    <section class="password-panel">
      <?php if (!$hasToken): ?>
        <div class="eyebrow"><span></span> S&Eacute;CURIT&Eacute; DU COMPTE</div>
        <h1>Mot de passe oubli&eacute; ?</h1>
        <p>Saisissez l’adresse e-mail associ&eacute;e &agrave; votre compte. Nous vous enverrons un lien temporaire pour en choisir un nouveau.</p>
        <form id="password-form" novalidate>
          <label>Adresse e-mail<input type="email" name="email" autocomplete="email" required placeholder="vous@exemple.com"></label>
          <button class="auth-submit" type="submit"><span>Envoyer le lien</span><span>&rarr;</span></button>
          <p class="password-message" id="password-message" aria-live="polite"></p>
        </form>
      <?php elseif ($isReset): ?>
        <div class="eyebrow"><span></span> S&Eacute;CURIT&Eacute; DU COMPTE</div>
        <h1>Choisir un nouveau mot de passe</h1>
        <p>Choisissez un mot de passe d’au moins 8 caract&egrave;res.</p>
        <form id="password-form" novalidate>
          <label>Nouveau mot de passe<input type="password" name="password" autocomplete="new-password" minlength="8" required></label>
          <label>Confirmer le mot de passe<input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required></label>
          <button class="auth-submit" type="submit"><span>Modifier le mot de passe</span><span>&rarr;</span></button>
          <p class="password-message" id="password-message" aria-live="polite"></p>
          <a class="password-login-link" id="password-login-link" href="index.php?connexion=1" hidden>Se connecter</a>
        </form>
      <?php else: ?>
        <div class="eyebrow"><span></span> LIEN INVALIDE</div>
        <h1>Ce lien n’est plus valide</h1>
        <p>Demandez un nouveau lien de r&eacute;initialisation pour continuer.</p>
        <a class="primary-link" href="mot-de-passe.php">Demander un nouveau lien <span>&rarr;</span></a>
      <?php endif; ?>
    </section>
  </main>
  <?php if ($isReset): ?>
  <script>
    (() => {
      const form = document.querySelector('#password-form');
      const message = document.querySelector('#password-message');
      const loginLink = document.querySelector('#password-login-link');
      const token = <?= json_encode($token) ?>;
      form.addEventListener('submit', async event => {
        event.preventDefault();
        if (!form.reportValidity()) return;
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
          const values = Object.fromEntries(new FormData(form));
          const response = await fetch('api/auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ...values, token, action: 'password_reset_apply' })
          });
          const result = await response.json();
          if (!response.ok || !result.ok) throw new Error(result.message || 'Impossible de modifier le mot de passe.');
          message.textContent = result.message;
          form.querySelectorAll('label,button[type="submit"]').forEach(element => element.hidden = true);
          loginLink.hidden = false;
        } catch (error) {
          message.textContent = error.message;
        } finally {
          button.disabled = false;
        }
      });
    })();
  </script>
  <?php else: ?>
  <script>
    (() => {
      const form = document.querySelector('#password-form');
      if (!form) return;
      const message = document.querySelector('#password-message');
      form.addEventListener('submit', async event => {
        event.preventDefault();
        if (!form.reportValidity()) return;
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
          const response = await fetch('api/auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email: new FormData(form).get('email'), action: 'password_reset_request' })
          });
          const result = await response.json();
          if (!response.ok || !result.ok) throw new Error(result.message || 'Impossible d’envoyer le lien.');
          message.textContent = result.message;
          form.querySelector('button[type="submit"]').hidden = true;
        } catch (error) {
          message.textContent = error.message;
        } finally {
          button.disabled = false;
        }
      });
    })();
  </script>
  <?php endif; ?>
</body>
</html>
