# Homely

Application web format mobile pour gérer les tâches ménagères à plusieurs, par foyer.
Backend **Symfony 7 + API Platform**, frontend **Twig + CSS + JS vanilla** (aucune logique métier côté front : calculs de saleté, tri et dates 100% backend).

## Design — inspiré de Tody

- Palette « Iris » (clair + sombre) : un seul accent violet, neutres teintés, statuts toujours en texte + fond + symbole (✓ ● ▲), jamais la couleur seule.
- Écran d'accueil : grille de tuiles pastel par pièce (pastille icône + badge de statut « À jour / Bientôt / En retard »). Pastille, fond et texte dérivent de `Room.color` via la syntaxe oklch relative (`style.css`).
- Écran pièce : carte héros pastel avec anneau de progression (% de tâches à jour, calculé dans `Room::getCleanPercent`), tâches groupées en retard / bientôt / à jour, barre de progression et libellé ("Dans 3 jours", "Aujourd'hui", "2 jours de retard").
- Bouton rond ✓ pour valider une tâche (équivalent du "Just Did It" de Tody), avec toast « Annuler » pendant 15 minutes.
- Ajout de pièces / tâches via une feuille modale (bouton + en haut à droite), avec suggestions issues du catalogue (tables `room_type` et `task`).
- Thème clair / sombre (bouton dans Paramètres, préférence mémorisée dans `localStorage`).

Toute la logique de saleté (`status`, `progressPercent`, `dueLabel`) est calculée dans `src/Service/Dirtiness.php` et exposée en lecture par l'API comme par les pages Twig : le front ne fait qu'afficher ces champs.

## Comptes et foyers

L'accès à l'application nécessite un compte (email + mot de passe). À l'inscription, on choisit :

- **Créer un foyer** : génère un code d'invitation à 6 caractères à partager avec les autres membres.
- **Rejoindre un foyer** existant avec ce code.

Un utilisateur peut appartenir à **plusieurs foyers** (page `/foyers`) : en créer un autre, en rejoindre un avec un code, changer de foyer actif (mémorisé en session, voir `CurrentFoyer`), ou le **quitter**. Le **créateur** (`Foyer.owner`) ne peut pas quitter son foyer mais peut le **supprimer** (pièces, tâches et historiques supprimés en cascade pour tous les membres). Un utilisateur sans foyer est redirigé vers `/foyers`.

Toutes les pièces appartiennent à un foyer ; chaque utilisateur ne voit que les pièces des foyers dont il est membre (`RoomController::denyUnlessSameFoyer`), l'accueil affichant celles du foyer actif.

## Modèle de données

- **Foyer** : `name`, `inviteCode` (unique), `owner` (créateur) — regroupe des `User` (many-to-many) et des `Room`.
- **User** : `email` (identifiant de connexion), `pseudo`, `password` (hashé), `foyers` (table `user_foyer`).
- **RoomType** (catalogue, lecture seule) : `label` — type de pièce (Cuisine, Salon, Salle de bain, WC, Chambre, Autre), pré-rempli par migration.
- **Task** (catalogue, lecture seule) : `label`, `roomType`, `defaultFrequencyDays` — tâches proposées par type de pièce, pré-remplies par migration.
- **Room** (pièce) : `label` (unique par foyer), `roomType`, `color`, `position`, `foyer` + champs calculés `status`, `taskCount`, `overdueCount`, `dueSoonCount`.
- **RoomTask** (tâche choisie dans une pièce) : `room`, `task`, `frequencyDays`, `lastDoneAt` (unique `room`+`task`) + champs calculés `status`, `progressPercent`, `dueLabel`.
- **ShoppingItem** (liste de courses du foyer) : `foyer`, `label`, `quantity` (libre), `category` (rayon, catalogue `ShoppingCatalog`), `addedBy`, `checkedAt`, `checkedBy`. Cochés = dans le caddie, supprimés via « Vider les cochés ».
- **ShoppingSuggestion** : historique des articles du foyer (`label`, `category`, `useCount`), alimente l'autocomplétion, les raccourcis et le rayon par défaut ; survit à « Vider les cochés ».
- **TaskLog** (historique) : `roomTask`, `doneAt`, `doneBy`. Supprimé en cascade avec sa RoomTask (RG4 actée : pas de soft delete/archivage).

## Pages

| Route | Description |
|---|---|
| `GET /login`, `POST /login` | Connexion |
| `GET /register` | Choix créer / rejoindre un foyer |
| `POST /register/creer`, `POST /register/rejoindre` | Création de compte |
| `GET /` | Accueil : grille des pièces du foyer |
| `GET /foyers` | Mes foyers : liste, créer, rejoindre |
| `POST /foyers/creer`, `/foyers/rejoindre` | Créer / rejoindre un foyer (devient le foyer actif) |
| `POST /foyers/{id}/activer`, `/quitter`, `/supprimer` | Changer de foyer actif / quitter / supprimer (créateur uniquement) |
| `POST /rooms` | Créer une pièce |
| `GET /rooms/{id}` | Détail d'une pièce, liste des tâches |
| `POST /rooms/{id}/tasks` | Créer une tâche |
| `POST /rooms/{id}/tasks/catalogue` | Ajouter en masse des tâches suggérées (catalogue en base : `task`) |
| `POST /room-tasks/{id}/complete` | Marquer une tâche comme faite |
| `GET /courses` | Liste de courses du foyer actif |
| `POST /courses/ajouter`, `/courses/{id}/basculer`, `/courses/{id}/supprimer`, `/courses/{id}/rayon`, `/courses/vider-coches` | Ajouter / cocher-décocher / supprimer / vider les cochés |

## API (référence / catalogue, JSON)

| Méthode | Route | Description |
|---|---|---|
| GET | `/api/room_types`, `/api/room_types/{id}` | Types de pièces + tâches du catalogue (lecture seule) |
| GET | `/api/tasks` (`?roomType=`), `/api/tasks/{id}` | Catalogue de tâches (lecture seule) |
| GET/POST/PATCH/DELETE | `/api/rooms`, `/api/rooms/{id}` | API Platform (nécessite d'être connecté) |
| GET/POST/PATCH/DELETE | `/api/room_tasks`, `/api/room_tasks/{id}` (+ `POST /api/room_tasks/{id}/complete`) | API Platform (nécessite d'être connecté) |

## Installation (Docker)

```bash
cd homely
cp .env .env.local   # ajuste APP_SECRET, POSTGRES_* si besoin
docker compose up -d --build
docker compose exec app php bin/console doctrine:migrations:migrate --no-interaction
docker compose exec app php bin/console app:load-demo-data   # foyer + user de démo + 4 pièces / 12 tâches
```

Ouvre `http://127.0.0.1:8000/` (ou le port défini par `APP_PORT`). Identifiants de démo : `demo@homely.app` / `demodemo`.

## PWA et notifications push

Homely est installable (manifest + service worker `public/sw.js`) et envoie des notifications push avec pastille sur l'icône : **tâches en retard** (chaque matin) et **article ajouté aux courses** par un autre membre du foyer. Pastille = tâches en retard + articles à acheter, effacée à l'ouverture de l'app.

Mise en place (une fois) :

```bash
composer update minishlink/web-push                      # met à jour composer.lock
docker compose exec app php bin/console doctrine:migrations:migrate --no-interaction
docker compose exec app php bin/console app:push:generate-keys   # → copier les 3 lignes dans .env.local (serveur)
docker compose up -d --force-recreate app                # relit .env.local
```

`VAPID_SUBJECT` doit être un `mailto:` ou une URL `https://` valide (Apple rejette sinon). Changer les clés plus tard oblige chaque appareil à se réabonner.

Rappel quotidien des tâches en retard (cron de l'hôte, ex. 8h30) :

```cron
30 8 * * * docker exec homely_app php bin/console app:push:overdue-tasks
```

`--dry-run` affiche sans envoyer. Chaque utilisateur active les notifications sur chaque appareil depuis **Paramètres → Notifications** (bouton « Tester » inclus). iPhone : iOS ≥ 16.4 et app ajoutée à l'écran d'accueil.

## Pistes de suite

- Historique visible dans l'UI (l'endpoint `task_logs` existe déjà côté API).
- Notifications de rappel.
- Gestion des membres du foyer (renommer, retirer un compte).
