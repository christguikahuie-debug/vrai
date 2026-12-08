<?php
session_start();
$ref = (string)($_GET['ref'] ?? '');
$valid = $ref !== '' && hash_equals((string)($_SESSION['pending_activation_ref'] ?? ''), $ref);
?>
<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vérification du paiement — O’Shop</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="css/activation-retour.css">
</head>

<body>
    <main class="activation-return">
        <section class="return-card"><a class="brand" href="index.php"><span class="brand-mark">o<span>’</span></span><span class="brand-name">shop<span class="brand-dot">.</span></span></a>
            <h1>Vérification du paiement</h1><?php if (!$valid): ?><p>Cette session de paiement a expiré. Recommencez votre inscription.</p><a class="primary-link" href="index.php">Retour à l’accueil ↗</a><?php else: ?><div class="return-state" id="return-state">SasPay confirme votre paiement. Cette vérification peut prendre quelques secondes…</div>
                <p>Le compte sera activé uniquement après confirmation par SasPay.</p><a class="primary-link" id="retry-payment" href="paiement-inscription.php?ref=<?= htmlspecialchars(rawurlencode($ref), ENT_QUOTES, 'UTF-8') ?>" hidden>Réessayer le paiement ↗</a><?php endif; ?>
        </section>
    </main><?php if ($valid): ?><script>
            (() => {
                const ref = <?= json_encode($ref) ?>,
                    state = document.querySelector('#return-state'),
                    retry = document.querySelector('#retry-payment'),
                    cancelled = new URLSearchParams(location.search).has('annule');
                if (cancelled) {
                    state.textContent = 'Paiement annulé. Votre inscription reste en attente.';
                    retry.hidden = false;
                }
                let attempts = 0;
                async function check() {
                    if (cancelled) return;
                    try {
                        const r = await fetch(`api/activation-status.php?ref=${encodeURIComponent(ref)}`, {
                                cache: 'no-store'
                            }),
                            d = await r.json();
                        if (d.status === 'paid' && d.redirect) {
                            state.textContent = 'Paiement confirmé. Votre compte est activé.';
                            setTimeout(() => location.href = d.redirect, 900);
                            return;
                        }
                        if (d.ok) {
                            state.textContent = 'Paiement en attente de confirmation sécurisée…';
                        } else state.textContent = d.message || 'La vérification est temporairement indisponible.';
                    } catch {
                        state.textContent = 'Connexion au service de paiement interrompue. Nouvelle vérification…';
                    }
                    if (++attempts < 30) setTimeout(check, 5000);
                    else {
                        state.textContent = 'La confirmation prend plus de temps que prévu. Vous pouvez patienter ou réessayer la vérification.';
                        retry.hidden = false;
                    }
                }
                if (!cancelled) check();
            })();
        </script><?php endif; ?>
</body>

</html>