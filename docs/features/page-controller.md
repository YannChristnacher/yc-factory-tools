# Page controller

Statut : livré

## Contexte et objectif

Rien n'impose aujourd'hui les données envoyées à une page Inertia. Chaque page écrit son titre en dur dans son `.vue`, parfois deux fois (`<Head>` et `<h1>`).

L'objectif est de fournir un controller parent dont héritent les controllers qui affichent une page. Il oblige à donner un titre, accepte un sous-titre et des props libres. Côté front, un composable donne accès au titre et au sous-titre sans que la page sache où ils se trouvent.

## Périmètre

### Inclus

- Un controller parent `PageController` dans `Core`.
- Un format unique envoyé au front : `{ page: { title, subtitle }, ...props libres }`.
- Un composable typé dans le module front `core`, qui lit ces données.
- La migration des deux pages existantes, `Welcome` et l'exemple `Tasks`. Leurs titres passent dans le back.
- Un test d'architecture qui interdit de rendre une page sans passer par le parent.
- La règle dans `docs/archi.md`.

### Exclu

- L'affichage automatique par le layout (onglet, `h1`, sous-titre) : chaque page place elle-même ces éléments.
- Les autres métadonnées : fil d'Ariane, description SEO, actions d'en-tête.
- Les pages d'erreur (404, 500), qui ne passent pas par Inertia aujourd'hui.
- Le typage automatique des props libres entre PHP et TypeScript : chaque page garde ses types dans `Types/`.

## Critères d'acceptation

- **CA1** : étant donné un controller qui hérite du parent, quand il affiche une page avec un titre, un sous-titre et des props libres, alors la page reçoit `page.title`, `page.subtitle` et ses props libres à la racine.
- **CA2** : étant donné une page affichée sans sous-titre, quand le front la reçoit, alors `page.subtitle` est présent et vaut `null`.
- **CA3** : étant donné un controller qui affiche une page sans titre, quand les vérifications back sont lancées, alors elles échouent. Un titre vide ou composé d'espaces lève une erreur explicite à l'exécution.
- **CA4** : étant donné des props libres contenant la clé réservée `page`, quand la page est affichée, alors une erreur explicite est levée au lieu d'écraser le titre. Une prop libre nommée `title` reste permise.
- **CA5** : étant donné une page quelconque, quand elle utilise le composable, alors elle obtient le titre et le sous-titre typés, sans déclarer de prop, et les valeurs suivent la navigation d'une page à l'autre.
- **CA6** : étant donné un rechargement partiel Inertia limité à une prop libre, quand la réponse arrive, alors le titre et le sous-titre restent disponibles.
- **CA7** : étant donné du code applicatif ou une route qui rend une page Inertia sans passer par le parent, quand les tests back sont lancés, alors ils échouent.
- **CA8** : étant donné les pages `/` et `/example/tasks`, quand elles sont affichées, alors elles gardent leur contenu, leurs droits et leur comportement actuels (dont la 404 de l'exemple en production), et leurs titres viennent du back.

## Plan

| #   | Tâche                               | Critères                | Fait |
| --- | ----------------------------------- | ----------------------- | ---- |
| 1   | Controller parent                   | CA1, CA2, CA3, CA4, CA6 | [x]  |
| 2   | Composable front                    | CA5                     | [x]  |
| 3   | Migration de l'exemple `Tasks`      | CA8                     | [x]  |
| 4   | Migration de `Welcome` et garde-fou | CA7, CA8                | [x]  |
| 5   | Documentation                       | aucun (périmètre)       | [x]  |

### Tâche 1 : controller parent

- Fichiers :
    - `app/Modules/Core/Dtos/PageDto.php` : classe `final readonly` avec `component`, `title`, `subtitle` (`null` par défaut) et `props` (`[]` par défaut). Le constructeur lève une `InvalidArgumentException` si le titre est vide ou si `props` contient `page`. Une méthode `meta()` renvoie le contenu de la clé `page`.
    - `app/Modules/Core/Http/Controllers/PageController.php` : classe abstraite avec une méthode protégée `renderPage(PageDto $page): Response`. La clé `page` est envoyée avec `Inertia::always()`, pour rester à jour lors d'un rechargement partiel.
- Tests :
    - `tests/Unit/Modules/Core/PageDtoTest.php` : titre vide ou fait d'espaces, clé `page` refusée, prop `title` acceptée, sous-titre `null` par défaut.
    - `tests/Feature/Modules/Core/PageControllerTest.php`, avec un controller et une route déclarés dans le test : format complet, sous-titre absent, prop `title` conservée, rechargement partiel.
    - L'oubli du titre est détecté par PHPStan (argument obligatoire) : vérification manuelle, sans test dédié.

### Tâche 2 : composable front

- Fichiers :
    - `resources/js/modules/core/Types/page.type.ts` : type `PageMeta` (`title: string`, `subtitle: string | null`).
    - `resources/js/modules/core/Services/page.service.ts` : `usePageMeta()`, qui renvoie `title` et `subtitle` calculés à partir de `usePage()`, sans état global.
- Tests : `resources/js/modules/core/Services/page.service.test.ts` : lecture des valeurs, sous-titre `null`, mise à jour quand la page change.

### Tâche 3 : migration de l'exemple `Tasks`

- Fichiers :
    - `app/Modules/_Example/Http/Controllers/TaskController.php` : hérite de `PageController`, titre « Tâches ».
    - `resources/js/modules/_example/Pages/Index.vue` : `<Head>` et `h1` lisent le composable.
- Tests : `tests/Feature/Modules/_Example/TaskTest.php` : ajout du titre attendu. Les tests existants restent inchangés et couvrent les droits et la 404 en production. Affichage vérifié à la main.

### Tâche 4 : migration de `Welcome` et garde-fou

- Fichiers :
    - `app/Modules/Core/Http/Controllers/WelcomeController.php` : controller invocable, titre « Accueil ».
    - `routes/web.php` : remplace `Route::inertia`, la route garde le nom `home`.
    - `resources/js/modules/core/Pages/Welcome.vue` : `<Head>` lit le composable, le `h1` garde le nom de l'application.
- Tests :
    - `tests/Feature/Modules/Core/WelcomeTest.php` : composant et titre.
    - `tests/Unit/Modules/Core/PageRenderingTest.php` : parcourt `app/` et `routes/`, et échoue en nommant le fichier si `Inertia::render(`, `inertia(` ou `Route::inertia(` apparaît hors de `PageController`. Il doit d'abord échouer sur `routes/web.php`.

### Tâche 5 : documentation

- Fichiers : `docs/archi.md` : règle « hériter de `PageController` », dossier `Dtos/`, construction de `PageDto` avec des arguments nommés, clé `page` réservée, usage de `usePageMeta()`.
- Tests : aucun, documentation seule.

## Décisions et écarts

- Clé `page` réservée plutôt que `title` à la racine : une page peut avoir sa propre prop `title`, et garde son `defineProps` pour les props libres.
- Composable seul dans un premier temps, sans affichage par le layout (choix de l'utilisateur).
- Une classe parente n'empêche pas d'appeler `Inertia::render()` directement : l'obligation repose sur un test d'architecture. Il cherche les appels de rendu dans le code plutôt que d'interdire la classe `Inertia`, car les controllers doivent pouvoir utiliser `Inertia::defer()` ou `Inertia::optional()` dans leurs props.
- Branche créée depuis `main` local : le dépôt n'a pas de distant, la mise à jour n'a pas pu être vérifiée.
- `renderPage()` reçoit un `PageDto` plutôt qu'une liste de paramètres (choix de l'utilisateur) : d'autres données obligatoires sont prévues. Un paramètre obligatoire ajouté au DTO fait échouer PHPStan sur chaque controller qui ne le fournit pas. Le DTO se construit avec des arguments nommés, pour que l'ajout ne décale pas les autres.

## Livraison

Vérifications : Pint, PHPStan, Pest (37 tests), `vp check`, `vue-tsc`, Vitest (6 tests) et build passent.

| Critère | Preuve                                                                                                                       |
| ------- | ---------------------------------------------------------------------------------------------------------------------------- |
| CA1     | `PageControllerTest` : titre, sous-titre et props libres                                                                     |
| CA2     | `PageDtoTest` et `PageControllerTest` : sous-titre `null`                                                                    |
| CA3     | `PageDtoTest` : titre vide ou fait d'espaces. Titre oublié : vérifié à la main, PHPStan signale « Missing parameter $title » |
| CA4     | `PageDtoTest` : clé `page` refusée, prop `title` acceptée                                                                    |
| CA5     | `page.service.test.ts`, avec `usePage` simulé ; types vérifiés par `vue-tsc`                                                 |
| CA6     | `PageControllerTest` : rechargement partiel                                                                                  |
| CA7     | `PageRenderingTest`, vu en échec sur `routes/web.php` avant la migration                                                     |
| CA8     | `WelcomeTest`, `TaskTest` (tests existants inchangés) et rendu des deux pages dans Chromium : onglet et `h1` corrects        |

Limites connues :

- Le garde-fou cherche du texte : un alias de classe ou un nom de méthode dynamique lui échappe.
- La navigation d'une page à l'autre n'est pas testée dans un navigateur : aucun lien ne relie encore les deux pages.
- Aucune page n'affiche encore de sous-titre.
