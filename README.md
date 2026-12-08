# O’Shop

Marketplace responsive en français construite en PHP, HTML, CSS et JavaScript, avec MySQL.

## Démarrer avec WAMP

1. Démarrez Apache et MySQL dans WAMP.
2. Dans phpMyAdmin, importez `database/database.sql`. Si vous avez déjà installé l’ancienne version d’O’Shop, sauvegardez d’abord votre base puis exécutez une seule fois `database/migration-inscription.sql`.
3. Modifiez les valeurs de connexion dans `.env` (base `oshop`, utilisateur `root`).
4. Ouvrez `http://localhost/vrai/`.

La page d’accueil utilise des produits de démonstration lorsque la base ne contient pas encore de produits. Les images de démonstration sont chargées depuis Unsplash; une connexion Internet du navigateur est requise pour les afficher.

Les rôles enregistrés sont client, vendeur et livreur. Les comptes et produits sont stockés dans MySQL; les mots de passe sont enregistrés avec `password_hash`.

## Paiement d’activation vendeur et livreur

L’inscription vendeur/livreur crée un compte en attente, puis ouvre la page de paiement fixe à 1 000 FCFA. Le compte et le premier produit vendeur ne sont activés qu’après vérification SasPay côté serveur. Le checkout utilise une URL publique HTTPS pour verifier le paiement cote serveur.

Pour une base existante, importez `database/migration-inscription-paiement.sql` si elle n'a pas encore ete creee. Si la table existe deja, executez `database/migration-saspay.sql`. Configurez `SASPAY_API_KEY` et `APP_BASE_URL` dans `.env`; `SASPAY_API_BASE_URL` est facultative. Activez les paiements XOF/Cote d'Ivoire et le scope PAYIN ou BOTH pour votre cle. Activez PHP cURL. Pour les comptes vendeur/livreur sans adresse e-mail, renseignez `SASPAY_CUSTOMER_EMAIL`.

Le payeur choisit l’opérateur sur le checkout sécurisé SasPay. Le serveur vérifie le montant et le statut avant d’activer l’inscription.


Une cle `sk_test_` utilise automatiquement le sandbox. Une cle live utilise l'API de production. SasPay exige une adresse e-mail de paiement valide; `SASPAY_CUSTOMER_EMAIL` sert de valeur de remplacement si l'utilisateur s'est inscrit avec son numero.


Mot de passe oublie : importez `database/migration-password-reset.sql` sur une base existante. Le lien expire apres 30 minutes et n?est utilisable qu?une fois. Configurez l?envoi de courriels dans PHP/WAMP (`mail()`), definissez `MAIL_FROM` et `APP_BASE_URL` dans `.env`, puis testez la reception du message.
