<?php
session_start();
$isCustomer = !empty($_SESSION['user']) && $_SESSION['user']['role'] === 'customer';
?>
<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Choisir le paiement — O’Shop</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="css/paiement.css">
</head>

<body>
    <main class="payment-page">
        <div class="payment-shell">
            <header class="payment-head"><a href="commande.php">← Retour à mon marché</a><a href="index.php" class="brand"><span class="brand-mark">o<span>’</span></span><span class="brand-name">shop<span class="brand-dot">.</span></span></a></header><?php if (!$isCustomer): ?><section class="payment-panel">
                    <h1>Connectez-vous comme client</h1>
                    <p class="payment-intro">Connectez-vous pour choisir votre moyen de paiement.</p><a class="primary-link" href="index.php">Retour à la boutique <span>↗</span></a>
                </section><?php else: ?><section class="payment-panel">
                    <div class="eyebrow"><span></span> ÉTAPE 2 · PAIEMENT</div>
                    <h1>Choisissez votre moyen de paiement</h1>
                    <p class="payment-intro">Votre marché sera envoyé aux livreurs après confirmation.</p>
                    <div class="payment-summary"><strong id="payment-total">Montant estimé</strong>
                        <p id="payment-list"></p>
                    </div>
                    <div class="payment-cards"><label class="payment-card"><input type="radio" name="payment" value="wave"><img src="assets/images/1144758799026080346.jpg" alt="Logo Wave"><b>Wave</b></label><label class="payment-card"><input type="radio" name="payment" value="mtn"><img src="assets/images/paiement-mtn.svg" alt="Logo MTN"><b>MTN Mobile Money</b></label><label class="payment-card"><input type="radio" name="payment" value="orange"><img src="assets/images/paiement-orange.svg" alt="Logo Orange"><b>Orange Money</b></label></div>
                    <div class="payment-actions"><a href="commande.php">Modifier mon marché</a><button type="button" class="auth-submit payment-submit" id="confirm-payment">Confirmer le choix et envoyer <span>↗</span></button></div>
                    <p class="payment-error" id="payment-error" aria-live="polite"></p>
                </section><?php endif; ?>
        </div>
    </main>
    <?php if ($isCustomer): ?><script>
            (() => {
                const draft = (() => {
                        try {
                            return JSON.parse(localStorage.getItem('oshop-order-draft') || 'null')
                        } catch {
                            return null
                        }
                    })(),
                    error = document.querySelector('#payment-error'),
                    button = document.querySelector('#confirm-payment');
                const cart = (() => {
                    try {
                        return JSON.parse(localStorage.getItem('oshop-cart') || '[]')
                    } catch {
                        return []
                    }
                })();
                const money = n => `${Number(n).toLocaleString('fr-FR')} FCFA`;
                if (!draft) {
                    error.textContent = 'Aucun marché à confirmer. Revenez à votre panier.';
                    button.disabled = true;
                    return;
                }
                document.querySelector('#payment-total').textContent = `Total des produits : ${money(cart.reduce((s,item)=>s+Number(item.price)*item.qty,0))}`;
                document.querySelector('#payment-list').textContent = draft.shoppingList;
                button.addEventListener('click', async () => {
                    const selected = document.querySelector('input[name="payment"]:checked');
                    if (!selected) {
                        error.textContent = 'Sélectionnez Wave, MTN ou Orange pour continuer.';
                        return;
                    }
                    button.disabled = true;
                    error.textContent = 'Envoi de la commande…';
                    try {
                        const response = await fetch('api/orders.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json'
                                },
                                body: JSON.stringify({
                                    action: 'create',
                                    items: draft.items,
                                    budget: draft.budget,
                                    shopping_list: draft.shoppingList,
                                    payment: selected.value,
                                    ...draft.position
                                })
                            }),
                            result = await response.json();
                        if (!response.ok || !result.ok) throw Error(result.message || 'La commande n’a pas pu être envoyée.');
                        localStorage.removeItem('oshop-order-draft');
                        localStorage.removeItem('oshop-cart');
                        location.href = `commande.php?suivi=${result.order_id}`;
                    } catch (e) {
                        error.textContent = e.message;
                        button.disabled = false;
                    }
                });
            })();
        </script><?php endif; ?>
</body>

</html>