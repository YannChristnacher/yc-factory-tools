# Gestion des utilisateurs

Statut : livré

## Contexte et objectif

Les comptes et les deux rôles existent (voir `user-roles.md`), et chacun modifie son propre compte depuis `/profile` (voir `user-profile.md`). En revanche, gérer les comptes des autres demande de passer par la base ou par `user:create-admin`.

L'objectif est d'ouvrir une section « Administration », réservée au rôle `admin`, avec une première page : la liste des utilisateurs, d'où l'admin les crée, les modifie et les supprime. Cette présentation en tableau servira à d'autres pages : sa partie commune, back et front, doit être réutilisable.

## Périmètre

### Inclus

- Une section « Administration » dans le menu, avec « Utilisateurs », visible des seuls admins.
- Un tableau des utilisateurs : nom, email, rôle, dernière connexion, date de création, actions.
- Dans ce tableau : recherche, filtre par rôle, tri et pagination, calculés par le back.
- Une page de création et une page de modification : prénom, nom, email, rôle, mot de passe et sa confirmation.
- La suppression définitive, après confirmation.
- L'enregistrement de la date de dernière connexion.
- Un composant de tableau et une logique back réutilisables, dans `Core`, avec leur mode d'emploi dans `docs/archi.md`.

### Exclu

- L'invitation par email : l'admin transmet lui-même le mot de passe. L'utilisateur n'est pas obligé de le changer.
- La désactivation d'un compte et la restauration d'un compte supprimé.
- Une page de consultation d'un utilisateur : le tableau et le formulaire suffisent.
- Les actions groupées, l'export, l'import et le choix des colonnes affichées.
- L'historique des connexions et des actions des admins : seule la dernière connexion est gardée.
- Le retour au tableau avec sa recherche et sa page après une création ou une modification : il revient à son état initial.

## Critères d'acceptation

### Accès

- **CA1** : étant donné un admin, quand il ouvre une page de l'application, alors le menu contient la section « Administration » avec « Utilisateurs », qui mène au tableau. Un utilisateur sans ce rôle ne voit pas la section.
- **CA2** : étant donné un utilisateur connecté sans le rôle admin, quand il ouvre une page de la section ou envoie une création, une modification ou une suppression, alors il reçoit une erreur 403 et rien ne change.
- **CA3** : étant donné un visiteur, quand il fait de même, alors il est renvoyé vers la connexion et rien ne change.

### Tableau

- **CA4** : étant donné des utilisateurs, quand un admin ouvre le tableau, alors chaque ligne montre le nom complet, l'email, le libellé du rôle, la dernière connexion et la date de création. Le front ne reçoit aucun mot de passe ni jeton.
- **CA5** : étant donné une recherche, quand elle est appliquée, alors seuls restent les utilisateurs dont le prénom, le nom, le nom complet ou l'email la contient, sans tenir compte de la casse. Les caractères `%` et `_` sont cherchés tels quels.
- **CA6** : étant donné un rôle choisi dans le filtre, quand il est appliqué, alors seuls les utilisateurs de ce rôle restent. Le filtre se combine avec la recherche.
- **CA7** : étant donné le tableau, quand l'admin clique sur l'en-tête du nom, de l'email, de la dernière connexion ou de la date de création, alors toute la liste est triée, et un second clic inverse l'ordre. Par défaut, les comptes les plus récents sont en premier.
- **CA8** : étant donné plus d'utilisateurs que la taille de page (10 par défaut, 25 ou 50 au choix), quand l'admin change de page, alors la recherche, le filtre et le tri sont conservés. Changer la recherche, le filtre ou la taille ramène à la première page.
- **CA9** : étant donné un tableau filtré, trié ou paginé, quand la page est rechargée ou son adresse partagée avec un autre admin, alors le même état s'affiche.
- **CA10** : étant donné une adresse avec un tri, un rôle ou une taille inconnus, quand elle est ouverte, alors la valeur par défaut s'applique, sans erreur. Une page au-delà de la dernière affiche la dernière.
- **CA11** : étant donné aucun résultat, quand le tableau s'affiche, alors un message l'indique.

### Dernière connexion

- **CA12** : étant donné un utilisateur, quand il se connecte, par le formulaire ou grâce à « Rester connecté », alors sa dernière connexion prend la date et l'heure courantes. Un échec de connexion ne la change pas.
- **CA13** : étant donné un utilisateur qui ne s'est jamais connecté depuis l'ajout de cette donnée, quand le tableau s'affiche, alors la colonne indique « Jamais ».

### Création

- **CA14** : étant donné des valeurs valides, quand l'admin crée un utilisateur, alors le compte existe avec le rôle choisi, un message de succès s'affiche sur le tableau et l'utilisateur peut se connecter avec ce mot de passe.
- **CA15** : étant donné un champ vide ou trop long, un email mal formé ou déjà utilisé quelle que soit la casse, un rôle inconnu, un mot de passe trop faible ou mal confirmé, quand l'admin enregistre, alors rien n'est créé et l'erreur s'affiche en français sous le champ concerné.

### Modification

- **CA16** : étant donné un autre utilisateur, quand l'admin ouvre sa page de modification, alors le formulaire contient ses valeurs actuelles, sauf le mot de passe, vide.
- **CA17** : étant donné des valeurs valides, quand l'admin enregistre, alors le compte, rôle compris, est modifié et un message de succès s'affiche sur le tableau. Les règles de CA15 s'appliquent ; garder le même email ne provoque pas d'erreur.
- **CA18** : étant donné un mot de passe laissé vide, quand l'admin enregistre, alors le mot de passe ne change pas et l'utilisateur reste connecté.
- **CA19** : étant donné un nouveau mot de passe, quand l'admin enregistre, alors il remplace l'ancien, l'utilisateur est déconnecté de tous ses appareils et un lien de mot de passe perdu en attente ne fonctionne plus.
- **CA20** : étant donné un admin connecté dont le rôle est retiré, quand il fait une nouvelle requête vers la section, alors il reçoit une erreur 403.
- **CA21** : étant donné une erreur sur un champ, quand l'admin enregistre plusieurs changements, alors aucun n'est appliqué.

### Suppression

- **CA22** : étant donné un autre utilisateur, quand l'admin clique sur « Supprimer », alors une confirmation nomme le compte et prévient que l'action est définitive. Annuler ne change rien.
- **CA23** : étant donné la confirmation, quand l'admin l'accepte, alors le compte et ses données liées sont effacés, un message de succès s'affiche, et la recherche, le filtre et le tri sont conservés.
- **CA24** : étant donné un compte supprimé, quand son utilisateur était connecté, alors il est renvoyé vers la connexion à sa prochaine requête. Son email peut servir à un nouveau compte, sur lequel un ancien lien de mot de passe perdu ne fonctionne pas.

### Son propre compte

- **CA25** : étant donné un admin, quand il regarde sa propre ligne, alors elle ne propose ni modification ni suppression ; les demander directement donne une erreur 403. Il modifie son compte depuis `/profile`, et ne peut donc ni se supprimer ni perdre son rôle par erreur.

## Plan

| #   | Tâche                             | Critères                          | Fait |
| --- | --------------------------------- | --------------------------------- | ---- |
| 1   | Dernière connexion                | CA12                              | [x]  |
| 2   | Tableau réutilisable, back        | CA5 à CA10                        | [x]  |
| 3   | Tableau réutilisable, front       | CA7 à CA9, CA11                   | [x]  |
| 4   | Liste des utilisateurs            | CA1 à CA11, CA13, CA20            | [x]  |
| 5   | Création                          | CA2, CA3, CA14, CA15              | [x]  |
| 6   | Modification                      | CA2, CA3, CA16 à CA19, CA21, CA25 | [x]  |
| 7   | Suppression                       | CA2, CA3, CA22 à CA25             | [x]  |
| 8   | Documentation et parcours complet | CA1, CA11, CA13, CA22 (affichage) | [x]  |

### Tâche 1 : dernière connexion

- `Auth` : nouvelle migration `last_login_at`, sans `migrate:fresh` ; `User.php` ; écouteur de l'événement `Login` de Laravel, émis aussi par « Rester connecté ». `updated_at` ne change pas.
- Tests : `LastLoginTest` (formulaire, cookie seul, échec).

### Tâche 2 : tableau réutilisable, back

- `Core` : `Dtos/DataTableDto.php` (colonnes de recherche, tris, filtres et valeurs par défaut autorisés) et `Services/DataTableService.php` (lit l'adresse, applique à la requête Eloquent, renvoie lignes, état et pagination).
- Tri départagé par `id`, pour qu'aucune ligne ne se répète d'une page à l'autre.
- Tests : `DataTableServiceTest` (recherche, `%` et `_`, filtre, tris, valeurs inconnues, page trop grande).

### Tâche 3 : tableau réutilisable, front

- `core` : `Components/DataTable` (sur `UTable` et `UPagination`), `Services/dataTable.service.ts`, `Types/dataTable.type.ts`. Recherche envoyée après une courte pause de frappe ; cellules personnalisables par slots.
- Tests : `dataTable.service.test.ts` (paramètres envoyés, retour à la page 1).

### Tâche 4 : liste des utilisateurs

- Back, `Administration` : `routes/web/administration.php`, fil d'Ariane, `RequireAdmin`, `UserController::index()`, `UserRowResource`, `UserListService` (requête de la liste, lecture seule).
- Back, ailleurs : `UserPolicy` (`Auth`), `MenuItem` (`Core`), `AppMenu`.
- Front, `administration` : `Pages/Users/Index.vue`, `Components/UserTable`, types.
- Tests : `UserListTest`, `AdminAccessTest` (dont : toute route `/administration` porte `RequireAdmin`), `MenuTest`, `MenuItemTest`.

### Tâche 5 : création

- Back, `Administration` : `create()`, `store()`, `StoreUserRequest` ; `role` dans `lang/fr/validation.php` ; `UserService::create()` existe déjà.
- Front, `administration` : `Pages/Users/Create.vue`, `Components/UserForm`, `Services/user.service.ts`. Les rôles viennent du back.
- Tests : `CreateUserTest`, `user.service.test.ts`.

### Tâche 6 : modification

- Back : `edit()`, `update()`, `UpdateUserRequest` (`Administration`) ; `UpdateUserDto`, `UserService::update()` (`Auth`) : profil, rôle et mot de passe dans une seule transaction, avec les méthodes existantes.
- Front, `administration` : `Pages/Users/Edit.vue`, qui reprend `UserForm`.
- Tests : `UpdateUserTest`, dont déconnexion des autres appareils, ancien lien refusé et propre compte en 403.

### Tâche 7 : suppression

- Back : `destroy()` (`Administration`) et `UserService::delete()` (`Auth`), qui efface aussi le lien de mot de passe perdu ; retour au tableau dans le même état.
- Front, `administration` : `Components/DeleteUserModal`.
- Tests : `DeleteUserTest`, `user.service.test.ts`.

### Tâche 8 : documentation et parcours complet

- `docs/archi.md` : rôle du module `Administration`, utiliser le tableau, protéger une page d'administration.
- Sans test dédié : affichage du menu, du tableau, des formulaires et de la confirmation, vérifié dans un navigateur, y compris au format mobile (CA1, CA11, CA13, CA22).

## Décisions et écarts

- **Nouveau module `Administration`** (front : `administration`) : tout ce qui concerne la page, soit controller, requests, resource, middleware, liste, routes, pages et composants Vue. Adresses sous `/administration/users`, routes `administration.users.*`.
- **Ce qui reste dans `Auth`** : le modèle `User`, `UserService` (seul à créer, modifier et supprimer un compte), `UserPolicy` et la dernière connexion. `Administration` dépend de `Auth`, jamais l'inverse.
- **Tableau réutilisable** : back et front dans `Core`, sans rien de propre aux utilisateurs.
- **Protection** : middleware `RequireAdmin` sur tout le groupe `/administration`, et `UserPolicy` pour interdire d'agir sur son propre compte.
- **Recherche** : chaque mot saisi doit se trouver dans le prénom, le nom ou l'email. « marie curie » fonctionne, « curie marie » aussi, sans SQL propre à MySQL.
- **Dates** : envoyées en UTC, affichées dans le fuseau du navigateur.
- **Menu** : aujourd'hui, un item n'est actif que sur sa route exacte. `MenuItem` reçoit un paramètre optionnel pour rester actif sur la création et la modification.
- Choix de l'utilisateur au cadrage : mot de passe saisi par l'admin plutôt qu'une invitation par email, suppression définitive plutôt qu'une désactivation, pages dédiées plutôt qu'une fenêtre modale.
- La protection de son propre compte (CA25) évite aussi de se retrouver sans admin. Seul cas restant : deux admins qui se retirent leurs droits au même instant ; `user:create-admin` permet d'en recréer un.
- Le formulaire révèle à l'admin qu'un email est déjà utilisé : la règle « ne jamais révéler si un compte existe » vise les pages ouvertes aux visiteurs.
- Pas de dépôt distant : la branche part de `main` local (`87a2886`).
- Ajout non prévu au plan : `date.service.ts` (`core`), pour afficher les dates en français, avec son test.
- `RequireAdmin` passe avant le chargement du modèle de l'URL : un non-admin reçoit 403 pour un compte existant comme pour un compte inconnu.
- La recherche ignore les accents avec MySQL, pas avec la base SQLite des tests.
- Une confirmation saisie sans mot de passe est refusée en modification : sinon, l'admin croirait avoir changé le mot de passe.

## Livraison

Vérifications passées : Pint, PHPStan, Pest (271 tests), `vp check`, `vue-tsc`, Vitest (45 tests) et build. Migration `last_login_at` et recherche exécutées aussi sur MySQL. Parcours vérifié dans Chromium, dont la liste au format mobile.

| Critère     | Preuve                                                                                                        |
| ----------- | ------------------------------------------------------------------------------------------------------------- |
| CA1         | `AdminAccessTest`, `MenuServiceTest`, Chromium                                                                |
| CA2, CA3    | `AdminAccessTest`, `CreateUserTest`, `UpdateUserTest`, `DeleteUserTest`                                       |
| CA4         | `UserListTest`                                                                                                |
| CA5, CA6    | `DataTableServiceTest`, `UserListTest`, Chromium                                                              |
| CA7, CA8    | `DataTableServiceTest`, `UserListTest`, `dataTable.service.test.ts` ; tri et changement de page dans Chromium |
| CA9         | `DataTableServiceTest` ; rechargement dans Chromium                                                           |
| CA10        | `DataTableServiceTest`                                                                                        |
| CA11        | Chromium                                                                                                      |
| CA12        | `LastLoginTest`                                                                                               |
| CA13        | `UserListTest` (valeur vide), Chromium (« Jamais »)                                                           |
| CA14, CA15  | `CreateUserTest` ; création et erreurs sous les champs dans Chromium                                          |
| CA16 à CA19 | `UpdateUserTest` ; CA16 et CA17 aussi dans Chromium                                                           |
| CA20        | `AdminAccessTest`                                                                                             |
| CA21        | `UpdateUserTest`                                                                                              |
| CA22        | Chromium (confirmation et annulation)                                                                         |
| CA23        | `DeleteUserTest`, Chromium                                                                                    |
| CA24        | `DeleteUserTest`                                                                                              |
| CA25        | `UserListTest`, `UpdateUserTest`, `DeleteUserTest`, Chromium                                                  |

À prévoir :

- Lancer `php artisan migrate` au déploiement.
- Toute future table liée à `users` doit choisir ce que devient une ligne quand le compte est supprimé.
