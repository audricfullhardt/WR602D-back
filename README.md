# Mini-Golf 3D — API Backend

API REST du jeu de mini-golf 3D. Elle gère les comptes joueurs, l'authentification
par JWT, l'enregistrement et le partage des scores, ainsi qu'un dashboard
back-office réservé aux administrateurs.

Construite avec **Symfony 8 / PHP 8.4** et **API Platform 4**. Les notifications
e-mail (score enregistré, score partagé) ne sont pas envoyées directement : l'API
appelle un **micro-service mailer** externe en HTTP.

> ⚠️ **Important :** le micro-service mailer doit tourner séparément sur le port
> **8001** pour que les e-mails partent. Sans lui, l'API fonctionne mais les
> notifications sont silencieusement ignorées (l'erreur est seulement journalisée).

---

## Prérequis

| Outil | Version | Usage |
|-------|---------|-------|
| PHP | **8.4+** | Exécution de l'application |
| Composer | 2.x | Dépendances PHP |
| Symfony CLI | dernière | Serveur de dev, commandes |
| Docker | 24+ | MySQL + Mailpit en conteneurs |
| Docker Compose | v2 | Orchestration (`docker compose`) |
| Extensions PHP | `intl`, `pdo_mysql`, `ctype`, `iconv`, `zip` | Requises par le projet |

Vérifier l'environnement :

```bash
php -v
composer --version
symfony check:requirements
```

---

## Installation et démarrage

Cloner le dépôt puis installer les dépendances :

```bash
git clone https://github.com/audricfullhardt/WR602D-back.git minigolf-back
cd minigolf-back
composer install
```

Créer le fichier `.env.local` (voir la section [Variables d'environnement](#variables-denvironnement)).

Générer la paire de clés JWT (obligatoire pour l'authentification) :

```bash
php bin/console lexik:jwt:generate-keypair
```

Vous pouvez ensuite suivre l'un des deux modes ci-dessous.

### Mode 1 — Docker standalone (recommandé)

Démarre **MySQL** et **Mailpit** (catcher SMTP) dans des conteneurs. L'API, elle,
tourne avec le serveur Symfony en local.

```bash
# 1. Démarrer la base + Mailpit en arrière-plan
docker compose up -d

# 2. Créer la base et jouer les migrations
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction

# 3. Lancer le serveur Symfony
symfony server:start -d
```

L'API est disponible sur l'URL affichée par `symfony server:start` (par défaut
`https://127.0.0.1:8000`).

- Interface web Mailpit : `docker compose port mailer 8025` donne le port HTTP exposé.
- MySQL est exposé sur `127.0.0.1:3306`.

Pour tout arrêter :

```bash
symfony server:stop
docker compose down        # ajouter -v pour supprimer aussi les données MySQL
```

> Le micro-service mailer (port 8001) **n'est pas** inclus dans ce `compose.yaml`.
> Lancez-le à part. Mailpit ne sert qu'à intercepter le SMTP de Symfony ; les
> notifications de score passent par le micro-service HTTP.

### Mode 2 — Développement sans Docker

Vous utilisez votre propre serveur MySQL local (déjà installé et démarré).

```bash
# 1. Créer une base de données MySQL nommée "minigolf" (ou autre)
#    et adapter DATABASE_URL dans .env.local en conséquence.

# 2. Créer la base et jouer les migrations
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction

# 3. Lancer le serveur
symfony server:start -d
# ou, sans Symfony CLI :
php -S 127.0.0.1:8000 -t public
```

Adaptez `DATABASE_URL` à vos identifiants MySQL locaux (utilisateur, mot de passe,
nom de base, port).

---

## Variables d'environnement

À placer dans `.env.local` (non versionné). Valeurs par défaut adaptées au
développement local :

```dotenv
# Base de données MySQL
DATABASE_URL="mysql://app:!ChangeMe!@127.0.0.1:3306/minigolf?serverVersion=8.0.32&charset=utf8mb4"

# Micro-service mailer (doit tourner sur ce port, voir plus haut)
MAILER_SERVICE_URL=http://localhost:8001

# Passphrase de la clé privée JWT (la même qu'à la génération de la paire de clés)
JWT_PASSPHRASE=changez-moi

# Secret applicatif Symfony (générer une valeur aléatoire)
APP_SECRET=changez-moi
```

Détails :

| Variable | Description |
|----------|-------------|
| `DATABASE_URL` | DSN de connexion MySQL. Adapter `user:password`, host, port, nom de base et `serverVersion`. |
| `MAILER_SERVICE_URL` | URL du micro-service mailer appelé en HTTP `POST /send`. **Doit pointer vers le service sur le port 8001.** |
| `JWT_PASSPHRASE` | Passphrase protégeant la clé privée JWT. Identique à celle saisie lors de `lexik:jwt:generate-keypair`. |
| `APP_SECRET` | Secret utilisé par Symfony (CSRF, signatures…). Générer une chaîne aléatoire de 32+ caractères. |

Variables optionnelles (valeurs par défaut dans `.env`) :

| Variable | Défaut | Description |
|----------|--------|-------------|
| `APP_ENV` | `dev` | Environnement (`dev`, `prod`, `test`). |
| `SHARE_TOKEN_TTL_HOURS` | `72` | Durée de validité d'un lien de partage de score, en heures. |
| `CORS_ALLOW_ORIGIN` | localhost | Regex des origines autorisées (CORS). |

Générer rapidement un `APP_SECRET` :

```bash
php -r 'echo bin2hex(random_bytes(16)), PHP_EOL;'
```

---

## Commandes utiles

```bash
# Migrations
php bin/console doctrine:migrations:migrate          # appliquer les migrations
php bin/console make:migration                       # générer une migration depuis les entités
php bin/console doctrine:migrations:status           # état des migrations

# Cache
php bin/console cache:clear                          # vider le cache
php bin/console cache:warmup                          # préchauffer le cache

# JWT
php bin/console lexik:jwt:generate-keypair           # générer la paire de clés
php bin/console lexik:jwt:generate-keypair --overwrite  # régénérer (écrase l'existante)

# Tests
php bin/phpunit                                       # lancer toute la suite PHPUnit
php bin/phpunit --filter ScoreTest                   # un test précis

# Divers
php bin/console debug:router                          # lister toutes les routes
php bin/console debug:container                       # lister les services
```

---

## Endpoints de l'API

API Platform préfixe les ressources par `/api`. Les contrôleurs custom exposent
leurs propres chemins. L'authentification se fait par **JWT** : envoyer
l'en-tête `Authorization: Bearer <token>`.

### Authentification & compte

| Méthode | URL | Auth | Description |
|---------|-----|------|-------------|
| `POST` | `/register` | Public | Crée un compte (`email`, `username`, `password` ≥ 8 caractères). |
| `POST` | `/login` | Public | Authentifie (`email`, `password`) et renvoie un JWT. |
| `GET` | `/api/me` | JWT (ROLE_USER) | Renvoie le profil de l'utilisateur connecté. |

### Scores (API Platform)

| Méthode | URL | Auth | Description |
|---------|-----|------|-------------|
| `GET` | `/api/scores` | Public | Liste des scores. Filtres : `user`, `holeNumber`, tri `order[completedAt]`. |
| `GET` | `/api/scores/{id}` | Public | Détail d'un score. |
| `POST` | `/api/scores` | JWT (ROLE_USER) | Enregistre un score (`strokes`, `holeNumber` 1–18). Déclenche un e-mail. |
| `DELETE` | `/api/scores/{id}` | JWT (ROLE_USER) | Supprime un score. |
| `POST` | `/scores/{id}/share` | JWT (ROLE_USER) | Crée un lien de partage et envoie un e-mail. Renvoie le token. |

### Liens de partage (API Platform)

| Méthode | URL | Auth | Description |
|---------|-----|------|-------------|
| `GET` | `/api/share_tokens/{id}` | Public | Détail d'un lien de partage. |
| `POST` | `/api/share_tokens` | JWT (ROLE_USER) | Crée un lien de partage pour un score. |

### Dashboard back-office

| Méthode | URL | Auth | Description |
|---------|-----|------|-------------|
| `GET` | `/dashboard/stats` | ROLE_ADMIN | Statistiques globales (parties, joueurs, meilleurs scores). |
| `GET` | `/dashboard/games/count` | ROLE_ADMIN | Nombre total de parties. |
| `GET` | `/dashboard/best-scores` | ROLE_ADMIN | Meilleur score par trou. |
| `GET` | `/dashboard/users/count` | ROLE_ADMIN | Nombre total de joueurs. |

### Documentation interactive

| Méthode | URL | Auth | Description |
|---------|-----|------|-------------|
| `GET` | `/api/docs` | Public | Documentation API Platform (Swagger UI / OpenAPI). |

Exemple de flux complet :

```bash
# 1. Créer un compte
curl -X POST https://127.0.0.1:8000/register \
  -H 'Content-Type: application/json' \
  -d '{"email":"joueur@example.com","username":"joueur","password":"motdepasse"}'

# 2. Se connecter et récupérer le JWT
TOKEN=$(curl -s -X POST https://127.0.0.1:8000/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"joueur@example.com","password":"motdepasse"}' | jq -r .token)

# 3. Enregistrer un score
curl -X POST https://127.0.0.1:8000/api/scores \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/ld+json' \
  -d '{"strokes":3,"holeNumber":5}'
```

---

## Dashboard back-office

Le dashboard est exposé sous `/dashboard/*` et **exige le rôle `ROLE_ADMIN`**.
Toute requête sans ce rôle reçoit un `403 Forbidden`.

Pour donner le rôle admin à un compte existant, mettre à jour son champ `roles`
en base :

```sql
UPDATE `user` SET roles = '["ROLE_ADMIN"]' WHERE email = 'admin@example.com';
```

L'utilisateur doit ensuite se reconnecter (`POST /login`) pour obtenir un JWT
contenant le nouveau rôle.

---

## Qualité de code

> PHP CS Fixer et PHPStan ne sont pas encore inclus dans `composer.json`.
> Les installer en `--dev` puis utiliser les commandes ci-dessous.

```bash
# Installation (une seule fois)
composer require --dev friendsofphp/php-cs-fixer phpstan/phpstan

# PHP CS Fixer — style de code (PSR-12 / règles Symfony)
vendor/bin/php-cs-fixer fix --dry-run --diff     # vérifier sans modifier
vendor/bin/php-cs-fixer fix                       # corriger automatiquement

# PHPStan — analyse statique
vendor/bin/phpstan analyse src --level=8
```

---

## Intégration continue (GitHub Actions)

Le pipeline CI s'exécute à chaque `push` et `pull request`. Il enchaîne :

1. **Checkout** du code.
2. **Setup PHP 8.4** avec les extensions requises (`intl`, `pdo_mysql`, `zip`…).
3. **Service MySQL** éphémère pour les tests.
4. **`composer install`** (avec cache des dépendances).
5. **Génération de la paire de clés JWT** pour l'environnement de test.
6. **Migrations** sur la base de test.
7. **PHP CS Fixer** en mode `--dry-run` (échoue si le style n'est pas conforme).
8. **PHPStan** niveau 8.
9. **PHPUnit** (`php bin/phpunit`).

Exemple de workflow à placer dans `.github/workflows/ci.yml` :

```yaml
name: CI

on:
  push:
  pull_request:

jobs:
  tests:
    runs-on: ubuntu-latest
    services:
      mysql:
        image: mysql:8.0
        env:
          MYSQL_ROOT_PASSWORD: "!ChangeMe!"
          MYSQL_DATABASE: minigolf_test
        ports: ["3306:3306"]
        options: >-
          --health-cmd="mysqladmin ping" --health-interval=10s
          --health-timeout=5s --health-retries=5
    env:
      DATABASE_URL: "mysql://root:!ChangeMe!@127.0.0.1:3306/minigolf_test?serverVersion=8.0.32&charset=utf8mb4"
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: "8.4"
          extensions: intl, pdo_mysql, ctype, iconv, zip
          coverage: none
      - run: composer install --no-interaction --prefer-dist
      - run: php bin/console lexik:jwt:generate-keypair --no-interaction
      - run: php bin/console doctrine:migrations:migrate --no-interaction --env=test
      - run: vendor/bin/php-cs-fixer fix --dry-run --diff
      - run: vendor/bin/phpstan analyse src --level=8
      - run: php bin/phpunit
```

---

## Structure du projet

```
.
├── bin/                       # Exécutables (console, phpunit)
├── config/                    # Configuration Symfony
│   ├── jwt/                   # Clés JWT (générées, non versionnées)
│   ├── packages/              # Config des bundles (security, doctrine, api_platform…)
│   └── routes/                # Routes (api_platform, framework…)
├── docker/                    # Configs de l'image Docker de prod
│   ├── entrypoint.sh          # Migrations + warmup au démarrage du conteneur
│   ├── nginx.conf             # Vhost Nginx
│   └── supervisord.conf       # Supervision php-fpm + nginx
├── migrations/                # Migrations Doctrine
├── public/                    # Racine web (index.php)
├── src/
│   ├── Controller/
│   │   ├── DashboardController.php   # Endpoints back-office (ROLE_ADMIN)
│   │   ├── ScoreController.php       # Partage d'un score (POST /scores/{id}/share)
│   │   └── SecurityController.php    # register, login, /api/me
│   ├── Entity/
│   │   ├── User.php                  # Joueur (email, username, roles)
│   │   ├── Score.php                 # Score (strokes, holeNumber) — ApiResource
│   │   └── ShareToken.php            # Lien de partage d'un score — ApiResource
│   ├── EventListener/
│   │   └── ScoreListener.php         # Hooks sur le cycle de vie d'un Score
│   ├── Repository/                   # Accès base (User, Score, ShareToken)
│   ├── Service/
│   │   ├── Mailer/                   # Client HTTP vers le micro-service mailer
│   │   │   ├── MailerClientInterface.php
│   │   │   └── MailerApiHttpClient.php   # POST {MAILER_SERVICE_URL}/send
│   │   └── Score/
│   │       ├── ScoreNotifier.php     # E-mail "score enregistré"
│   │       └── ScoreSharer.php       # Crée un ShareToken + e-mail "score partagé"
│   ├── State/                        # Processors API Platform (Score, ShareToken)
│   ├── Validator/                    # Contrainte custom ValidHoleNumber (trou 1–18)
│   └── Kernel.php
├── templates/                 # Templates Twig
├── tests/                     # Tests PHPUnit
├── compose.yaml               # MySQL + Mailpit (dev)
├── compose.override.yaml      # Ports exposés en local
├── Dockerfile                 # Image de prod (php-fpm + nginx + supervisor)
└── .env / .env.local          # Variables d'environnement
```

### À propos du micro-service mailer

L'API ne contient **pas** la logique d'envoi d'e-mails. La classe
`MailerApiHttpClient` ([src/Service/Mailer/MailerApiHttpClient.php](src/Service/Mailer/MailerApiHttpClient.php))
envoie une requête `POST {MAILER_SERVICE_URL}/send` avec ce corps JSON :

```json
{
  "to": "joueur@example.com",
  "subject": "Votre score a bien été enregistré",
  "template": "score_created",
  "context": { "username": "joueur", "holeNumber": 5, "strokes": 3 }
}
```

Le micro-service mailer doit donc :

- écouter sur **`http://localhost:8001`** (valeur de `MAILER_SERVICE_URL`) ;
- exposer une route `POST /send` acceptant ce format.

Si le service est injoignable, l'erreur est journalisée et l'API continue de
répondre normalement — les e-mails sont simplement perdus.
