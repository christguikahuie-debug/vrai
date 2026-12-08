<?php
session_start();
require_once dirname(__DIR__, 2) . '/app/models/database.php';
if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'seller') {
    header('Location: index.php');
    exit;
}
$products = [];
try {
    $q = db()->prepare('SELECT id,name,price,stock,status FROM produits WHERE seller_id=? ORDER BY created_at DESC');
    $q->execute([$_SESSION['user']['id']]);
    $products = $q->fetchAll();
} catch (Throwable $e) {
}
function e($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ma boutique — O’Shop</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="css/vendeur.css">
</head>

<body>
    <header class="topbar"><a class="brand" href="index.php"><span class="brand-mark">o<span>’</span></span><span class="brand-name">shop<span class="brand-dot">.</span></span></a><span class="seller-space-label">Espace vendeur</span>
        <div class="header-actions"><a class="back-link" href="index.php">← Voir la boutique</a></div>
    </header>
    <main class="dashboard wrap">
        <div class="dash-head">
            <div>
                <div class="eyebrow"><span></span> VOTRE ESPACE O’SHOP</div>
                <h1>Bonjour, <?= e($_SESSION['user']['name']) ?>.</h1>
                <p>Gérez vos produits et faites découvrir vos trouvailles.</p>
            </div><a class="back-link" href="index.php">← Retour au marché</a>
        </div>
        <section class="dash-card">
            <h2>Ajouter un produit</h2>
            <form class="product-form" id="product-form"><label>Nom du produit<input name="name" required minlength="2" placeholder="Ex. Sac en raphia fait main"></label><label>Catégorie<select name="category" required>
                        <option>Mode</option>
                        <option>Beauté</option>
                        <option>Maison</option>
                        <option>Électronique</option>
                        <option>Épicerie</option>
                        <option>Découverte</option>
                    </select></label><label class="full">Description<textarea name="description" required minlength="5" placeholder="Présentez votre produit en quelques mots"></textarea></label><label>Prix (FCFA)<input name="price" type="number" min="1" step="1" required placeholder="12000"></label><label>Stock disponible<input name="stock" type="number" min="0" step="1" required value="1"></label><label class="full">URL de l’image<input name="image_url" type="url" required placeholder="https://...jpg"></label>
                <p class="dash-message" id="dash-message" aria-live="polite"></p><button class="auth-submit" type="submit">Publier le produit <span>↗</span></button>
            </form>
        </section>
        <section class="dash-card my-products">
            <h2>Mes produits (<?= count($products) ?>)</h2><?php if (!$products): ?><p class="seller-empty-hint">Vos produits publiés apparaîtront ici.</p><?php else: foreach ($products as $p): ?><div class="my-product"><b><?= e($p['name']) ?></b><span><?= number_format((float)$p['price'], 0, ',', ' ') ?> FCFA · stock <?= (int)$p['stock'] ?> · <?= e($p['status']) ?></span></div><?php endforeach;
                                                                                                                                                                                                                                                                                                                                                                                            endif; ?>
        </section>
    </main>
    <script>
        const productForm = document.getElementById('product-form');
        const firstImage = productForm.elements.namedItem('image_url');
        firstImage.type = 'file';
        firstImage.name = 'product_photo';
        firstImage.accept = 'image/jpeg,image/png,image/webp';
        firstImage.setAttribute('capture', 'environment');
        firstImage.parentElement.innerHTML = 'Photo principale — choisir ou prendre une photo<input name="product_photo" type="file" accept="image/jpeg,image/png,image/webp" capture="environment" required><small>JPG, PNG ou WEBP · 5 Mo maximum</small><img class="upload-preview" id="preview-one" alt="Aperçu de la photo principale" hidden>';
        const discountLabel = document.createElement('label');
        discountLabel.innerHTML = 'Réduction (%)<input name="discount" type="number" min="1" max="100" step="1" required placeholder="10">';
        const secondImageLabel = document.createElement('label');
        secondImageLabel.className = 'full';
        secondImageLabel.innerHTML = 'Deuxième photo — choisir ou prendre une photo<input name="product_photo2" type="file" accept="image/jpeg,image/png,image/webp" capture="environment" required><small>Ajoutez un autre angle ou détail du produit.</small><img class="upload-preview" id="preview-two" alt="Aperçu de la deuxième photo" hidden>';
        productForm.insertBefore(discountLabel, productForm.querySelector('.dash-message'));
        productForm.insertBefore(secondImageLabel, productForm.querySelector('.dash-message'));
        [
            ['product_photo', 'preview-one'],
            ['product_photo2', 'preview-two']
        ].forEach(([field, previewId]) => productForm.elements.namedItem(field).addEventListener('change', event => {
            const file = event.target.files[0],
                preview = document.getElementById(previewId);
            if (!file) {
                preview.hidden = true;
                return;
            }
            preview.src = URL.createObjectURL(file);
            preview.hidden = false;
        }));
        document.getElementById('product-form').addEventListener('submit', async e => {
            e.preventDefault();
            const form = e.currentTarget,
                msg = document.getElementById('dash-message'),
                btn = form.querySelector('button');
            btn.disabled = true;
            msg.classList.remove('error');
            try {
                const res = await fetch('api/products.php', {
                    method: 'POST',
                    body: new FormData(form)
                });
                const data = await res.json();
                if (!res.ok || !data.ok) throw Error(data.message || 'Publication impossible.');
                msg.textContent = data.message;
                form.reset();
                setTimeout(() => location.reload(), 900)
            } catch (err) {
                msg.textContent = err.message;
                msg.classList.add('error')
            } finally {
                btn.disabled = false
            }
        });
    </script>
</body>

</html>