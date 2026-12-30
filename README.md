# YC Factory Starter

Base de départ pour des applications de type tableau de bord, avec Laravel et Inertia, pensée pour être développée avec l'aide d'une IA.

Le starter fournit ce que ces projets ont en commun (connexion, utilisateurs, rôles, menu, tableaux) et un cadre de travail pour l'IA : règles d'architecture, module d'exemple, skills et mémoire partagée dans le dépôt.

**Stack** : PHP 8.5, Laravel 13, Inertia 3, Vue 3, TypeScript, Nuxt UI 4, Tailwind 4, MySQL, Redis, Docker.

## Ce qui est inclus

- **Authentification** : connexion avec « Rester connecté », déconnexion, mot de passe perdu, blocage après plusieurs échecs. Toutes les pages sont protégées par défaut.
- **Profil** : modification de ses informations et de son mot de passe.
- **Rôles** : utilisateur et administrateur.
- **Administration** : liste, création, modification et suppression des utilisateurs.
- **Interface** : layouts, menu selon les droits, fil d'Ariane, messages après action, thème aux couleurs du logo.
- **Tableaux** : recherche, filtres, tri et pagination réutilisables.
- **Qualité** : tests back et front, analyse statique, formatage et CI GitHub Actions.

Il n'y a volontairement ni inscription publique, ni vérification d'email, ni double authentification : les comptes sont créés par un admin.

## Installation

Prérequis : Docker avec Compose, Git et Make.

```bash
make install
```

Sans Make, lancer les étapes une par une :

```bash
cp .env.example .env
docker compose run --rm php composer install
docker compose run --rm php php artisan key:generate
docker compose up -d
docker compose exec php php artisan migrate --seed
```

Au premier démarrage, le conteneur `node` installe ses dépendances : l'affichage peut demander une minute de plus (`make logs s=node`).

Sous Linux, si l'identifiant de l'utilisateur n'est pas 1000 (`id -u`), copier `.env.example` vers `.env` et y ajouter `APP_UID` et `APP_GID` avant de commencer.

| Adresse                 | Contenu                          |
| ----------------------- | -------------------------------- |
| <http://localhost:8000> | L'application                    |
| <http://localhost:8025> | Les emails envoyés, dans Mailpit |

Comptes de développement, mot de passe `password` : `admin@example.com` et `user@example.com`.

### Commandes courantes

`make` seul affiche la liste complète.

| Commande                        | Action                                            |
| ------------------------------- | ------------------------------------------------- |
| `make up`, `make down`          | Démarrer, arrêter                                 |
| `make logs`                     | Suivre les logs                                   |
| `make check`                    | Tout vérifier avant de livrer                     |
| `make test-back f=UserListTest` | Lancer une partie des tests                       |
| `make fix`                      | Corriger le format                                |
| `make migrate`                  | Lancer les migrations                             |
| `make fresh`                    | Effacer la base et la recréer, après confirmation |
| `make artisan c="route:list"`   | Lancer une commande artisan                       |

## Développer avec l'IA

Le projet est configuré pour Claude Code. Tout est versionné : chaque développeur, et chaque nouvelle session, part du même contexte.

| Élément                                 | Rôle                                                                             |
| --------------------------------------- | -------------------------------------------------------------------------------- |
| `CLAUDE.md`                             | Consignes lues à chaque session. Il inclut `docs/archi.md`                       |
| `docs/archi.md`                         | Règles d'architecture, communes aux humains et à l'IA                            |
| `_Example` (back) et `_example` (front) | Module modèle, à lire avant d'en écrire un nouveau                               |
| `.claude/skills/`                       | Skills du projet                                                                 |
| `docs/features/`                        | Mémoire partagée : un fichier par feature, avec périmètre, critères et décisions |

### Skills

À lancer dans Claude Code :

| Skill                                                   | Usage                                                  |
| ------------------------------------------------------- | ------------------------------------------------------ |
| `/feature export-factures Exporter les factures en CSV` | Développer une feature en TDD                          |
| `/fix La recherche ignore les accents`                  | Corriger un bug, en partant d'un test qui le reproduit |
| `/init-project Mon projet`                              | Transformer une copie du starter en nouveau projet     |

`/feature` suit quatre étapes : cadrage, plan, développement, livraison. Il attend un accord après le cadrage et après le plan. Pour reprendre une feature interrompue, le relancer avec son nom.

Chaque skill commite sur sa propre branche et ne pushe jamais.

## Vérifications automatiques

| Quand                                        | Quoi                                                          | Où                                      |
| -------------------------------------------- | ------------------------------------------------------------- | --------------------------------------- |
| Avant un commit                              | Format et lint                                                | Sur sa machine (`.githooks/pre-commit`) |
| Avant un push                                | Tout `make check`                                             | Sur sa machine (`.githooks/pre-push`)   |
| Pull request et `main`                       | Les mêmes vérifications, le build et les migrations sur MySQL | GitHub (`tests.yml`)                    |
| Chaque lundi, et si les dépendances changent | Failles connues                                               | GitHub (`audit.yml`)                    |
| Chaque semaine                               | Mises à jour des dépendances, en pull requests                | GitHub (`dependabot.yml`)               |

- `make install` active les hooks. Sur une copie déjà installée : `make hooks`.
- Les conteneurs doivent tourner. En cas d'urgence, `--no-verify` passe outre.
- Les hooks vérifient les fichiers présents sur le disque, même ceux qui ne sont pas commités.
- Sur GitHub, protéger `main` (Settings > Rules) et rendre obligatoires les jobs `ci` et `migrations` de `tests.yml`. Ne pas rendre `audit` obligatoire : il ne tourne pas sur toutes les pull requests.

## Démarrer un nouveau projet

1. Copier le dépôt et suivre l'installation.
2. Lancer `/init-project` : il change le nom, le logo, les couleurs et la documentation. Le détail des fichiers est dans `.claude/skills/init-project/SKILL.md`, pour le faire à la main.
3. Avec `/feature`, remplacer la page d'accueil et adapter les rôles.
4. En production, créer le premier admin avec `php artisan user:create-admin` : les comptes de développement n'y sont pas créés.

Pour faire tourner deux projets en même temps, changer dans `.env` les ports `APP_PORT` (et `APP_URL`, qui le contient), `FORWARD_VITE_PORT`, `FORWARD_DB_PORT`, `FORWARD_REDIS_PORT` et `FORWARD_MAILPIT_PORT`.

## Documentation

| Document                                    | Répond à la question                                          |
| ------------------------------------------- | ------------------------------------------------------------- |
| [archi.md](docs/archi.md)                   | Quelles règles suivre pour écrire du code ?                   |
| [modules.md](docs/modules.md)               | Quels modules existent et comment communiquent-ils ?          |
| [requete.md](docs/requete.md)               | Que se passe-t-il entre un clic et l'affichage d'une page ?   |
| [modele-donnees.md](docs/modele-donnees.md) | Quelles données sont stockées et comment sont-elles reliées ? |
| [datatables.md](docs/datatables.md)         | Comment marche un tableau et comment en ajouter un ?          |
| [features/](docs/features)                  | Pourquoi une feature a-t-elle été faite ainsi ?               |

`archi.md` fait référence en cas de contradiction. Pour découvrir le projet : `modules.md`, puis `requete.md`, puis le code du module `_Example`.
