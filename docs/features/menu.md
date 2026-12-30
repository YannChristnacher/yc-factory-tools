# Menu

Statut : livré

## Contexte et objectif

L'application vise une interface de type « dashboard », mais n'a pas encore de navigation : `AppLayout` affiche seulement la page.

L'objectif est d'ajouter un menu latéral gauche. Le back définit les items et décide lesquels sont visibles ; le front les affiche, sur ordinateur comme sur mobile.

## Périmètre

### Inclus

- Un seul fichier de définition pour toute l'application, avec une logique découpée en classes (item, définition, préparation pour le front).
- Un item : titre, icône, route, flag d'affichage et sous-éléments facultatifs, sur deux niveaux.
- Un flag booléen évalué à chaque requête, lié le plus souvent à un droit, mais pas seulement.
- L'item actif, calculé dans le back.
- Un menu sur toute la hauteur, présent sur toutes les pages :
    - en-tête : logo (`public/imgs/logo.svg`) et nom de l'application ;
    - centre : les items ;
    - pied : bouton de l'utilisateur, avec « Profil » et « Déconnexion ».
- Un mode réduit aux icônes sur ordinateur, mémorisé, et un panneau coulissant sur mobile.
- Les items des deux pages existantes : « Accueil » et « Tâches ».
- Un jeu d'icônes installé dans le projet.
- La règle dans `docs/archi.md`.

### Exclu

- Les pages de connexion et de profil, et la déconnexion : les deux entrées du pied sont affichées, mais désactivées.
- Les layouts multiples, dont un layout sans menu.
- Le déplacement du titre et du fil d'Ariane dans le layout.
- La protection des pages : masquer un item ne remplace pas les contrôles de la route.
- Les liens externes, les badges et les routes avec paramètre obligatoire.
- La mise en surbrillance d'un item depuis une page absente du menu (page de détail, par exemple).

## Critères d'acceptation

### Définition et envoi

- **CA1** : étant donné le menu défini, quand une page est affichée, alors elle reçoit les items dans l'ordre de la définition, avec titre, icône, lien et sous-éléments, sans que son controller s'en occupe.
- **CA2** : étant donné un item dont le flag est faux, quand une page est affichée, alors ni l'item ni ses sous-éléments ne sont envoyés au front.
- **CA3** : étant donné un flag lié à un droit, quand deux utilisateurs aux droits différents affichent la même page, alors chacun reçoit le menu correspondant à ses droits.
- **CA4** : étant donné un parent sans route dont tous les sous-éléments sont masqués, quand une page est affichée, alors le parent n'est pas envoyé.
- **CA5** : étant donné la page d'exemple, quand l'application est en production, alors « Tâches » est absent du menu ; hors production, il est présent.
- **CA6** : étant donné une page présente dans le menu, quand elle est affichée, alors son item est le seul actif à son niveau, et son parent éventuel est signalé comme actif. « Accueil » n'est actif que sur l'accueil.

### Erreurs de définition

- **CA7** : étant donné un item invalide (titre vide, icône absente au premier niveau, ni route ni sous-élément, plus de deux niveaux), quand le menu est construit, alors une erreur explicite est levée.
- **CA8** : étant donné un item visible dont la route n'existe pas, quand une page est affichée, alors une erreur est levée hors production ; en production, l'erreur est journalisée, l'item est retiré et la page fonctionne.

### Affichage

- **CA9** : étant donné un écran d'ordinateur, quand une page est affichée, alors le menu occupe toute la hauteur à gauche, avec le logo et le nom de l'application en en-tête ; si les items dépassent, seule leur zone défile.
- **CA10** : étant donné le menu déplié, quand l'utilisateur le réduit, alors seuls le logo et les icônes restent visibles, le titre d'un item apparaît au survol, et les sous-éléments restent accessibles.
- **CA11** : étant donné un menu réduit, quand l'utilisateur change de page ou recharge, alors le menu reste réduit.
- **CA12** : étant donné un écran de mobile, quand une page est affichée, alors le menu est masqué ; un bouton l'ouvre dans un panneau, qui se ferme après la navigation.
- **CA13** : étant donné un item avec une route, quand l'utilisateur clique dessus, alors la page change sans rechargement complet.
- **CA14** : étant donné un parent avec des sous-éléments, quand une page de ce groupe est affichée, alors le groupe est déplié ; s'il n'a pas de route, un clic l'ouvre ou le ferme.
- **CA15** : étant donné le bouton du pied, quand l'utilisateur l'ouvre, alors « Profil » et « Déconnexion » sont visibles, mais désactivés. Le bouton affiche le nom de l'utilisateur connecté, ou « Mon compte » sans connexion.

### Existant

- **CA16** : étant donné les pages `/` et `/example/tasks`, quand elles sont affichées, alors leur contenu, leurs droits, leur titre et leur fil d'Ariane restent inchangés.

## Plan

| #   | Tâche                        | Critères                 | Fait |
| --- | ---------------------------- | ------------------------ | ---- |
| 1   | Item et préparation du menu  | CA1, CA2, CA4, CA6 à CA8 | [x]  |
| 2   | Définition de l'app et envoi | CA1, CA3, CA5, CA6, CA16 | [x]  |
| 3   | Icônes et textes français    | CA10, CA12               | [x]  |
| 4   | Service front                | CA13, CA14               | [x]  |
| 5   | Composants et layout         | CA9 à CA16               | [x]  |
| 6   | Documentation                | aucun (périmètre)        | [x]  |

### Tâche 1 : item et préparation du menu

- `app/Modules/Core/Dtos/MenuItem.php` : item immuable (`title`, `icon`, `route`, `visible`, `children`). Son constructeur refuse un titre vide, un item sans route ni enfant et plus de deux niveaux.
- `app/Modules/Core/Contracts/MenuDefinition.php` : interface avec `items()`, la liste des `MenuItem`.
- `app/Modules/Core/Services/MenuService.php` : `current()` vérifie les icônes du premier niveau, retire les items masqués et les parents vides, crée les liens relatifs, marque l'item actif et gère les routes introuvables. Renvoie une liste `{ label, icon, to, active, children }`.
- Tests : `tests/Unit/Modules/Core/MenuItemTest.php` (items invalides) et `tests/Feature/Modules/Core/MenuServiceTest.php` (ordre, masquage, parent vide, item et parent actifs, icône manquante, route introuvable selon l'environnement), avec une définition de test.

### Tâche 2 : définition de l'app et envoi

- `app/Menu/AppMenu.php` : le fichier de définition, avec « Accueil » et « Tâches » (`visible: ! app()->isProduction()`).
- `app/Providers/AppServiceProvider.php` : associer `MenuDefinition` à `AppMenu`.
- `HandleInertiaRequests.php` : partager la prop `menu`.
- Tests, `tests/Feature/Modules/Core/MenuTest.php` : menu reçu par les deux pages, droits différents entre deux utilisateurs, « Tâches » absent en production.

### Tâche 3 : icônes et textes français

- `package.json`, `package-lock.json` : ajouter `@iconify-json/lucide`, depuis le conteneur node.
- `vite.config.ts` : embarquer les icônes trouvées dans les `.vue`, les `.ts` et `app/**/*.php`.
- `AppLayout.vue` : locale française de Nuxt UI, pour les libellés des boutons du menu.
- Test, `resources/js/modules/core/Services/icons.test.ts` : chaque icône Lucide citée dans `app/` existe dans le jeu installé.
- Le reste est de la configuration, sans test dédié. Vérification : le build contient les icônes, et le navigateur n'appelle pas le service Iconify.

### Tâche 4 : service front

- `core/Types/menu.type.ts` : type `MenuEntry`, miroir de `MenuService`, et props des composants.
- `core/Services/menu.service.ts` : `useMenu()` donne les items au format Nuxt UI et les groupes ouverts. Le groupe de la page affichée s'ouvre à chaque navigation, sans refermer les autres.
- Tests, `menu.service.test.ts` : conversion, groupe ouvert au chargement puis après navigation, groupe fermé par l'utilisateur.

### Tâche 5 : composants et layout

- `core/Components/AppSidebar/AppSidebar.vue` et `appSidebar.ts` : en-tête, items et bouton de réduction, avec `UDashboardSidebar` et `UNavigationMenu`.
- `core/Components/UserMenu/UserMenu.vue` et `userMenu.ts` : bouton du pied, « Profil » et « Déconnexion » désactivés.
- `core/Layouts/AppLayout.vue` : menu à gauche, bouton d'ouverture sur mobile, contenu dans une zone qui défile et que connaît Inertia (`scroll-region`).
- `public/imgs/logo.svg` : ajouté au dépôt.
- Pas de test dédié (affichage). Vérification dans Chromium sur ordinateur et mobile, thèmes clair et sombre. Un groupe temporaire, non commité, sert à vérifier les sous-éléments.

### Tâche 6 : documentation

- `docs/archi.md` : emplacement de la définition, rôle du flag, item actif, icônes. Pas de test.

## Décisions et écarts

- Un seul fichier de définition, contrairement au fil d'Ariane : l'ordre et les regroupements entre modules se lisent au même endroit (choix de l'utilisateur).
- Menu sur toutes les pages en attendant les layouts, prévus plus tard (choix de l'utilisateur).
- Item actif calculé dans le back : Nuxt UI compare le début de l'URL, donc « Accueil » (`/`) serait toujours actif.
- Deux niveaux au maximum : le mode réduit de Nuxt UI n'affiche qu'un niveau de sous-éléments.
- État réduit mémorisé dans le `localStorage`, pas dans un cookie : hors de Nuxt, les cookies de Nuxt UI ne sont qu'un substitut qui n'enregistre rien.
- Définition dans `app/Menu`, hors de `Core` : elle peut citer tous les modules, alors que `Core` ne doit dépendre d'aucun. L'interface `MenuDefinition` répond à ce besoin et permet de tester avec un autre menu.
- Un item invalide (CA7) lève une erreur même en production et même s'il est masqué : tout test affichant une page le détecte avant.

## Livraison

Vérifications : Pint, PHPStan, Pest (67 tests), `vp check`, `vue-tsc`, Vitest (14 tests) et build passent.

| Critère | Preuve                                                                                                                             |
| ------- | ---------------------------------------------------------------------------------------------------------------------------------- |
| CA1     | `MenuServiceTest` (ordre, contenu) et `MenuTest` (les deux pages, controllers inchangés)                                           |
| CA2     | `MenuServiceTest`                                                                                                                  |
| CA3     | `MenuTest` : deux utilisateurs, avec `Gate::allows()`                                                                              |
| CA4     | `MenuServiceTest`                                                                                                                  |
| CA5     | `MenuTest`                                                                                                                         |
| CA6     | `MenuServiceTest` et `MenuTest`                                                                                                    |
| CA7     | `MenuItemTest` et `MenuServiceTest` (icône)                                                                                        |
| CA8     | `MenuServiceTest`                                                                                                                  |
| CA9     | Chromium : hauteur, en-tête, défilement avec 30 items temporaires. Logo peu lisible en thème sombre                                |
| CA10    | Chromium : mode réduit, titre au survol, sous-éléments à la souris et au clavier                                                   |
| CA11    | Chromium : navigation et rechargement                                                                                              |
| CA12    | Chromium, en taille mobile : ouverture du panneau, fermeture après navigation                                                      |
| CA13    | Chromium : la page n'est pas rechargée                                                                                             |
| CA14    | `menu.service.test.ts` et Chromium, avec un groupe temporaire non commité                                                          |
| CA15    | Chromium : entrées désactivées et « Mon compte ». Le nom d'un utilisateur connecté n'est pas vérifié à l'écran, faute de connexion |
| CA16    | `WelcomeTest`, `TaskTest` et `PageControllerTest`, inchangés                                                                       |

Limites connues :

- Le logo contient du bleu foncé, peu lisible en thème sombre. Le fichier n'a pas été modifié.
- `icons.test.ts` ne vérifie que les icônes citées dans `app/`, pas celles du front.
- Deux groupes portant le même titre s'ouvriraient ensemble : le titre identifie le groupe.
