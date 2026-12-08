(() => {
  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
  const money = value => `${Number(value).toLocaleString('fr-FR')} FCFA`;
  const stored = (key, fallback) => { try { return JSON.parse(localStorage.getItem(key)) ?? fallback; } catch { return fallback; } };
  let cart = stored('oshop-cart', []);
  let favorites = new Set(stored('oshop-favorites', []));
  let authMode = 'login';
  let authRole = 'customer';
  let authStep = 1;
  let registrationCredentials = {};
  let toastTimer;
  let detailProduct = null;
  let detailPhotoIndex = 0;

  function toast(message) {
    const box = $('#toast'); box.textContent = message; box.classList.add('show');
    clearTimeout(toastTimer); toastTimer = setTimeout(() => box.classList.remove('show'), 2500);
  }
  function saveCart() { localStorage.setItem('oshop-cart', JSON.stringify(cart)); renderCart(); }
  function renderCounts() {
    const cartQuantity = cart.reduce((sum, item) => sum + item.qty, 0);
    $('#cart-count').textContent = cartQuantity;
    $('#favorite-count').textContent = favorites.size;
  }
  function renderCart() {
    const target = $('#cart-items'); target.replaceChildren();
    const empty = cart.length === 0;
    $('#cart-empty').hidden = !empty; $('#cart-total').hidden = empty; $('#checkout-button').hidden = empty;
    cart.forEach(item => {
      const row = document.createElement('div'); row.className = 'cart-row';
      const img = document.createElement('img'); img.src = item.image; img.alt = '';
      const detail = document.createElement('div');
      const title = document.createElement('b'); title.textContent = item.name;
      const price = document.createElement('small'); price.textContent = money(item.price * item.qty);
      detail.append(title, price);
      const controls = document.createElement('div'); controls.className = 'quantity-controls';
      const minus = document.createElement('button'); minus.textContent = '−'; minus.setAttribute('aria-label', 'Retirer un article'); minus.onclick = () => changeQty(item.id, -1);
      const qty = document.createElement('span'); qty.textContent = item.qty;
      const plus = document.createElement('button'); plus.textContent = '+'; plus.setAttribute('aria-label', 'Ajouter un article'); plus.onclick = () => changeQty(item.id, 1);
      controls.append(minus, qty, plus); row.append(img, detail, controls); target.append(row);
    });
    $('#cart-sum').textContent = money(cart.reduce((sum, item) => sum + item.price * item.qty, 0));
    renderCounts();
  }
  function changeQty(id, diff) {
    const item = cart.find(product => String(product.id) === String(id)); if (!item) return;
    item.qty += diff; if (item.qty <= 0) cart = cart.filter(product => String(product.id) !== String(id)); saveCart();
  }
  function addToCart(product) {
    const item = cart.find(row => String(row.id) === String(product.id));
    if (item) item.qty++; else cart.push({ ...product, qty: 1 });
    saveCart(); toast(`${product.name} ajouté au panier`);
  }
  function setModal(modal, open) {
    modal.classList.toggle('open', open); modal.setAttribute('aria-hidden', String(!open));
    document.body.classList.toggle('modal-open', Boolean($('.modal-backdrop.open')));
    if (open) setTimeout(() => $('input:not([type="hidden"]),select,button', modal)?.focus(), 50);
  }
  const authModal = $('#auth-modal'), cartModal = $('#cart-modal'), productModal = $('#product-modal');
  const authReturnToMarket = new URLSearchParams(location.search).get('retour') === 'commande.php';
  function openAuth(mode = 'login') { setAuthMode(mode); setModal(authModal, true); }
  if (authReturnToMarket) openAuth('login');
  function setAuthMode(mode) {
    authMode = mode;
    registrationCredentials = {};
    $$('.auth-tab').forEach(tab => tab.classList.toggle('active', tab.dataset.authMode === mode));
    authStep = 1;
    const form = $('#auth-form');
    if (mode === 'login') {
      form.innerHTML = `<label>Numéro de téléphone ou e-mail<input name="contact" autocomplete="username" placeholder="+225 07 00 00 00 00 ou vous@exemple.com" required></label><label>Mot de passe<input type="password" name="password" autocomplete="current-password" placeholder="Votre mot de passe" required></label><button class="auth-submit" type="submit"><span>Se connecter</span><span>↗</span></button><a class="forgot-password-link" href="mot-de-passe.php">Mot de passe oublie ?</a><p class="form-message" id="form-message" aria-live="polite"></p>`;
    } else {
      form.innerHTML = `<div class="role-picker"><h3>Comment souhaitez-vous utiliser O’Shop ?</h3><p>Choisissez votre espace pour continuer l’inscription.</p><div class="role-cards"><button type="button" class="role-card" data-role="customer"><span class="role-icon">🛍️</span><b>Client</b><small>Découvrir et acheter</small><span class="role-arrow">→</span></button><button type="button" class="role-card" data-role="seller"><span class="role-icon">🏪</span><b>Vendeur</b><small>Présenter mes produits</small><span class="role-arrow">→</span></button><button type="button" class="role-card" data-role="courier"><span class="role-icon">🛵</span><b>Livreur</b><small>Livrer des commandes</small><span class="role-arrow">→</span></button></div></div>`;
    }
    $('#form-message').textContent = ''; $('#form-message').classList.remove('error');
  }
  function renderRegistrationStep() {
    const fields = $('#registration-fields');
    const stepLabel = authRole === 'customer' ? 'Créer mon compte client' : `Étape ${authStep} sur 2 · ${authRole === 'seller' ? 'Vendeur' : 'Livreur'}`;
    if (authStep === 1) {
      fields.innerHTML = `<div class="step-caption">${stepLabel}</div><label>Nom complet<input name="name" autocomplete="name" placeholder="Prénom et nom" required></label><label>Numéro de téléphone ou e-mail<input name="contact" autocomplete="username" placeholder="+225 07 00 00 00 00 ou vous@exemple.com" required></label><label>Mot de passe<input type="password" name="password" autocomplete="new-password" minlength="8" placeholder="8 caractères minimum" required></label><label>Confirmation du mot de passe<input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" placeholder="Saisissez à nouveau le mot de passe" required></label>${authRole === 'customer' ? '<button class="auth-submit" type="submit">Créer mon compte <span>↗</span></button>' : '<button class="auth-submit" type="submit">Continuer <span>↗</span></button>'}<p class="form-message" id="form-message" aria-live="polite"></p>`;
    } else {
      const extra = authRole === 'seller'
        ? `<label>Nom du produit<input name="product_name" placeholder="Ex. Sac en raphia" required></label><label>Photo du produit<input name="product_photo" type="file" accept="image/jpeg,image/png,image/webp" required></label><label>Catégorie<select name="category" required><option value="">Choisir une catégorie</option><option>Mode</option><option>Beauté</option><option>Maison</option><option>Électronique</option><option>Épicerie</option><option>Découverte</option></select></label><label>Description<textarea name="description" minlength="5" placeholder="Présentez votre produit" required></textarea></label><label>Prix (FCFA)<input name="price" type="number" min="1" step="1" placeholder="12000" required></label><label>Réduction (%)<input name="discount" type="number" min="0" max="100" step="0.01" value="0" required></label><label class="field-wide">Adresse de la boutique<input name="address" autocomplete="street-address" placeholder="Commune, quartier, repère" required></label>`
        : `<label>Moyen de livraison<select name="delivery_method" required><option value="">Choisir</option><option value="moto">Moto</option><option value="velo">Vélo</option><option value="voiture">Voiture</option><option value="pied">À pied</option></select></label><label>Photo ou fichier du permis<input name="license_file" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" required></label><label class="field-wide">Adresse<input name="address" autocomplete="street-address" placeholder="Commune, quartier, repère" required></label>`;
      fields.innerHTML = `<div class="step-caption">${stepLabel}</div><div class="registration-grid">${extra}</div><div class="form-actions"><button type="button" class="back-step" id="back-step">← Retour</button><button class="auth-submit" type="submit">Créer mon compte <span>↗</span></button></div><p class="form-message" id="form-message" aria-live="polite"></p>`;
      $('#back-step').addEventListener('click', () => { authStep = 1; renderRegistrationStep(); for (const [key, value] of Object.entries(registrationCredentials)) { const input = $(`[name="${key}"]`, fields); if (input) input.value = value; } });
    }
  }
  function applyFilters() {
    const query = $('#search-input').value.trim().toLocaleLowerCase('fr');
    const category = $('.filter-chip.selected')?.dataset.category || 'Tout voir'; let visible = 0;
    $$('.product-card').forEach(card => {
      const matchQuery = card.dataset.name.includes(query);
      const matchCategory = category === 'Tout voir' || card.dataset.category.toLocaleLowerCase('fr') === category.toLocaleLowerCase('fr');
      card.hidden = !(matchQuery && matchCategory); if (!card.hidden) visible++;
    });
    $('#empty-state').hidden = visible > 0;
  }

  $('#search-form').addEventListener('submit', event => { event.preventDefault(); applyFilters(); $('#boutique').scrollIntoView({ behavior: 'smooth' }); });
  $('#search-input').addEventListener('input', applyFilters);
  $('#filters').addEventListener('click', event => {
    const button = event.target.closest('.filter-chip'); if (!button) return;
    $$('.filter-chip').forEach(chip => chip.classList.toggle('selected', chip === button)); applyFilters();
  });
  $('#product-grid').addEventListener('click', event => {
    const image = event.target.closest('[data-product-open]');
    if (image) { openProduct(image.closest('.product-card')); return; }
    const fav = event.target.closest('.favorite-button');
    if (fav) {
      const card = fav.closest('.product-card'); const key = `${card.dataset.name}`;
      if (favorites.has(key)) favorites.delete(key); else favorites.add(key);
      localStorage.setItem('oshop-favorites', JSON.stringify([...favorites]));
      fav.classList.toggle('active', favorites.has(key)); fav.setAttribute('aria-pressed', String(favorites.has(key))); renderCounts();
      toast(favorites.has(key) ? 'Ajouté à vos favoris' : 'Retiré de vos favoris'); return;
    }
    const add = event.target.closest('.quick-add'); if (!add) return;
    addToCart({ id: add.dataset.id || add.dataset.name, name: add.dataset.name, price: Number(add.dataset.price), image: add.dataset.image });
  });
  function showDetailPhoto(index) {
    if (!detailProduct) return;
    detailPhotoIndex = (index + detailProduct.images.length) % detailProduct.images.length;
    $('#detail-image').src = detailProduct.images[detailPhotoIndex];
    $$('.detail-thumbnail').forEach((thumb, i) => thumb.classList.toggle('active', i === detailPhotoIndex));
  }
  function openProduct(card) {
    detailProduct = JSON.parse(card.dataset.product); detailPhotoIndex = 0;
    $('#detail-name').textContent = detailProduct.name;
    $('#detail-category').textContent = detailProduct.category;
    $('#detail-old-price').textContent = `${money(detailProduct.price)}`;
    $('#detail-sale-price').textContent = money(detailProduct.salePrice);
    $('#detail-discount').textContent = `-${Math.round(detailProduct.discount)}%`;
    $('#detail-description').textContent = detailProduct.description;
    $('#detail-seller').textContent = `Vendu par ${detailProduct.seller}`;
    $('#detail-stock').textContent = detailProduct.stock > 0 ? `${detailProduct.stock} article(s) disponible(s)` : 'Disponibilité à confirmer';
    const thumbs = $('#detail-thumbnails'); thumbs.replaceChildren();
    detailProduct.images.forEach((src, i) => { const button = document.createElement('button'); button.type = 'button'; button.className = `detail-thumbnail${i === 0 ? ' active' : ''}`; button.setAttribute('aria-label', `Afficher la photo ${i + 1}`); const img = document.createElement('img'); img.src = src; img.alt = ''; button.append(img); button.addEventListener('click', () => showDetailPhoto(i)); thumbs.append(button); });
    showDetailPhoto(0); setModal(productModal, true);
  }
  $('.gallery-arrow.previous').addEventListener('click', () => showDetailPhoto(detailPhotoIndex - 1));
  $('.gallery-arrow.next').addEventListener('click', () => showDetailPhoto(detailPhotoIndex + 1));
  $('#detail-add').addEventListener('click', () => { if (!detailProduct) return; addToCart({ id: detailProduct.id || detailProduct.name, name: detailProduct.name, price: detailProduct.salePrice, image: detailProduct.images[detailPhotoIndex] }); setModal(productModal, false); });
  $$('.product-card').forEach(card => {
    const button = $('.favorite-button', card); const isFav = favorites.has(card.dataset.name);
    button.classList.toggle('active', isFav); button.setAttribute('aria-pressed', String(isFav));
  });
  $('#cart-open').addEventListener('click', event => { event.preventDefault(); renderCart(); setModal(cartModal, true); });
  const desktopMenuToggle = $('#desktop-menu-toggle');
  const desktopMenuPanel = $('#desktop-menu-panel');
  function setDesktopMenu(open) {
    desktopMenuToggle.setAttribute('aria-expanded', String(open));
    desktopMenuToggle.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
    desktopMenuPanel.hidden = !open;
  }
  desktopMenuToggle.addEventListener('click', () => setDesktopMenu(desktopMenuPanel.hidden));
  desktopMenuPanel.addEventListener('click', event => {
    if (event.target.closest('a')) setDesktopMenu(false);
  });
  $('#desktop-menu-login').addEventListener('click', () => { setDesktopMenu(false); openAuth('login'); });
  document.addEventListener('click', event => {
    if (!event.target.closest('.desktop-menu')) setDesktopMenu(false);
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !desktopMenuPanel.hidden) {
      setDesktopMenu(false);
      desktopMenuToggle.focus();
    }
  });

  $('#login-open').addEventListener('click', () => openAuth('login'));
  $('#profile-open').addEventListener('click', () => openAuth('login'));
  $('#seller-open').addEventListener('click', () => openAuth('register'));
  function toggleMobileFavorites(event) {
    event.preventDefault();
    const onlyFavorites = $('#favorites-nav').dataset.showing === 'favorites';
    $('#favorites-nav').dataset.showing = onlyFavorites ? '' : 'favorites';
    $('#favorites-nav').classList.toggle('active', !onlyFavorites);
    $('#favorites-nav-secondary').classList.toggle('active', !onlyFavorites);
    $('.bottom-nav a[href="#accueil"]').classList.toggle('active', onlyFavorites);
    let visible = 0;
    $$('.product-card').forEach(card => { card.hidden = !onlyFavorites ? !favorites.has(card.dataset.name) : false; if (!card.hidden) visible++; });
    $('#empty-state').hidden = visible > 0;
    if (!onlyFavorites) $('#boutique').scrollIntoView({ behavior: 'smooth' });
    else { $('#search-input').value = ''; $$('.filter-chip').forEach((chip, i) => chip.classList.toggle('selected', i === 0)); $('#boutique').scrollIntoView({ behavior: 'smooth' }); }
  }
  $('#favorites-nav').addEventListener('click', toggleMobileFavorites);
  $('#favorites-nav-secondary').addEventListener('click', toggleMobileFavorites);
  $$('.auth-tab').forEach(button => button.addEventListener('click', () => setAuthMode(button.dataset.authMode)));
  $('#auth-form').addEventListener('click', event => {
    const roleButton = event.target.closest('[data-role]');
    if (roleButton) window.location.href = `inscription.php?role=${encodeURIComponent(roleButton.dataset.role)}`;
  });
  $$('[data-close]').forEach(button => button.addEventListener('click', () => setModal(button.closest('.modal-backdrop'), false)));
  [authModal, cartModal, productModal].forEach(modal => modal.addEventListener('click', event => { if (event.target === modal) setModal(modal, false); }));
  document.addEventListener('keydown', event => { if (event.key === 'Escape') [authModal, cartModal, productModal].forEach(modal => setModal(modal, false)); });
  $('#auth-form').addEventListener('submit', async event => {
    event.preventDefault(); const form = event.currentTarget;
    if (!form.reportValidity()) return;
    const message = $('#form-message');
    if (authMode === 'register' && authStep === 1) {
      const password = $('input[name="password"]', form).value;
      const confirmation = $('input[name="password_confirmation"]', form).value;
      if (password !== confirmation) { message.textContent = 'Les deux mots de passe ne correspondent pas.'; message.classList.add('error'); return; }
      if (authRole !== 'customer') {
        registrationCredentials = Object.fromEntries(new FormData(form));
        authStep = 2; renderRegistrationStep(); return;
      }
    }
    const button = $('.auth-submit', form); button.disabled = true;
    try {
      let response;
      if (authMode === 'login') {
        const values = Object.fromEntries(new FormData(form));
        response = await fetch('api/auth.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ...values, action: 'login' }) });
      } else {
        const values = new FormData(form);
        for (const [key, value] of Object.entries(registrationCredentials)) values.set(key, value);
        values.set('action', 'register'); values.set('role', authRole);
        response = await fetch('api/auth.php', { method: 'POST', body: values });
      }
      const result = await response.json(); if (!response.ok || !result.ok) throw new Error(result.message || 'Une erreur est survenue.');
      message.textContent = `Bienvenue ${result.user.name} !`;
      if (authReturnToMarket && result.user.role === 'customer') { window.location.href = 'commande.php?reprendre=1'; return; }
      if (result.user.role === 'seller') { setTimeout(() => { window.location.href = 'vendeur.php'; }, 700); return; }
      if (result.user.role === 'courier') { setTimeout(() => { window.location.href = 'livreur.php'; }, 700); return; }
      setTimeout(() => { setModal(authModal, false); toast(result.message); }, 700);
    } catch (error) { message.textContent = error.message; message.classList.add('error'); }
    finally { button.disabled = false; }
  });
  $('#checkout-button').addEventListener('click', () => { window.location.href = 'commande.php'; });

  const slides = [
    { files: ['assets/images/livreur-jaune.jpg'], fallback: 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?auto=format&fit=crop&w=1400&q=88', bg: '#f5b900', alt: 'Livreur à scooter jaune transportant des colis', title: 'Vos commandes prennent la route', text: 'Une livraison pratique, tout près de vous.' },
    { files: ['assets/images/produits-colis.jpg'], fallback: 'https://images.unsplash.com/photo-1441984904996-e0b6ba687e04?auto=format&fit=crop&w=1400&q=88', bg: '#f58219', alt: 'Colis ouvert rempli de produits variés', title: 'Des trouvailles pour tous', text: 'Mode, maison, beauté et bien plus encore.' },
    { files: ['assets/images/livreur-pluie.jpg'], fallback: 'https://images.unsplash.com/photo-1555529669-e69e7aa0ba9a?auto=format&fit=crop&w=1400&q=88', bg: '#281a20', alt: 'Livreur à moto sous la pluie avec son sac de livraison', title: 'Même sous la pluie, on livre', text: 'Vos commandes continuent leur chemin.' },
    { files: ['assets/images/livreur-rouge.jpg'], fallback: 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?auto=format&fit=crop&w=1400&q=88', bg: '#ffffff', alt: 'Livreur souriant sur un scooter rouge', title: 'Livraison avec le sourire', text: 'O’Shop vous rapproche de vos vendeurs.' }
  ];
  let slideIndex = 0; const heroImage = $('.hero-photo');
  $('.hero-dots').innerHTML = slides.map((_, i) => `<i${i === 0 ? ' class="active"' : ''}></i>`).join('');
  function setSlide(index) {
    slideIndex = (index + slides.length) % slides.length; const slide = slides[slideIndex];
    heroImage.style.opacity = '.4';
    setTimeout(() => {
      heroImage.onerror = null; heroImage.style.objectFit = 'contain'; heroImage.style.backgroundColor = slide.bg;
      $('.hero-art').style.backgroundColor = slide.bg;
      $('.hero-shade').style.background = 'linear-gradient(0deg,rgba(0,0,0,.04),transparent 32%)';
      heroImage.alt = slide.alt;
      let candidate = 0;
      const tryImage = () => {
        if (candidate >= slide.files.length) {
          heroImage.onerror = null; heroImage.style.objectFit = 'cover'; heroImage.src = slide.fallback; return;
        }
        heroImage.onerror = tryImage; heroImage.src = slide.files[candidate++];
      };
      heroImage.style.opacity = '1'; tryImage();
    }, 120);
    $('.hero-tag b').textContent = slide.title; $('.hero-tag small').textContent = slide.text;
    $$('.hero-dots i').forEach((dot, i) => dot.classList.toggle('active', i === slideIndex));
    $('.hero-number').innerHTML = `0${slideIndex + 1} <span>/ 0${slides.length}</span>`;
  }
  $('#hero-prev').addEventListener('click', () => setSlide(slideIndex - 1));
  $('#hero-next').addEventListener('click', () => setSlide(slideIndex + 1));
  setSlide(0);
  setInterval(() => { if (!document.hidden) setSlide(slideIndex + 1); }, 6500);
  $$('.category-link').forEach(button => button.addEventListener('click', () => {
    const category = button.dataset.categoryLink;
    const chip = $$('.filter-chip').find(item => item.dataset.category.toLocaleLowerCase('fr') === category.toLocaleLowerCase('fr'));
    if (chip) { $$('.filter-chip').forEach(item => item.classList.toggle('selected', item === chip)); applyFilters(); }
    $('#favorites-nav').dataset.showing = ''; $('#favorites-nav').classList.remove('active'); $('#favorites-nav-secondary').classList.remove('active');
    $('#search-input').value = ''; $('#boutique').scrollIntoView({ behavior: 'smooth' });
    $$('.category-link').forEach(item => item.classList.toggle('active', item === button));
  }));
  renderCart();
})();
