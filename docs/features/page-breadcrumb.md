# Page breadcrumb

Statut : livré

## Contexte et objectif

Les pages reçoivent leur titre et leur sous-titre du back, par `PageController` et `usePageMeta()`. Rien ne permet encore de situer une page dans l'application.

L'objectif est d'ajouter un fil d'Ariane décrit dans le back, module par module, avec `diglactic/laravel-breadcrumbs`. `PageController` retrouve celui de la route courante et l'envoie à la page, sans que chaque controller ait à s'en occuper.

## Périmètre

### Inclus

- Le package `diglactic/laravel-breadcrumbs`.
- Un fichier de définitions par module, `routes/breadcrumbs/<module>.php`, chargé automatiquement comme `routes/web/<module>.php`.
- Le fil d'Ariane de la route courante, envoyé avec le titre et le sous-titre.
- Sa lecture par le composable `usePageMeta()`.
- Les fils des deux pages existantes : « Accueil » et « Accueil > Tâches ».
- L'affichage dans la page d'exemple `Tasks`, pour montrer l'usage.
- La règle dans `docs/archi.md`.

### Exclu

- L'affichage automatique par le layout : chaque page place son fil d'Ariane, comme son titre.
- L'affichage sur l'accueil, dont le fil n'a qu'un élément.
- Le choix d'un fil d'Ariane différent depuis un controller : il dépend uniquement de la route.
- Le masquage d'un élément selon les droits de l'utilisateur : la page ciblée garde ses propres contrôles.
- Les données structurées SEO (JSON-LD) et les vues Blade du package.

## Critères d'acceptation

- **CA1** : étant donné une route dont le fil d'Ariane est défini, quand sa page est affichée, alors elle reçoit les éléments dans l'ordre, du parent à la page courante, sans que le controller les fournisse.
- **CA2** : étant donné un fil d'Ariane, quand la page le reçoit, alors chaque élément a un libellé, les parents ont un lien et la page courante n'en a pas.
- **CA3** : étant donné une route avec un paramètre (par exemple un modèle), quand sa page est affichée, alors son fil d'Ariane peut utiliser ce paramètre dans le libellé et les liens.
- **CA4** : étant donné un nouveau fichier dans `routes/breadcrumbs/`, quand l'application démarre, alors ses définitions sont prises en compte sans autre déclaration.
- **CA5** : étant donné une page dont la route n'a pas de nom ou pas de fil d'Ariane défini, quand elle est affichée hors production, alors une erreur explicite est levée.
- **CA6** : étant donné la même page en production, quand elle est affichée, alors elle fonctionne et reçoit un fil d'Ariane vide.
- **CA7** : étant donné une page quelconque, quand elle utilise `usePageMeta()`, alors elle obtient le fil d'Ariane typé, et il suit la navigation d'une page à l'autre.
- **CA8** : étant donné un rechargement partiel Inertia limité à une prop libre, quand la réponse arrive, alors le fil d'Ariane reste disponible.
- **CA9** : étant donné la page `/example/tasks`, quand elle est affichée, alors « Accueil > Tâches » est visible et « Accueil » mène à `/` sans recharger toute la page.
- **CA10** : étant donné les pages `/` et `/example/tasks`, quand elles sont affichées, alors leur contenu, leurs droits et leurs titres restent inchangés.

## Plan

| #   | Tâche                           | Critères                 | Fait |
| --- | ------------------------------- | ------------------------ | ---- |
| 1   | Package, définitions et service | CA1 à CA6                | [x]  |
| 2   | Envoi par `PageController`      | CA1, CA5, CA6, CA8, CA10 | [x]  |
| 3   | Composable                      | CA7                      | [x]  |
| 4   | Affichage dans l'exemple        | CA9, CA10                | [x]  |
| 5   | Documentation                   | aucun (périmètre)        | [x]  |

### Tâche 1 : package, définitions et service (CA1, CA2, CA3, CA4, CA5, CA6)

- `composer.json`, `composer.lock` : ajouter `diglactic/laravel-breadcrumbs` ^10.1, depuis le conteneur php.
- `config/breadcrumbs.php` : seulement `files`, qui charge `routes/breadcrumbs/*.php`. Les autres réglages gardent les valeurs du package.
- `routes/breadcrumbs/core.php` : `home`, « Accueil ». `routes/breadcrumbs/example.php` : `example.tasks.index`, « Tâches », parent `home`.
- `app/Modules/Core/Services/BreadcrumbService.php` : `current()` renvoie une liste `{ label, to }`. `to` est absent sur la page courante, ce que `UBreadcrumb` accepte directement.
- Route sans nom, fil ou parent introuvable : l'exception du package remonte. En production, elle est journalisée avec `report()` et la liste est vide.
- Tests, `tests/Feature/Modules/Core/BreadcrumbServiceTest.php` : ordre et liens, paramètre de route, erreurs hors production, liste vide en production, fichiers des deux modules chargés.

### Tâche 2 : envoi par `PageController` (CA1, CA5, CA6, CA8, CA10)

- `PageController.php` : ajouter `breadcrumbs` à la clé `page`, toujours envoyée. Les controllers et la signature de `PageDto` ne changent pas.
- `PageDto.php` : le message d'erreur sur la clé `page` parle des métadonnées en général.
- Tests : compléter `PageControllerTest`, `WelcomeTest` et `TaskTest`. Les deux premiers comparent `page` en entier : leur valeur attendue s'enrichit, et la route de test reçoit un nom et un fil.

### Tâche 3 : composable (CA7)

- `core/Types/page.type.ts` : type `PageBreadcrumb` (`label: string`, `to?: string`) et champ `breadcrumbs` dans `PageMeta`.
- `core/Services/page.service.ts` : `usePageMeta()` renvoie aussi `breadcrumbs`.
- Tests, `page.service.test.ts` : lecture, liste vide, suivi de la navigation.

### Tâche 4 : affichage dans l'exemple (CA9, CA10)

- `_example/Pages/Index.vue` : `<UBreadcrumb :items="breadcrumbs" />` au-dessus de la carte.
- Pas de test dédié, car c'est de l'affichage sans logique. Vérification dans un navigateur : rendu, clic sur « Accueil » sans rechargement complet.

### Tâche 5 : documentation (périmètre)

- `docs/archi.md` : emplacement des fichiers, route nommée obligatoire, fil manquant, lecture par `usePageMeta()`. Pas de test.

## Décisions et écarts

- Définitions dans `routes/breadcrumbs/<module>.php`, en miroir de `routes/web/`, plutôt qu'un dossier par module : les routes existantes ne bougent pas (choix de l'utilisateur).
- Fil manquant : erreur hors production, fil vide en production (choix de l'utilisateur).
- Fil d'Ariane ajouté pour le moment au composable du titre et du sous-titre, pas au layout (choix de l'utilisateur).
- Version 10.1.0 du package vérifiée sur Packagist : compatible avec Laravel 13 et PHP 8.5.
- Le libellé d'un élément est écrit dans le fichier de définitions, indépendamment du titre de la page : les deux peuvent différer.
- Le package ajoute une dépendance ancienne, `facade/ignition-contracts`, limitée à des interfaces.
- En production avec `config:cache`, un nouveau fichier de définitions n'est pris en compte qu'après régénération du cache.
- Liens internes relatifs : la vérification de la tâche 4 dans Chromium a montré que Nuxt UI traite toute URL absolue comme externe, donc recharge la page (CA9). `BreadcrumbService` retire l'hôte de l'application, pour que les définitions gardent `route()` tel quel. Les tests des tâches 1 et 2, qui attendaient des URL absolues, ont été corrigés, car ils contredisaient CA9.

## Livraison

Vérifications : Pint, PHPStan, Pest (51 tests), `vp check`, `vue-tsc`, Vitest (8 tests) et build passent.

| Critère | Preuve                                                                                                                   |
| ------- | ------------------------------------------------------------------------------------------------------------------------ |
| CA1     | `BreadcrumbServiceTest`, `PageControllerTest` et `TaskTest` : ordre des éléments, controllers inchangés                  |
| CA2     | `BreadcrumbServiceTest` : parents avec lien, page courante sans lien                                                     |
| CA3     | `BreadcrumbServiceTest` : modèle de la route utilisé dans le libellé et le lien                                          |
| CA4     | `BreadcrumbServiceTest` : tous les fichiers du dossier sont chargés, dont ceux des deux modules                          |
| CA5     | `BreadcrumbServiceTest` (route sans nom, fil manquant) et `PageControllerTest`                                           |
| CA6     | `BreadcrumbServiceTest` et `PageControllerTest` : fil vide en production, erreur journalisée                             |
| CA7     | `page.service.test.ts`, avec `usePage` simulé ; types vérifiés par `vue-tsc`                                             |
| CA8     | `PageControllerTest` : rechargement partiel                                                                              |
| CA9     | Vérifié dans Chromium : fil visible, clic sur « Accueil » sans rechargement, puis retour arrière. Pas de test automatisé |
| CA10    | `WelcomeTest` et `TaskTest` : contenu, droits, titres et 404 en production                                               |

Limites connues :

- Si l'application force un schéma ou un hôte différent de celui de la requête (`URL::forceScheme()`, par exemple), les liens restent absolus : ils fonctionnent, mais rechargent la page.
- Une page oubliée n'est détectée que si elle est affichée, à la main ou par le test de sa route.
