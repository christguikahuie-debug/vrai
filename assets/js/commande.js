(() => {
  const money = value => `${Number(value).toLocaleString('fr-FR')} FCFA`;
  const readStored = key => { try { return JSON.parse(localStorage.getItem(key) || 'null'); } catch { return null; } };
  const cart = readStored('oshop-cart') || [];
  const draft = readStored('oshop-order-draft') || {};
  const isCustomer = document.querySelector('#checkout-view').dataset.authenticated === 'true';
  const list = document.querySelector('#market-list');
  const message = document.querySelector('#order-message');
  const locationStatus = document.querySelector('#location-status');
  const mapElement = document.querySelector('#order-map');
  let position = null;
  let marker = null;
  let map = null;

  cart.forEach(item => {
    const row = document.createElement('div'); row.className = 'market-row';
    const image = document.createElement('img'); image.src = item.image || ''; image.alt = '';
    const info = document.createElement('div');
    const name = document.createElement('b'); name.textContent = item.name;
    const qty = document.createElement('small'); qty.textContent = `Quantité : ${item.qty}`;
    info.append(name, qty);
    const price = document.createElement('strong'); price.textContent = money(Number(item.price) * Number(item.qty));
    row.append(image, info, price); list.append(row);
  });

  const total = cart.reduce((sum, item) => sum + Number(item.price) * Number(item.qty), 0);
  document.querySelector('#estimated-total').textContent = money(total);
  const shoppingList = document.querySelector('#shopping-list');
  const budgetInput = document.querySelector('#budget');
  if (draft.budget && !budgetInput.value) budgetInput.value = draft.budget;
  if (!shoppingList.value.trim()) shoppingList.value = draft.shoppingList || cart.map(item => `${item.name} x ${item.qty}`).join('\n');
  const confirmButton = document.querySelector('#send-market');
  if (!cart.length) {
    list.innerHTML = '<p class="location-status">Aucun produit du panier. Le livreur achètera les articles indiqués dans votre liste.</p>';
  }

  if (window.L && mapElement) {
    map = L.map(mapElement).setView([5.35, -4.01], 11);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
    if (draft.position && Number.isFinite(Number(draft.position.latitude)) && Number.isFinite(Number(draft.position.longitude))) {
      position = draft.position;
      map.setView([position.latitude, position.longitude], 16);
      marker = L.marker([position.latitude, position.longitude]).addTo(map).bindPopup('Point de livraison');
      locationStatus.textContent = position.address || 'Point de livraison restaure.';
    }
  }

  if (map) map.on('click', async event => {
    position = { latitude: event.latlng.lat, longitude: event.latlng.lng };
    if (marker) marker.remove();
    marker = L.marker(event.latlng).addTo(map).bindPopup('Point de livraison').openPopup();
    locationStatus.textContent = "Recherche de l'adresse du point choisi...";
    position.address = await getAddress(position.latitude, position.longitude);
    locationStatus.textContent = `Point de livraison : ${position.address}`;
  });

  async function getAddress(lat, lon) {
    try {
      const response = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lon}`);
      const data = await response.json();
      return data.display_name || `${lat}, ${lon}`;
    } catch { return `${lat}, ${lon}`; }
  }

  function requestLocation() {
    return new Promise((resolve, reject) => {
      if (!navigator.geolocation) { reject(new Error('La géolocalisation n’est pas disponible sur cet appareil.')); return; }
      locationStatus.textContent = 'Recherche de votre position…';
      navigator.geolocation.getCurrentPosition(async result => {
        position = { latitude: result.coords.latitude, longitude: result.coords.longitude };
        if (map) {
          map.setView([position.latitude, position.longitude], 16);
          if (marker) marker.remove();
          marker = L.marker([position.latitude, position.longitude]).addTo(map).bindPopup('Point de livraison').openPopup();
        }
        position.address = await getAddress(position.latitude, position.longitude);
        locationStatus.textContent = `Position de livraison : ${position.address}`;
        resolve(position);
      }, error => {
        const text = error.code === 1
          ? 'Autorisation refusée. Autorisez la localisation dans votre navigateur, puis réessayez.'
          : 'Position introuvable. Vérifiez que la localisation est activée et réessayez.';
        locationStatus.textContent = text;
        reject(new Error(text));
      }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 });
    });
  }

  document.querySelector('#locate-me').addEventListener('click', async () => {
    message.textContent = '';
    try { await requestLocation(); }
    catch (error) { message.textContent = error.message; }
  });

  confirmButton.addEventListener('click', async () => {
    message.textContent = '';
    const budget = Number(document.querySelector('#budget').value);
    const shoppingText = shoppingList.value.trim();
    if (!budget || budget < total) {
      message.textContent = `Saisissez un budget d’au moins ${money(total)}.`;
      document.querySelector('#budget').focus();
      document.querySelector('#budget').scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }
    if (!shoppingText) {
      message.textContent = 'Complétez la liste des articles à acheter.';
      shoppingList.focus(); shoppingList.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }
    confirmButton.disabled = true;
    confirmButton.firstChild.textContent = 'Vérification de la localisation…';
    try {
      if (!position) await requestLocation();
      localStorage.setItem('oshop-order-draft', JSON.stringify({
        items: cart.map(item => ({ id: item.id, qty: item.qty })),
        budget, shoppingList: shoppingText, position
      }));
      if (!isCustomer) {
        message.textContent = 'Votre marche est enregistre. Connectez-vous pour continuer : ';
        const loginLink = document.createElement('a');
        loginLink.href = 'index.php?connexion=1&retour=commande.php';
        loginLink.textContent = 'Se connecter comme client';
        message.append(loginLink);
        return;
      }
      location.href = 'paiement.php';
    } catch (error) {
      message.textContent = error.message;
      locationStatus.scrollIntoView({ behavior: 'smooth', block: 'center' });
    } finally {
      confirmButton.disabled = false;
      confirmButton.firstChild.textContent = 'Continuer vers le paiement';
    }
  });

  const orderId = new URLSearchParams(location.search).get('suivi');
  async function loadTracking() {
    if (!orderId) return;
    try {
      const response = await fetch(`api/orders.php?track=${encodeURIComponent(orderId)}`, { cache: 'no-store' });
      const data = await response.json(); if (!data.ok) return;
      const labels = { pending: 'En attente d’un livreur', confirmed: 'Livreur trouvé', shipped: 'En cours de livraison', delivered: 'Livré', cancelled: 'Annulé' };
      document.querySelector('#tracking-panel').hidden = false;
      document.querySelector('#tracking-status').textContent = labels[data.order.status] || data.order.status;
      document.querySelector('#tracking-courier').textContent = data.order.courier ? `Votre livreur : ${data.order.courier}` : 'Recherche d’un livreur disponible…';
      document.querySelector('#tracking-address').textContent = data.order.delivery_address;
      document.querySelector('#tracking-shopping-list').textContent = `Articles demandés : ${data.order.shopping_list || ''}`;
      const events = document.querySelector('#tracking-events'); events.replaceChildren();
      data.events.forEach(item => {
        const row = document.createElement('div'); row.className = 'tracking-event';
        const dot = document.createElement('i'), text = document.createElement('div'), note = document.createElement('span'), time = document.createElement('time');
        note.textContent = item.note; time.textContent = new Date(item.created_at).toLocaleString('fr-FR');
        text.append(note, time); row.append(dot, text); events.append(row);
      });
    } catch { /* Le suivi réessaie au prochain cycle. */ }
  }
  if (orderId) {
    document.querySelector('#checkout-view').hidden = true;
    document.querySelector('#tracking-panel').hidden = false;
    loadTracking(); setInterval(loadTracking, 10000);
  }
})();
