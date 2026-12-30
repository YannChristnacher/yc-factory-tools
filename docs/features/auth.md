# Authentification

Statut : livré

## Contexte et objectif

Les utilisateurs et leurs rôles existent (voir `user-roles.md`), mais personne ne peut se connecter et toutes les pages sont publiques.

L'objectif est de permettre la connexion par email et mot de passe, avec « Rester connecté » et mot de passe perdu, puis de réserver l'application aux utilisateurs connectés. Tout ce qui concerne l'utilisateur est regroupé dans un module `Auth`.

## Périmètre

### Inclus

- La connexion par email et mot de passe, avec limitation des tentatives.
- « Rester connecté » pendant 30 jours.
- Le mot de passe perdu : demande d'un lien par email, puis choix d'un nouveau mot de passe.
- La protection de toutes les pages, sauf celles sous `/auth/`.
- Les vues correspondantes, dans le layout d'authentification.
- Un module `Auth`, back et front, qui reçoit aussi l'existant : modèle `User`, rôles, `UserService`, commande `user:create-admin` et leurs tests.
- Dix utilisateurs de test créés par un seeder et la factory, en plus des comptes `user@example.com` et `admin@example.com`.
- La traduction française des messages de connexion, de réinitialisation et de l'email.
- La suppression de la page de démonstration `/auth/example`.
- L'adaptation du module d'exemple, désormais réservé aux utilisateurs connectés.
- Les règles correspondantes dans `docs/archi.md`.

### Exclu

- La déconnexion : le bouton du menu utilisateur reste désactivé.
- L'inscription, la vérification de l'email, la double authentification et la connexion par un service tiers.
- Le profil et le changement de mot de passe par un utilisateur connecté.
- La restriction de pages selon le rôle.

## Critères d'acceptation

### Connexion

- **CA1** : étant donné un visiteur, quand il ouvre `/auth/login`, alors un formulaire demande l'email et le mot de passe, avec une case « Rester connecté » décochée et un lien « Mot de passe oublié ».
- **CA2** : étant donné des identifiants valides, quelle que soit la casse de l'email, quand le visiteur se connecte, alors il arrive sur l'accueil et l'identifiant de session est renouvelé.
- **CA3** : étant donné un email inconnu ou un mot de passe faux, quand le visiteur se connecte, alors il reste visiteur et voit la même erreur dans les deux cas.
- **CA4** : étant donné un champ vide ou un email mal formé, quand le visiteur envoie le formulaire, alors l'erreur s'affiche en français sous le champ concerné.
- **CA5** : étant donné cinq échecs en une minute pour un même email et une même adresse IP, quand le visiteur réessaie, même avec le bon mot de passe, alors la connexion est refusée et le message indique le temps d'attente. Une connexion réussie remet le compteur à zéro.

### Rester connecté

- **CA6** : étant donné une connexion avec la case cochée, quand la session a expiré, alors l'utilisateur est toujours connecté, pendant 30 jours.
- **CA7** : étant donné une connexion sans la case, quand la session a expiré, alors l'utilisateur doit se reconnecter.

### Mot de passe perdu

- **CA8** : étant donné l'email d'un compte, quand le visiteur demande un lien, alors il reçoit un email en français avec un lien valable 60 minutes.
- **CA9** : étant donné un email inconnu, ou une demande déjà faite dans la minute, quand le visiteur demande un lien, alors aucun email ne part et le message affiché est le même qu'en cas de succès, pour ne pas révéler les comptes existants.
- **CA10** : étant donné un lien valide, quand le visiteur choisit un nouveau mot de passe et le confirme, alors le mot de passe est changé et il est renvoyé à la connexion avec un message de succès.
- **CA11** : étant donné un lien expiré, déjà utilisé ou falsifié, quand le visiteur envoie le formulaire, alors le mot de passe ne change pas et une erreur en français s'affiche.
- **CA12** : étant donné un mot de passe trop faible ou une confirmation différente, quand le visiteur envoie le formulaire, alors une erreur s'affiche et le lien reste utilisable.
- **CA13** : étant donné un utilisateur connecté sur un autre appareil, y compris avec « Rester connecté », quand son mot de passe est réinitialisé, alors cet appareil est déconnecté à sa prochaine requête.

### Accès

- **CA14** : étant donné un visiteur, quand il ouvre une page hors de `/auth/`, alors il est renvoyé vers la connexion, puis vers la page demandée une fois connecté.
- **CA15** : étant donné une nouvelle route ajoutée hors de `/auth/`, quand rien n'est déclaré, alors elle est protégée. Restent publiques les seules routes techniques de Laravel : `/up` et les fichiers à URL signée.
- **CA16** : étant donné un utilisateur connecté, quand il ouvre une page sous `/auth/`, alors il est renvoyé vers l'accueil.
- **CA17** : étant donné une session expirée, quand l'utilisateur fait une action dans l'application, alors il est renvoyé vers la connexion, sans page d'erreur.

### Données de test et existant

- **CA18** : étant donné un environnement hors production, quand le seeder est lancé, même deux fois, alors il existe dix utilisateurs de test en plus des deux comptes par rôle, tous avec le mot de passe `password` ; aucun n'est créé en production.
- **CA19** : étant donné le déplacement dans `Auth`, quand l'application est utilisée, alors les rôles, `user:create-admin` et le nom affiché dans le menu fonctionnent comme avant.
- **CA20** : étant donné `/auth/example`, quand un visiteur l'ouvre, alors la page n'existe plus.

## Plan

| #   | Tâche                                    | Critères              | Fait |
| --- | ---------------------------------------- | --------------------- | ---- |
| 1   | Module Auth et déplacement de l'existant | CA19                  | [x]  |
| 2   | Connexion                                | CA1 à CA7, CA16, CA20 | [x]  |
| 3   | Protection de l'application              | CA14 à CA17           | [x]  |
| 4   | Demande de lien                          | CA8, CA9, CA16        | [x]  |
| 5   | Nouveau mot de passe                     | CA10 à CA13, CA16     | [x]  |
| 6   | Utilisateurs de test                     | CA18                  | [x]  |
| 7   | Documentation                            | aucun (périmètre)     | [x]  |

### Tâche 1 : module Auth et déplacement de l'existant

- `app/Modules/Auth/` : reçoit de `Core`, sans changement de comportement, `Models/User`, `Enums/UserRole`, `Dtos/CreateUserDto`, `Services/UserService`, `Http/Resources/UserResource` et `Console/Commands/CreateAdminCommand`. Leurs tests vont dans `tests/*/Modules/Auth`.
- `app/Modules/Auth/Http/Middlewares/ShareUser.php` : partage `auth.user` avec les pages. `HandleInertiaRequests` (`Core`) ne le fait plus.
- `config/auth.php`, `bootstrap/app.php`, factory, seeder, module d'exemple : nouveaux espaces de noms, middleware déclaré.
- Tests : ceux de l'existant, déplacés sans changer leurs assertions, et `tests/Unit/ArchitectureTest.php` (`Core` n'utilise aucun autre module).
- Après la tâche : `migrate:fresh --seed` sur la base locale.

### Tâche 2 : connexion

- Routes `auth.login` (GET et POST `/auth/login`) dans `routes/web/auth.php`, fermées aux utilisateurs connectés ; fil d'Ariane dans `routes/breadcrumbs/auth.php`.
- `LoginController`, `LoginRequest` (validation), `AuthService::login()` : limitation à 5 échecs par minute pour un email et une adresse IP, erreur commune, session renouvelée.
- `config/auth.php` : « Rester connecté » dure 30 jours. `lang/fr/auth.php` : messages.
- Front, `resources/js/modules/auth/` : page `Login`, composant `LoginForm`, `auth.service.ts` et `auth.type.ts`.
- Suppression de `/auth/example` : controller, page, route, fil d'Ariane et test.
- Tests : `tests/Feature/Modules/Auth/LoginTest.php` (page, succès, casse de l'email, erreurs, blocage puis reprise, remise à zéro du compteur, cookie de 30 jours, reconnexion avec ce seul cookie, absence de cookie sans la case, utilisateur déjà connecté) et `auth.service.test.ts`.

### Tâche 3 : protection de l'application

- `app/Modules/Auth/Http/Middlewares/RequireLogin.php` : ajouté au groupe `web`, donc à toutes les routes de l'application ; laisse passer `/auth/*`.
- `bootstrap/app.php` : renvoi des visiteurs vers `auth.login` et des connectés vers `home` ; une page restée ouverte trop longtemps (erreur 419) est renvoyée vers la page précédente avec un message, au lieu d'une page d'erreur.
- Module d'exemple : la policy et le service n'acceptent plus de visiteur.
- Tests, `tests/Feature/Modules/Auth/AccessTest.php` : visiteur renvoyé puis ramené à la page demandée, toutes les routes enregistrées protégées sauf liste publique explicite, URL ressemblante (`/authors`) protégée, action avec une session expirée, erreur 419.
- Les tests existants qui ouvraient une page en visiteur se connectent désormais : c'est l'effet voulu de CA14.

### Tâche 4 : demande de lien

- Route `auth.password.request` (`/auth/forgot-password`, GET et POST), `ForgotPasswordController`, `ForgotPasswordRequest`, `PasswordResetService::sendLink()` : même réponse quel que soit le résultat.
- `Notifications/ResetPasswordNotification.php` : email en français, avec un lien vers `auth.password.reset`. `lang/fr.json` : textes communs des emails de Laravel.
- Front : page `ForgotPassword`, composant `ForgotPasswordForm`, message affiché après l'envoi. Lien ajouté sur la page de connexion.
- Tests : `ForgotPasswordTest.php` (email envoyé et son contenu, email inconnu et demande répétée sans envoi avec la même réponse, validation) et service front.

### Tâche 5 : nouveau mot de passe

- Route `auth.password.reset` (`/auth/reset-password/{token}` en GET, `/auth/reset-password` en POST), `ResetPasswordController`, `ResetPasswordRequest`, `PasswordResetService::reset()`. `lang/fr/passwords.php` : messages.
- `bootstrap/app.php` : `authenticateSessions()`, qui déconnecte les autres appareils quand le mot de passe change.
- Front : page `ResetPassword`, composant `ResetPasswordForm`.
- Tests : `ResetPasswordTest.php` (succès, lien expiré, réutilisé, falsifié, mot de passe faible, confirmation différente avec lien encore valable, session et cookie « Rester connecté » d'un autre appareil refusés) et service front.

### Tâche 6 : utilisateurs de test

- `database/seeders/UserSeeder.php`, appelé par `DatabaseSeeder` : dix utilisateurs créés avec `UserFactory`, de `user1@example.com` à `user10@example.com`. Rien en production.
- Tests, `DatabaseSeederTest.php` : douze comptes, second lancement sans doublon, aucun en production.

### Tâche 7 : documentation

- `docs/archi.md` : module `Auth` et sens des dépendances, protection par défaut, routes publiques, tests avec `actingAs()`, comptes de test, nouvel exemple du layout d'authentification. Pas de test.
- Parcours complet vérifié dans Chromium et Mailpit.

## Décisions et écarts

- `Core` ne doit pas dépendre d'un module : `Auth` partage lui-même l'utilisateur connecté avec les pages, à la place du middleware Inertia de `Core`.
- Les emails partent directement, sans file : aucun worker ne tourne dans Docker.
- Spatie enregistre le nom de la classe `User` avec chaque rôle attribué. Après son déplacement, les rôles déjà en base ne sont plus reconnus : un `migrate:fresh --seed` est nécessaire.
- La durée de 30 jours est portée par l'expiration du cookie, comme le prévoit Laravel : elle court depuis la connexion et n'est pas prolongée à chaque visite.
- Tâches 4 et 5 réalisées dans l'ordre inverse : l'email de la première contient un lien vers la page de la seconde.
- L'email part juste après la réponse (`defer()`), et non pendant la requête : attendre le serveur d'envoi aurait révélé, par la durée, que le compte existe (CA9). En contrepartie, un échec d'envoi n'est visible que dans les journaux.
- Les messages de succès et d'erreur passent par un nouveau service de `Core`, `AlertService`, affiché par les deux layouts. Il n'était pas détaillé dans le plan.
- Tests existants modifiés : ceux qui ouvraient l'accueil ou les tâches en visiteur se connectent (CA14). La partie « visiteur » du test sur la liste des tâches est supprimée, car ce cas n'existe plus.
- `UserSeeder` vérifie aussi lui-même l'environnement, car il peut être lancé seul.

## Livraison

Vérifications passées : Pint, PHPStan, Pest (149 tests), `vp check`, `vue-tsc`, Vitest (29 tests) et build. Parcours complet vérifié dans Chromium, sur ordinateur et mobile, avec un email reçu dans Mailpit.

| Critère     | Preuve                                                                                                      |
| ----------- | ----------------------------------------------------------------------------------------------------------- |
| CA1         | `LoginTest` ; case décochée et lien vérifiés dans Chromium                                                  |
| CA2 à CA5   | `LoginTest`                                                                                                 |
| CA6, CA7    | `LoginTest` ; reconnexion avec le seul cookie de 30 jours vérifiée dans Chromium                            |
| CA8, CA9    | `ForgotPasswordTest`, `ResetPasswordTest` (60 minutes) ; email reçu dans Mailpit                            |
| CA10 à CA12 | `ResetPasswordTest`, Chromium                                                                               |
| CA13        | `ResetPasswordTest`, Chromium avec deux navigateurs ; le test échoue si `authenticateSessions()` est retiré |
| CA14 à CA17 | `AccessTest` ; CA16 aussi dans `LoginTest` et `ForgotPasswordTest`                                          |
| CA18        | `DatabaseSeederTest`                                                                                        |
| CA19        | `RoleTest`, `UserServiceTest`, `CreateAdminCommandTest`, `SharedUserTest`, `ArchitectureTest`               |
| CA20        | `LoginTest`                                                                                                 |

À prévoir :

- La déconnexion, sans laquelle il faut effacer les cookies pour changer de compte.
- En production : un service d'envoi d'emails, et `APP_NAME`, repris dans l'email. Derrière un proxy, configurer les proxys de confiance, sinon tous les visiteurs partagent la même adresse IP pour la limitation des tentatives.
