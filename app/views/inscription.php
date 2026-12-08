<?php
$roles = [
    'customer' => ['title' => 'Créer un compte client', 'label' => 'Client', 'icon' => '🛍️', 'intro' => 'Découvrez les produits et commandez en toute simplicité.'],
    'seller' => ['title' => 'Ouvrir ma boutique', 'label' => 'Vendeur', 'icon' => '🏪', 'intro' => 'Présentez votre boutique et votre premier produit.'],
    'courier' => ['title' => 'Rejoindre les livreurs', 'label' => 'Livreur', 'icon' => '🛵', 'intro' => 'Créez votre profil de livraison en quelques étapes.'],
];
$role = $_GET['role'] ?? '';
if (!isset($roles[$role])) { header('Location: index.php'); exit; }
$current = $roles[$role];
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($current['title']) ?> — O’Shop</title><link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="css/inscription.css"></head><body><main class="signup-page signup-<?= e($role) ?>"><div class="signup-shell"><div class="signup-top"><a class="brand" href="index.php"><span class="brand-mark">o<span>’</span></span><span class="brand-name">shop<span class="brand-dot">.</span></span></a><a href="index.php">← Retour à la boutique</a></div><section class="signup-card"><header class="signup-heading"><div class="signup-role-icon" aria-hidden="true"><?= e($current['icon']) ?></div><div class="eyebrow"><span></span> INSCRIPTION · <?= e(strtoupper($current['label'])) ?></div><h1><?= e($current['title']) ?></h1><p><?= e($current['intro']) ?></p></header>
<?php if ($role !== 'customer'): ?><div class="step-track" id="step-track"><span class="active">1</span><i></i><span>2</span></div><?php endif; ?>
<form id="signup-form" class="signup-form" enctype="multipart/form-data" novalidate>
<div id="signup-fields" class="signup-form signup-fields"></div>
<div class="signup-actions"><button class="signup-back" type="button" id="signup-back" hidden>← Retour</button><button class="auth-submit" type="submit" id="signup-next">Continuer <span>↗</span></button></div><p class="signup-message" id="signup-message" aria-live="polite"></p>
</form><p class="signup-note">En continuant, vous acceptez les conditions d’utilisation d’O’Shop.</p></section></div></main>
<script>
(() => {
 const role=<?= json_encode($role) ?>, fields=document.querySelector('#signup-fields'), form=document.querySelector('#signup-form'), message=document.querySelector('#signup-message'), back=document.querySelector('#signup-back'), next=document.querySelector('#signup-next');
 let step=1, credentials={};
 const identity=()=>`<label class="wide">Nom complet<input name="name" autocomplete="name" placeholder="Prénom et nom" required></label><label class="wide">Téléphone ou adresse e-mail<input name="contact" autocomplete="username" placeholder="+225 07 00 00 00 00 ou vous@exemple.com" required></label><label>Mot de passe<input name="password" type="password" minlength="8" autocomplete="new-password" placeholder="8 caractères minimum" required></label><label>Confirmer le mot de passe<input name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required></label>`;
 function render(){
   message.textContent=''; back.hidden=role==='customer'||step===1;
   const track=document.querySelector('#step-track'); if(track) track.querySelectorAll('span').forEach((el,i)=>{el.classList.toggle('active',i+1===step);el.classList.toggle('done',i+1<step)});
   if(step===1){fields.innerHTML=identity();next.innerHTML=(role==='customer'?'Créer mon compte':'Continuer')+' <span>↗</span>';return;}
   if(role==='seller') fields.innerHTML=`<label class="wide">Adresse de la boutique<input name="address" autocomplete="street-address" placeholder="Commune, quartier, repère" required></label><label>Nom du premier produit<input name="product_name" placeholder="Ex. Sac en raphia" required></label><label>Catégorie<select name="category" required><option value="">Choisir</option><option>Mode</option><option>Beauté</option><option>Maison</option><option>Électronique</option><option>Épicerie</option><option>Découverte</option></select></label><label class="wide">Photo principale — choisir ou prendre une photo<input name="product_photo" type="file" accept="image/jpeg,image/png,image/webp" capture="environment" required></label><label class="wide">Deuxième photo — choisir ou prendre une photo<input name="product_photo2" type="file" accept="image/jpeg,image/png,image/webp" capture="environment" required></label><label class="wide">Description<textarea name="description" minlength="5" placeholder="Présentez votre produit" required></textarea></label><label>Prix (FCFA)<input name="price" type="number" min="1" step="1" required></label><label>Réduction (%)<input name="discount" type="number" min="1" max="100" step="0.01" value="10" required></label>`;
   else fields.innerHTML=`<label class="wide">Adresse de résidence<input name="address" autocomplete="street-address" placeholder="Commune, quartier, repère" required></label><label class="wide">Moyen de livraison<select name="delivery_method" required><option value="">Choisir un moyen</option><option value="moto">Moto</option><option value="velo">Vélo</option><option value="voiture">Voiture</option><option value="pied">À pied</option></select></label><label class="wide">Photo ou fichier du permis<input name="license_file" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" required></label>`;
   next.innerHTML='Créer mon compte <span>↗</span>';
 }
 back.addEventListener('click',()=>{credentials=Object.fromEntries(new FormData(form));step=1;render();for(const [key,value] of Object.entries(credentials)){const el=form.elements.namedItem(key);if(el&&typeof value==='string')el.value=value}});
 form.addEventListener('submit',async event=>{event.preventDefault();message.textContent='';if(!form.reportValidity())return;
   if(step===1){const data=new FormData(form);if(data.get('password')!==data.get('password_confirmation')){message.textContent='Les deux mots de passe ne correspondent pas.';return;}if(role!=='customer'){credentials=Object.fromEntries(data);step=2;render();return;}}
   next.disabled=true;next.firstChild.textContent='Création en cours…';
   try{const data=new FormData(form);for(const [key,value] of Object.entries(credentials))data.set(key,value);data.set('role',role);data.set('action','register');const response=await fetch('api/auth.php',{method:'POST',body:data});const result=await response.json();if(!response.ok||!result.ok)throw new Error(result.message||'Une erreur est survenue.');message.style.color='#197a50';message.textContent='Compte créé. Bienvenue sur O’Shop !';if(result.payment_required){location.href=result.redirect;return;}setTimeout(()=>location.href='index.php',700);}catch(error){message.style.color='#a33b3b';message.textContent=error.message;}finally{next.disabled=false;next.firstChild.textContent=step===1&&role==='customer'?'Créer mon compte':'Créer mon compte';}
 }); render();
})();
</script></body></html>
