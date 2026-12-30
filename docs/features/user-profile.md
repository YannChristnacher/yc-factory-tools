# Profil utilisateur

Statut : livré

## Contexte et objectif

Les utilisateurs peuvent se connecter (voir `auth.md`), mais pas se déconnecter ni modifier leur compte : dans le menu utilisateur, sous le menu principal, « Profil » et « Déconnexion » sont désactivés.

L'objectif est d'activer ces deux entrées et d'ajouter une page où chaque utilisateur modifie son propre compte.

## Périmètre

### Inclus

- La déconnexion depuis le menu utilisateur.
- Une page de profil, `/profile`, ouverte à tout utilisateur connecté quel que soit son rôle, avec deux formulaires indépendants :
    - « Informations » : prénom, nom et adresse email ;
    - « Mot de passe » : nouveau mot de passe et confirmation.
- La mise à jour de `docs/archi.md` si une règle change.

### Exclu

- La gestion des comptes des autres utilisateurs par un administrateur : liste, création, modification, suppression.
- La modification de son propre rôle, qui n'est pas affiché sur la page.
- La suppression de son compte et la photo de profil.
- La demande du mot de passe actuel, l'email d'information et la confirmation de la nouvelle adresse (voir « Décisions et écarts »).
- La conservation de « Rester connecté » après un changement de mot de passe : la session en cours continue, mais il faudra se reconnecter à son expiration.

## Critères d'acceptation

### Menu et déconnexion

- **CA1** : étant donné un utilisateur connecté, quand il ouvre le menu utilisateur, alors « Profil » mène à la page de profil et « Déconnexion » le déconnecte.
- **CA2** : étant donné un utilisateur connecté, y compris avec « Rester connecté », quand il se déconnecte, alors il arrive sur la page de connexion, et ouvrir une page de l'application le renvoie vers la connexion.
- **CA3** : étant donné un utilisateur connecté sur deux appareils, quand il se déconnecte de l'un, alors l'autre reste connecté, y compris grâce à « Rester connecté ».

### Informations

- **CA4** : étant donné un utilisateur connecté, quand il ouvre son profil, alors le premier formulaire contient son prénom, son nom et son email actuels.
- **CA5** : étant donné des valeurs valides, quand il enregistre, alors elles sont modifiées, un message de succès s'affiche et le nom est à jour dans le menu.
- **CA6** : étant donné une nouvelle adresse email, quand il enregistre, alors elle sert aussitôt à se connecter, quelle que soit la casse saisie, et l'ancienne ne fonctionne plus.
- **CA7** : étant donné un champ vide ou trop long, ou un email mal formé, quand il enregistre, alors rien ne change et l'erreur s'affiche en français sous le champ concerné.
- **CA8** : étant donné l'email d'un autre compte, quelle que soit la casse, quand il enregistre, alors rien ne change et une erreur indique que l'adresse est déjà utilisée. Garder sa propre adresse ne provoque pas d'erreur.

### Mot de passe

- **CA9** : étant donné un nouveau mot de passe valide et sa confirmation, quand il enregistre, alors le mot de passe est changé, un message de succès s'affiche, les champs sont vidés et il reste connecté.
- **CA10** : étant donné un mot de passe vide ou trop faible, ou une confirmation différente, quand il enregistre, alors le mot de passe ne change pas et l'erreur s'affiche en français.
- **CA11** : étant donné un utilisateur connecté sur un autre appareil, y compris avec « Rester connecté », quand il change son mot de passe, alors cet autre appareil est déconnecté à sa prochaine requête.

### Droits et sécurité

- **CA12** : étant donné un visiteur, quand il ouvre le profil ou envoie l'un des formulaires, alors il est renvoyé vers la connexion et rien ne change.
- **CA13** : étant donné un utilisateur connecté, quand il envoie des données supplémentaires (identifiant d'un autre compte, rôle), alors elles sont ignorées : il ne modifie que son propre compte, jamais son rôle.
- **CA14** : étant donné un lien de mot de passe perdu encore valable, quand l'utilisateur change son email ou son mot de passe depuis son profil, alors ce lien ne fonctionne plus.

## Plan

| #   | Tâche                          | Critères                    | Fait |
| --- | ------------------------------ | --------------------------- | ---- |
| 1   | Déconnexion                    | CA1, CA2, CA3, CA12         | [x]  |
| 2   | Page de profil et informations | CA1, CA4 à CA8, CA12 à CA14 | [x]  |
| 3   | Changement de mot de passe     | CA9 à CA14                  | [x]  |
| 4   | Documentation                  | aucun (périmètre)           | [x]  |

### Tâche 1 : déconnexion

- `routes/web/auth.php` : `POST /logout` (`auth.logout`), hors du groupe `guest` et hors de `/auth/`, donc protégée par défaut.
- `LoginController::destroy()` : appelle le service, invalide la session, renouvelle le jeton CSRF et redirige vers la connexion.
- `AuthService::logout()` : utilise `logoutCurrentDevice()`. `logout()` changerait le jeton « Rester connecté » commun à tous les appareils, ce que CA3 exclut.
- Front, `core` : `Services/session.service.ts` (`logout()`), appelé par « Déconnexion » dans `Components/UserMenu/userMenu.ts`. « Profil » reste désactivé jusqu'à la tâche 2.
- Tests, `tests/Feature/Modules/Auth/LogoutTest.php` : redirection et page protégée ensuite, session invalidée, cookie « Rester connecté » supprimé, autre appareil toujours connecté (session ouverte et cookie seul), visiteur renvoyé vers la connexion. `session.service.test.ts` : route et méthode appelées.

### Tâche 2 : page de profil et informations

- `routes/web/auth.php` : `GET /profile` (`auth.profile.edit`) et `PUT /profile` (`auth.profile.update`), sans identifiant dans l'URL. `routes/breadcrumbs/auth.php` : Accueil > Profil.
- `Http/Controllers/ProfileController.php` : `edit()` et `update()`, toujours sur `$request->user()`.
- `Http/Requests/UpdateProfileRequest.php` : champs obligatoires, 255 caractères au plus, format de l'email.
- `Http/Resources/ProfileResource.php` : prénom, nom et email, pour cette page seulement. `UserResource`, envoyée partout, ne change pas.
- `Dtos/UpdateProfileDto.php` et `UserService::updateProfile()` : si l'email change, supprime le lien de mot de passe perdu en attente. L'unicité s'appuie sur la base, comme `create()` ; la conversion de l'erreur est extraite dans une méthode privée commune.
- Front, `auth` : page `Pages/Profile.vue`, composant `Components/ProfileForm`, `Services/profile.service.ts`, `Types/profile.type.ts`. « Profil » est activé dans `userMenu.ts`.
- Tests, `tests/Feature/Modules/Auth/ProfileTest.php` : page et valeurs, pour chaque rôle ; modification, message et nom partagé ; connexion avec le nouvel email et refus de l'ancien ; validation ; email déjà pris ; email inchangé ; visiteur ; identifiant, rôle et mot de passe envoyés en plus ignorés ; ancien lien refusé. `profile.service.test.ts`.

### Tâche 3 : changement de mot de passe

- `routes/web/auth.php` : `PUT /profile/password` (`auth.profile.password.update`).
- `Http/Controllers/ProfilePasswordController.php`, `Http/Requests/UpdatePasswordRequest.php` : mêmes règles que `ResetPasswordRequest`.
- `UserService::changePassword()` : change le mot de passe et le jeton « Rester connecté », et supprime le lien en attente. `PasswordResetService::reset()` l'utilise aussi, au lieu de dupliquer cette logique.
- Front, `auth` : composant `Components/PasswordForm`, ajouté à `Pages/Profile.vue` ; les deux champs sont vidés après l'envoi.
- Tests, `tests/Feature/Modules/Auth/ProfilePasswordTest.php` : succès, message et session conservée ; mot de passe vide, trop faible, mal confirmé ; autre appareil déconnecté (session ouverte et cookie seul) ; visiteur ; données en plus ignorées ; ancien lien refusé. `profile.service.test.ts`. Les tests de `ResetPasswordTest` ne changent pas.

### Tâche 4 : documentation

- `docs/archi.md` : changer un mot de passe uniquement avec `UserService`, et place de la déconnexion et du profil. Pas de test.
- Parcours complet dans un navigateur : menu (CA1), deux formulaires, affichage mobile. L'affichage n'a pas de test dédié.

## Décisions et écarts

- L'email change immédiatement, sans confirmation ni message à l'ancienne adresse, et aucun changement ne demande le mot de passe actuel : choix de l'utilisateur au cadrage. Conséquence acceptée : une session laissée ouverte suffit à prendre le contrôle du compte.
- Le profil révèle qu'une adresse est déjà utilisée (CA8). La règle « ne jamais révéler si un compte existe » vise les pages ouvertes aux visiteurs ; ici, sans message, l'utilisateur ne comprendrait pas le refus.
- Le menu utilisateur est dans `core`, qui ne doit pas dépendre d'un module : il importe seulement les routes nommées générées par Wayfinder (`@/routes`), aucun code du module `auth`.
- `email_verified_at` n'est pas modifié quand l'email change : l'application ne s'en sert pas. À revoir si la vérification de l'email est ajoutée.
- Les champs du mot de passe sont vidés dans `onSuccess` et `onError`, pas dans `onFinish` : après un succès, Inertia prend les valeurs envoyées comme valeurs par défaut, et `reset()` les remettait. Défaut trouvé dans le navigateur, puis couvert par un test.
- Après l'enregistrement, l'email reste affiché avec la casse saisie jusqu'au prochain chargement de la page ; il est bien enregistré en minuscules.

## Livraison

Vérifications passées : Pint, PHPStan, Pest (182 tests), `vp check`, `vue-tsc`, Vitest (32 tests) et build. Parcours complet vérifié dans Chromium avec trois navigateurs séparés, dont un au format mobile.

| Critère  | Preuve                                                                                         |
| -------- | ---------------------------------------------------------------------------------------------- |
| CA1      | Chromium ; route appelée par « Déconnexion » : `session.service.test.ts`                       |
| CA2      | `LogoutTest`, Chromium                                                                         |
| CA3      | `LogoutTest`, Chromium ; le test échoue si `logoutCurrentDevice()` est remplacé par `logout()` |
| CA4, CA5 | `ProfileTest`, Chromium                                                                        |
| CA6      | `ProfileTest`, Chromium                                                                        |
| CA7      | `ProfileTest` ; affichage sous le champ vérifié dans Chromium pour le prénom                   |
| CA8      | `ProfileTest`                                                                                  |
| CA9      | `ProfilePasswordTest`, `profile.service.test.ts` ; champs vidés vérifiés dans Chromium         |
| CA10     | `ProfilePasswordTest`, Chromium pour la confirmation différente                                |
| CA11     | `ProfilePasswordTest`, Chromium avec deux navigateurs                                          |
| CA12     | `LogoutTest`, `ProfileTest`, `ProfilePasswordTest`                                             |
| CA13     | `ProfileTest`, `ProfilePasswordTest`                                                           |
| CA14     | `ProfileTest`, `ProfilePasswordTest`                                                           |

À prévoir :

- Après une déconnexion, le bouton « Précédent » peut réafficher la dernière page gardée en mémoire par le navigateur ; toute action y renvoie vers la connexion. Le chiffrement de l'historique d'Inertia permettrait de l'éviter.
