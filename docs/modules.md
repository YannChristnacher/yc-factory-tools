# Modules

Le code est rangé par domaine métier. Un module existe des deux côtés, avec le même rôle : `app/Modules/Auth` et `resources/js/modules/auth`. Les règles d'écriture et le découpage en dossiers sont dans [archi.md](archi.md).

## Vue d'ensemble

```mermaid
flowchart TD
    Menu["app/Menu/AppMenu"]
    Admin["Administration"]
    Example["_Example"]
    Auth["Auth"]
    Core["Core"]

    Admin --> Auth
    Admin --> Core
    Example --> Auth
    Example --> Core
    Auth --> Core
    Menu --> Auth
    Menu --> Core
```

Une flèche signifie « dépend de », côté back. `Core` ne dépend d'aucun module : `tests/Unit/ArchitectureTest.php` le vérifie. Les autres sens sont une convention, sans test.

## Les modules

### Core

Ce qui sert à toute l'application, sans connaître le métier.

| Élément                                         | Rôle                                                          |
| ----------------------------------------------- | ------------------------------------------------------------- |
| `PageController`, `PageDto`                     | Afficher une page avec son titre et son fil d'Ariane          |
| `BreadcrumbService`                             | Calculer le fil d'Ariane de la route courante                 |
| `MenuService`, `MenuItem`, `MenuDefinition`     | Calculer le menu visible et l'item actif                      |
| `DataTableService`, `DataTableDto`              | Rechercher, filtrer, trier, paginer ([détail](datatables.md)) |
| `AlertService`                                  | Afficher un message après une action                          |
| `HandleInertiaRequests`                         | Envoyer le nom de l'application et le menu à toutes les pages |
| Front : `Layouts`, `DataTable`, `date.service`… | Afficher tout cela                                            |

### Auth

L'utilisateur et son accès : connexion, déconnexion, mot de passe perdu, profil, rôles.

| Élément                | Rôle                                                                       |
| ---------------------- | -------------------------------------------------------------------------- |
| `UserService`          | Seul point d'écriture sur les utilisateurs, leur rôle et leur mot de passe |
| `AuthService`          | Connexion (bloquée 60 secondes après 5 échecs) et déconnexion              |
| `PasswordResetService` | Lien de mot de passe perdu                                                 |
| `UserRole`             | Rôles existants, avec libellé et couleur                                   |
| `UserPolicy`           | Qui peut gérer quel utilisateur                                            |
| `RequireLogin`         | Protéger toutes les routes, sauf `/auth/*`                                 |
| `ShareUser`            | Envoyer l'utilisateur connecté à toutes les pages                          |
| `RecordLastLogin`      | Enregistrer la date de connexion                                           |
| `CreateAdminCommand`   | Créer un admin en ligne de commande                                        |

### Administration

Les pages réservées aux admins : aujourd'hui, la gestion des utilisateurs. Le module n'a pas de modèle : il lit les utilisateurs avec `UserListService` et les modifie avec `UserService` (`Auth`). `RequireAdmin` protège toutes ses routes.

### _Example

Une gestion de tâches qui montre la structure attendue. À copier, pas à étendre : ses pages répondent 404 en production.

## Comment les modules communiquent

**Par les services.** `Administration` appelle `UserService::create()` : les règles (rôle unique, email libre) restent dans `Auth`, quel que soit l'appelant.

**Par un contrat, quand la dépendance irait dans le mauvais sens.** `Core` affiche le menu, mais celui-ci cite tous les modules. `Core` ne connaît donc que l'interface `MenuDefinition` ; `AppServiceProvider` la relie à `AppMenu`.

**Par un événement.** À la connexion, Laravel émet `Login` et `RecordLastLogin` y réagit. Un listener se déclare dans `AppServiceProvider`.

**Par un middleware.** `HandleInertiaRequests` (`Core`) ne peut pas envoyer l'utilisateur, qui appartient à `Auth`. `ShareUser` (`Auth`) s'en charge.

## Ce qui est chargé automatiquement

| Élément       | Emplacement                             | Chargé par               |
| ------------- | --------------------------------------- | ------------------------ |
| Routes        | `routes/web/*.php`                      | `routes/web.php`         |
| Fils d'Ariane | `routes/breadcrumbs/*.php`              | `config/breadcrumbs.php` |
| Commandes     | `app/Modules/*/Console/Commands`        | `bootstrap/app.php`      |
| Pages Vue     | `resources/js/modules/*/Pages/**/*.vue` | `resources/js/app.ts`    |
| Policies      | `Policies/<Modèle>Policy.php`           | Laravel, par leur nom    |

À déclarer soi-même : les listeners (`AppServiceProvider`), les items de menu (`AppMenu`), la factory d'un modèle (`#[UseFactory]`) et les middlewares globaux (`bootstrap/app.php`).

## Ajouter un module

Les étapes sont dans [archi.md](archi.md#créer-un-module). Pour un module `Billing`, les fichiers hors du module sont :

```text
routes/web/billing.php
routes/breadcrumbs/billing.php
app/Menu/AppMenu.php                 un item de plus
lang/fr/validation.php               le nom français des nouveaux champs
database/migrations, database/factories
tests/Feature/Modules/Billing, tests/Unit/Modules/Billing
```

Compléter ensuite ce document et [modele-donnees.md](modele-donnees.md).
