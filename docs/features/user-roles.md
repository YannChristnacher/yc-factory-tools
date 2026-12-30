# Utilisateurs et rôles

Statut : livré

## Contexte et objectif

Première étape de l'authentification. Le modèle `User` est celui de Laravel, avec un seul champ `name`, et aucun rôle n'existe.

L'objectif est de disposer d'un utilisateur complet (prénom, nom, email, mot de passe haché) et de deux rôles, `user` et `admin`, gérés par `spatie/laravel-permission` v8. La connexion fera l'objet d'une autre feature.

## Périmètre

### Inclus

- Le remplacement de `name` par un prénom et un nom, dans la migration `users` existante.
- L'installation de `spatie/laravel-permission` et de ses tables.
- Les rôles `user` (« Utilisateur ») et `admin` (« Administrateur »), créés par migration.
- Un service pour créer un utilisateur et changer son rôle, avec un seul rôle par utilisateur.
- Une commande artisan interactive pour créer un admin, utilisable en production.
- Deux comptes de développement, un par rôle, créés par le seeder.
- L'envoi au front des seules données utiles de l'utilisateur : aujourd'hui, le modèle brut est transmis.
- Les règles correspondantes dans `docs/archi.md`.

### Exclu

- Connexion, déconnexion, inscription, mot de passe oublié, vérification de l'email.
- Gestion des permissions : les tables du package existent, mais restent inutilisées.
- Pages de profil et d'administration des utilisateurs.
- Restriction de pages ou d'items du menu selon le rôle : aucune page n'en a besoin pour l'instant.
- Promotion d'un compte existant par la commande, et protection du dernier admin.

## Critères d'acceptation

### Utilisateur

- **CA1** : étant donné un prénom, un nom, un email et un mot de passe, quand l'utilisateur est créé, alors ces données sont enregistrées et le mot de passe est haché, jamais stocké en clair.
- **CA2** : étant donné un utilisateur « Marie » « Curie », quand son nom complet est demandé, alors il vaut « Marie Curie ».
- **CA3** : étant donné un email contenant des majuscules, quand l'utilisateur est créé, alors l'email est enregistré en minuscules.
- **CA4** : étant donné un email déjà utilisé, quelle que soit sa casse, quand un second utilisateur est créé avec cet email, alors la création est refusée.

### Rôles

- **CA5** : étant donné une base neuve, quand les migrations sont exécutées, alors les rôles `user` et `admin` existent, et eux seuls, sans lancer de seeder.
- **CA6** : étant donné une création sans rôle précisé, quand l'utilisateur est créé par le service, alors il a le rôle `user`.
- **CA7** : étant donné une création avec le rôle `admin`, quand l'utilisateur est créé par le service, alors il a uniquement le rôle `admin`.
- **CA8** : étant donné un utilisateur ayant un rôle, quand le service lui en attribue un autre, alors le nouveau remplace l'ancien.
- **CA9** : étant donné un échec d'attribution du rôle, quand l'utilisateur est créé par le service, alors aucun utilisateur sans rôle ne reste en base.

### Commande de création d'un admin

- **CA10** : étant donné des réponses valides, quand la commande est exécutée, alors un utilisateur `admin` est créé et un message de succès en français s'affiche.
- **CA11** : étant donné un champ vide, un email invalide ou déjà utilisé, un mot de passe trop faible ou une confirmation différente, quand la commande est exécutée, alors une erreur en français s'affiche et rien n'est créé.
- **CA12** : étant donné la saisie du mot de passe, quand la commande est exécutée, alors il est masqué et ne peut pas être passé en argument, pour ne pas rester dans l'historique du terminal.

### Données de développement et front

- **CA13** : étant donné un environnement hors production, quand le seeder est lancé, même deux fois, alors il existe un compte de test `user` et un compte de test `admin`.
- **CA14** : étant donné la production, quand le seeder est lancé, alors aucun compte de test n'est créé.
- **CA15** : étant donné un utilisateur connecté, quand une page est affichée, alors le menu utilisateur montre son nom complet, et le front ne reçoit ni son email, ni son mot de passe, ni ses autres attributs.
- **CA16** : étant donné un visiteur non connecté, quand une page est affichée, alors elle fonctionne et le menu utilisateur affiche « Mon compte ».

## Plan

| #   | Tâche                              | Critères              | Fait |
| --- | ---------------------------------- | --------------------- | ---- |
| 1   | Messages de validation en français | CA11                  | [x]  |
| 2   | Modèle User et données partagées   | CA1 à CA4, CA15, CA16 | [x]  |
| 3   | Spatie et rôles                    | CA5                   | [x]  |
| 4   | Service utilisateur                | CA1, CA4, CA6 à CA9   | [x]  |
| 5   | Commande de création d'un admin    | CA10 à CA12           | [x]  |
| 6   | Comptes de développement           | CA13, CA14            | [x]  |
| 7   | Documentation                      | aucun (périmètre)     | [x]  |

### Tâche 1 : messages de validation en français

- `lang/fr/validation.php` : traduction des messages de Laravel et noms des champs (`first_name` : « prénom »…).
- `config/app.php`, `.env.example`, `phpunit.xml` : locale `fr` par défaut. Le `.env` local, non versionné, est aligné.
- Tests, `tests/Feature/LocaleTest.php` : un champ requis, un email invalide et un mot de passe trop court donnent un message français avec le nom du champ traduit.

### Tâche 2 : modèle User et données partagées

- `database/migrations/0001_01_01_000000_create_users_table.php` : `first_name` et `last_name` à la place de `name`.
- `app/Modules/Core/Models/User.php` : nouveaux champs, attribut `full_name`, email mis en minuscules à l'écriture.
- `database/factories/UserFactory.php`, `database/seeders/DatabaseSeeder.php` : nouveaux champs.
- `app/Modules/Core/Http/Resources/UserResource.php` : ne contient que `name`, le nom complet. Le front lit déjà cette clé : son code ne change pas.
- `HandleInertiaRequests.php` : partager la resource, ou `null` pour un visiteur.
- Tests, `tests/Feature/Modules/Core/UserTest.php` : mot de passe haché, nom complet, email en minuscules, doublon refusé par la base. `SharedUserTest.php` : `auth.user` vaut exactement `{ name }`, ou `null` pour un visiteur.
- Après la tâche : `migrate:fresh` sur la base locale.

### Tâche 3 : Spatie et rôles

- `composer.json`, `composer.lock` : ajouter `spatie/laravel-permission` ^8.6.
- `config/permission.php` et migration des tables : publiés par le package, sans modification.
- `app/Modules/Core/Enums/UserRole.php` : `User` (`user`) et `Admin` (`admin`), avec leur libellé.
- Migration `create_default_roles` : crée les deux rôles. Valeurs écrites en dur, car une migration ne doit pas changer si l'enum évolue.
- `User.php` : trait `HasRoles`.
- `UserFactory.php` : rôle `user` par défaut, état `admin()`.
- Tests : `tests/Feature/Modules/Core/RoleTest.php` (les rôles en base sont exactement ceux de l'enum, rôles donnés par la factory) et `tests/Unit/Modules/Core/UserRoleTest.php` (libellés).

### Tâche 4 : service utilisateur

- `app/Modules/Core/Dtos/CreateUserDto.php` : prénom, nom, email, mot de passe, rôle (`user` par défaut).
- `app/Modules/Core/Services/UserService.php` : `create()` refuse un email déjà pris par une `ValidationException`, puis crée l'utilisateur et son rôle dans une transaction ; `changeRole()` remplace le rôle.
- Tests, `tests/Feature/Modules/Core/UserServiceTest.php` : rôle par défaut, rôle admin seul, remplacement, email en double avec une autre casse, aucun utilisateur restant si le rôle est introuvable.

### Tâche 5 : commande de création d'un admin

- `app/Modules/Core/Console/Commands/CreateAdminCommand.php` : `php artisan user:create-admin`. Demande prénom, nom, email, mot de passe masqué et confirmation avec Laravel Prompts, en appliquant `Password::defaults()` ; une saisie invalide est redemandée. Appelle `UserService`.
- `bootstrap/app.php` : charger les commandes de `app/Modules/*/Console/Commands`, que Laravel ne trouve pas seul.
- Tests, `tests/Feature/Modules/Core/CreateAdminCommandTest.php` : succès, chaque saisie invalide sans création, aucun argument ni option pour le mot de passe.
- Le masquage à l'écran est vérifié à la main.

### Tâche 6 : comptes de développement

- `database/seeders/DatabaseSeeder.php` : `user@example.com` et `admin@example.com`, mot de passe `password`, créés par `UserService` s'ils n'existent pas. Rien en production.
- Tests, `tests/Feature/DatabaseSeederTest.php` : deux comptes et leurs rôles, second lancement sans doublon, aucun compte en production.

### Tâche 7 : documentation

- `docs/archi.md` : rôles et `UserRole`, création et changement de rôle par `UserService` uniquement, emplacement des commandes d'un module, locale, comptes de test et `user:create-admin`. Pas de test.

## Décisions et écarts

- `User` reste dans le module `Core`, conformément à `docs/archi.md`.
- La migration `users` est modifiée plutôt que complétée : un `migrate:fresh` est nécessaire et efface la base locale.
- Les identifiants sont en anglais (`user`, `admin`), les libellés en français.
- Un seul rôle par utilisateur : Spatie autorise le cumul, la règle est donc portée par le service. Un appel direct à `assignRole()` la contournerait.
- Les rôles sont créés par migration, et non par seeder comme dans la documentation de Spatie, pour être toujours présents en production et dans les tests.
- La locale de l'application passe de `en` à `fr` : sans elle, les erreurs de la commande (CA11) seraient en anglais. La traduction servira aussi aux formulaires de connexion.
- Le doublon d'email est détecté par la contrainte d'unicité de la base, traduite en `ValidationException`, plutôt que par une recherche préalable : deux créations simultanées sont aussi couvertes.
- Tâche 6 : le test en production lance la vraie commande `db:seed --force` au lieu d'appeler `run()` directement, car le seeder reçoit `UserService` par injection. Le critère vérifié ne change pas.
- La factory utilise `assignRole()` et `syncRoles()` directement : elle prépare des données de test et reste hors de la règle de `docs/archi.md`.

## Livraison

Vérifications passées : Pint, PHPStan, Pest (104 tests), `vp check`, `vue-tsc`, Vitest (24 tests) et build. Migrations exécutées et annulées sur MySQL.

| Critère    | Preuve                                                                                         |
| ---------- | ---------------------------------------------------------------------------------------------- |
| CA1        | `UserTest`, `UserServiceTest`                                                                  |
| CA2, CA3   | `UserTest`                                                                                     |
| CA4        | `UserTest` (base), `UserServiceTest` et `CreateAdminCommandTest` (message)                     |
| CA5        | `RoleTest`, et les deux rôles présents dans MySQL après `migrate`                              |
| CA6 à CA9  | `UserServiceTest`                                                                              |
| CA10, CA11 | `CreateAdminCommandTest`, `LocaleTest`                                                         |
| CA12       | `CreateAdminCommandTest` (ni argument ni option) ; masquage vérifié dans un vrai terminal      |
| CA13, CA14 | `DatabaseSeederTest`                                                                           |
| CA15, CA16 | `SharedUserTest` ; affichage vérifié dans Chromium, avec une session créée à la main pour CA15 |

À prévoir avec la connexion :

- Traduire `auth.php`, `passwords.php` et `pagination.php` : seul `validation.php` existe en français.
- `email_verified_at` reste vide pour les comptes créés par `UserService`, y compris les admins.
