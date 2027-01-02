# Homely

Application web mobile (PWA) pour gérer le **ménage** et les **courses** à plusieurs, par foyer.

Backend **Symfony 7.2 + API Platform 3 (PHP 8.4, PostgreSQL 16)**, frontend **Twig + CSS + JS vanilla**. Aucune logique métier côté front : calculs de saleté, tri et dates sont 100 % backend.

## Fonctionnalités

- **Ménage** : pièces et tâches récurrentes avec fréquence, statut (À jour / Bientôt / En retard), progression et libellé d'échéance. Validation d'une tâche en un tap (✓), avec toast « Annuler » pendant 15 minutes.
- **Aides ménage** : ampoule sur une tâche = recette. Base commune fournie par le catalogue, modifiable par foyer (retour à la base possible). Bouton « À faire », puis « Fait » tant que la tâche validée est à jour.
- **Tâches ponctuelles** : tâches uniques du foyer (notes, échéance optionnelle), affichées sur la page Ménage.
- **Points** : chaque tâche vaut 1 à 3 points selon la pénibilité (réglable), une fois par jour ; classement du foyer sur l'Accueil (semaine et total).
- **Mode vacances** : « Je pars » / « Je suis de retour » dans Paramètres, pour tout le foyer. Les jours d'absence ne comptent pas dans le vieillissement des tâches ; les échéances des tâches ponctuelles ne bougent pas.
- **Courses** : liste partagée par rayons personnalisables (ajout, renommage, couleur, ordre, suppression), icônes/emojis par article, quantité libre, autocomplétion et raccourcis issus de l'historique, « Vider les cochés ».
- **Foyers** : un utilisateur peut appartenir à plusieurs foyers, avec code d'invitation, foyer actif, quitter / supprimer.
- **PWA et notifications push** : installable, pastille sur l'icône, rappel quotidien des tâches en retard, alerte à l'ajout d'un article par un autre membre.
- **Thème clair / sombre**, palette licorne, statuts toujours en texte + fond + symbole (jamais la couleur seule).

## Navigation

Barre à 4 onglets : **Accueil** (cartes de synthèse Ménage / Courses avec anneau de progression), **Ménage**, **Courses** (badge = articles à acheter), **Paramètres**.

Toute la logique de saleté (`status`, `progressPercent`, `dueLabel`) est calculée dans `src/Service/Dirtiness.php` et exposée en lecture par l'API comme par les pages Twig. Le pourcentage « à jour » d'une pièce vient de `Room::getCleanPercent`. Les teintes des pièces dérivent de `Room.color` via la syntaxe oklch relative (`style.css`).

## Comptes et foyers

L'accès nécessite un compte (email + mot de passe). À l'inscription :

- **Créer un foyer** : génère un code d'invitation à 6 caractères à partager.
- **Rejoindre un foyer** avec ce code.

Un utilisateur peut avoir **plusieurs foyers** (`/foyers`) : en créer, en rejoindre, changer de foyer actif (mémorisé en session, `CurrentFoyer`), le quitter. Le **créateur** (`Foyer.owner`) ne peut pas quitter son foyer mais peut le **supprimer** (pièces, tâches, courses et historiques supprimés en cascade). Un utilisateur sans foyer est redirigé vers `/foyers`.

Dans **Paramètres**, on peut aussi **créer directement le compte d'un membre** (email, pseudo, mot de passe) rattaché au foyer actif.

Chaque utilisateur ne voit que les données des foyers dont il est membre (`RoomController::denyUnlessSameFoyer`).

### Mot de passe, suppression, administration

- **Mot de passe oublié** : lien par e-mail (30 min, usage unique). Renseigner `MAILER_DSN`, `MAILER_FROM` et `DEFAULT_URI` (adresse publique de l'app) dans `.env.local`.
- **Supprimer mon compte** (Paramètres) : les foyers sans autre membre sont supprimés, les autres sont transmis au compte le plus ancien.
- **Administration** (`/admin`) : premier admin avec `docker compose exec app php bin/console app:user:promote <email>`.

## Modèle de données

- **Foyer** : `name`, `inviteCode` (unique), `owner` — regroupe des `User` (many-to-many) et des `Room`.
- **User** : `email` (identifiant), `pseudo`, `password` (hashé), `roles`, `foyers` (table `user_foyer`).
- **RoomType** (catalogue, lecture seule) : `label` — Cuisine, Salon, Salle de bain, WC, Chambre, Autre ; pré-rempli par migration.
- **Task** (catalogue, lecture seule) : `label`, `roomType`, `defaultFrequencyDays` — tâches proposées par type de pièce.
- **Room** : `label` (unique par foyer), `roomType`, `color`, `position`, `foyer` + champs calculés `status`, `taskCount`, `overdueCount`, `dueSoonCount`.
- **RoomTask** : tâche choisie dans une pièce — `room`, `task`, `frequencyDays`, `lastDoneAt` (unique `room`+`task`) + champs calculés `status`, `progressPercent`, `dueLabel`.
- **TaskLog** : historique — `roomTask`, `doneAt`, `doneBy`. Supprimé en cascade avec sa RoomTask (pas de soft delete).
- **SpecialTask** : tâche ponctuelle — `foyer`, `label`, `notes`, `dueDate`, `doneAt`, avec **SpecialTaskLog** (`doneAt`, `doneBy`).
- **VacationPeriod** : `foyer`, `startedAt`, `endedAt` (vide = en cours). Déduite par `Dirtiness` ; `lastDoneAt` n'est jamais modifié.
- **TaskHelp** : aide d'un `foyer` pour une `Task` du catalogue (remplace `Task.defaultHelp` ; vide = aucune aide).
- **ShoppingCategory** : rayon du foyer — `label` (unique par foyer), `position`, `hue`.
- **ShoppingItem** : `foyer`, `label`, `quantity` (libre), `category`, `icon`, `addedBy`, `checkedAt`, `checkedBy`. Cochés = dans le panier, supprimés via « Vider les cochés ».
- **ShoppingSuggestion** : historique des articles du foyer (`label`, `category`, `useCount`) pour l'autocomplétion, les raccourcis et le rayon par défaut ; survit à « Vider les cochés ».
- **PushSubscription** : abonnement push par appareil — `user`, `endpoint` (unique), `publicKey`, `authToken`.

## Pages

| Route | Description |
|---|---|
| `GET /login`, `/logout` | Connexion / déconnexion |
| `GET /register`, `POST /register/creer`, `/register/rejoindre` | Inscription : créer ou rejoindre un foyer |
| `GET /` | Accueil : synthèse Ménage et Courses |
| `GET /menage` | Pièces, tâches en retard, tâches ponctuelles |
| `GET /foyers` | Mes foyers |
| `POST /foyers/creer`, `/foyers/rejoindre` | Créer / rejoindre (devient le foyer actif) |
| `POST /foyers/{id}/activer`, `/quitter`, `/supprimer` | Changer de foyer actif / quitter / supprimer (créateur) |
| `POST /rooms` | Créer une pièce |
| `GET /rooms/{id}` | Détail d'une pièce |
| `POST /rooms/{id}/tasks`, `/rooms/{id}/tasks/catalogue` | Créer une tâche / ajouter en masse depuis le catalogue |
| `POST /room-tasks/{id}/complete`, `/undo`, `/update`, `/delete` | Valider, annuler, modifier, supprimer une tâche |
| `POST /ponctuelles`, `/ponctuelles/{id}/update`, `/complete`, `/delete` | Tâches ponctuelles |
| `GET /courses` | Liste de courses du foyer actif |
| `POST /courses/ajouter`, `/courses/{id}/basculer`, `/rayon`, `/supprimer`, `/courses/vider-coches` | Gestion des articles |
| `POST /courses/rayons/ajouter`, `/renommer`, `/couleur`, `/deplacer`, `/supprimer` | Gestion des rayons |
| `GET /parametres` | Thème, notifications, code du foyer, membres, pièces, tâches |
| `POST /parametres/membres`, `/parametres/pieces/{id}/couleur`, `/parametres/taches/{id}`, `/parametres/taches/{id}/supprimer` | Actions des paramètres |
| `POST /parametres/vacances` | Démarrer / terminer le mode vacances du foyer |
| `POST /push/abonner`, `/push/desabonner`, `/push/test` | Abonnement push de l'appareil |

## API (JSON, API Platform)

| Méthode | Route | Description |
|---|---|---|
| GET | `/api/room_types`, `/api/room_types/{id}` | Types de pièces + tâches du catalogue (lecture seule) |
| GET | `/api/tasks` (`?roomType=`), `/api/tasks/{id}` | Catalogue de tâches (lecture seule) |
| GET/POST/PATCH/DELETE | `/api/rooms`, `/api/rooms/{id}` | Pièces (connecté) |
| GET/POST/PATCH/DELETE | `/api/room_tasks`, `/api/room_tasks/{id}` | Tâches de pièce (connecté) |
| POST | `/api/room_tasks/{id}/complete` | Valider une tâche |
| GET | `/api/task_logs` (`?roomTask=`) | Historique, paginé par 30 |

## Installation (Docker)

```bash
cd homely
cp .env .env.local   # ajuste APP_SECRET, DATABASE_*, DEFAULT_URI si besoin
docker compose up -d --build
docker compose exec app php bin/console app:load-demo-data   # foyer + user de démo + 4 pièces / 12 tâches
```

Les migrations sont appliquées automatiquement au démarrage du conteneur (`docker/entrypoint.sh`).

Ouvre `http://127.0.0.1:8080/` (ou le port défini par `APP_PORT`). Démo : `demo@homely.app` / `demodemo` (code foyer `DEMO1234`).

## PWA et notifications push

Homely est installable (manifest + service worker `public/sw.js`). Notifications : **tâches en retard** (chaque matin) et **article ajouté aux courses** par un autre membre. Pastille = tâches en retard + articles à acheter, effacée à l'ouverture de l'app.

Mise en place (une fois) :

```bash
docker compose exec app php bin/console app:push:generate-keys   # → copier les 3 lignes dans .env.local
docker compose up -d --force-recreate app                        # relit .env.local
```

`VAPID_SUBJECT` doit être un `mailto:` ou une URL `https://` valide (Apple rejette sinon). Changer les clés oblige chaque appareil à se réabonner.

Rappel quotidien des tâches en retard (cron de l'hôte, ex. 8h30) :

```cron
30 8 * * * docker exec homely_app php bin/console app:push:overdue-tasks
```

`--dry-run` affiche sans envoyer. Chaque utilisateur active les notifications par appareil depuis **Paramètres → Notifications** (bouton « Tester »). iPhone : iOS ≥ 16.4 et app ajoutée à l'écran d'accueil.

## Release

Un tag `X.Y.Z` déclenche le workflow GitHub Actions (`.github/workflows`) : build de l'image `linux/arm64` et push sur Docker Hub.

## Pistes de suite

- Historique des tâches visible dans l'UI (l'endpoint `task_logs` existe déjà côté API).
- Gestion des membres : renommer, retirer un compte.
