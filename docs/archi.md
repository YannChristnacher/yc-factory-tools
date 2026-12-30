# Architecture

Ce guide fixe les règles de développement du projet. Chaque règle est illustrée par le module d'exemple : en cas de doute, copier sa façon de faire.

- Back : `app/Modules/_Example`
- Front : `resources/js/modules/_example`
- Page : <http://localhost:8000/example/tasks> (connexion requise, répond 404 en production)

Le fonctionnement (modules, requêtes, données, tableaux) est expliqué dans les autres documents, listés dans `README.md`.

## Stack

| Domaine       | Choix                                                |
| ------------- | ---------------------------------------------------- |
| Back          | PHP 8.5, Laravel 13                                  |
| Front         | Inertia 3, Vue 3, TypeScript, Nuxt UI 4, Tailwind 4  |
| Données       | MySQL ; Redis pour le cache, les sessions et la file |
| Routes typées | Wayfinder                                            |
| Rôles         | `spatie/laravel-permission` 8, sans les permissions  |
| Tests         | Pest (back), Vitest via Vite+ (front)                |
| Qualité       | Pint, PHPStan niveau 7, `vp check`, `vue-tsc`        |
| Docker        | php, nginx, node, mysql, redis, mailpit              |

- Aucun worker de file ne tourne dans Docker : pour traiter les jobs, lancer `docker compose exec php php artisan queue:work`.
- Les tests back utilisent SQLite en mémoire, pas MySQL : éviter le SQL propre à MySQL, ou le vérifier à part.
- Le SSR est désactivé (`INERTIA_SSR_ENABLED`).

## Règles générales

- Suivre les conventions de Laravel, sauf indication contraire dans ce guide.
- Code et commentaires en anglais ; documentation et textes affichés en français.
- La locale est `fr`. Ajouter le nom français de chaque nouveau champ validé dans `attributes` de `lang/fr/validation.php`.
- Ranger le code par module métier, avec le même découpage côté back et côté front.
- `Core` contient ce qui est commun à toute l'application (layouts, menu, middleware Inertia). Un module peut dépendre de `Core`, jamais l'inverse : un test le vérifie côté back.
- Un module utilise un autre module à travers ses services, sans modifier directement ses modèles.
- Commenter le pourquoi, pas ce que le code dit déjà. PHPDoc uniquement pour les types que PHP n'exprime pas.
- Extraire la logique dupliquée : dans une méthode privée si elle reste dans la classe, dans un service si elle est partagée.
- Viser 30 lignes maximum par méthode.
- Ne pas ajouter de repository ni d'interface sans besoin réel : un service et Eloquent suffisent.

## Back

```text
app/Modules/<Module>/
├── Console/Commands/   commandes artisan, chargées automatiquement
├── Dtos/               données regroupées dans un objet typé
├── Enums/              états et règles de transition
├── Http/Controllers/
├── Http/Middlewares/
├── Http/Requests/      validation et autorisation
├── Http/Resources/     données envoyées au front
├── Listeners/          réactions aux événements, déclarées dans `AppServiceProvider`
├── Models/
├── Policies/           droits
└── Services/           logique métier
```

Ne créer que les dossiers utiles. Le reste garde sa place habituelle :

- `routes/web/<module>.php`, chargé automatiquement
- `routes/breadcrumbs/<module>.php`, chargé automatiquement
- `app/Menu/AppMenu.php`, la définition du menu de toute l'application
- `database/migrations` et `database/factories`
- `tests/Feature/Modules/<Module>` et `tests/Unit/Modules/<Module>`

### Où va quoi

| Besoin                             | Emplacement      | Exemple                               |
| ---------------------------------- | ---------------- | ------------------------------------- |
| Enchaîner les étapes d'une requête | Controller       | `Http/Controllers/TaskController.php` |
| Valider les entrées                | FormRequest      | `Http/Requests/StoreTaskRequest.php`  |
| Vérifier un droit                  | Policy           | `Policies/TaskPolicy.php`             |
| Appliquer une règle métier         | Service, ou enum | `Services/TaskService.php`            |
| Décrire des états                  | Enum             | `Enums/TaskStatus.php`                |
| Exposer des données                | Resource         | `Http/Resources/TaskResource.php`     |

- Un controller ne contient aucune logique métier : il appelle un service, puis renvoie une page Inertia ou une redirection.
- Un controller qui affiche une page hérite de `PageController` (`Core`) et appelle `renderPage()` avec un `PageDto`. Ne jamais appeler `Inertia::render()`, `inertia()` ou `Route::inertia()` ailleurs : un test le vérifie. Exemple : `TaskController`.
- Construire `PageDto` avec des arguments nommés : `title` est obligatoire, `subtitle` et `props` sont optionnels. La prop `page` est réservée au titre, au sous-titre et au fil d'Ariane.
- Toute route qui affiche une page a un nom et un fil d'Ariane du même nom, défini avec `Breadcrumbs::for()`. `PageController` l'envoie seul : le controller n'a rien à faire. S'il manque, la page lève une erreur ; en production, l'erreur est journalisée et le fil est vide. Exemple : `routes/breadcrumbs/example.php`.
- Définir le menu dans `app/Menu/AppMenu.php` uniquement, avec des `MenuItem` sur deux niveaux au plus. `MenuService` (`Core`) l'envoie à toutes les pages, avec l'item actif.
- Le paramètre `visible` d'un `MenuItem` est évalué à chaque requête : `Gate::allows()` ou toute autre condition. Il masque l'item, mais ne protège pas la page : la route garde ses propres contrôles.
- Un item n'est actif que sur sa propre route. S'il regroupe d'autres pages (création, modification), ajouter `activeOn: 'administration.users.*'`.
- Ne jamais envoyer un modèle brut à une page : passer par une Resource.
- Une règle métier non respectée lève une `ValidationException`, pour qu'Inertia transmette l'erreur au front.
- Une policy refuse les visiteurs non connectés, sauf si son paramètre est `?User`.
- Déclarer `#[UseFactory]` sur chaque modèle : Laravel ne trouve pas seul la factory d'un modèle rangé dans un module.

### Connexion et accès

- Le module `Auth` contient l'utilisateur, les rôles, la connexion, la déconnexion, le mot de passe perdu et le profil.
- Toute route est protégée sans rien déclarer : le middleware `RequireLogin` est ajouté au groupe `web`. Seules les URL sous `/auth/` sont ouvertes aux visiteurs. Un test liste les routes publiques : une nouvelle exception doit y être ajoutée.
- Une page sous `/auth/` porte le middleware `guest`, qui renvoie un utilisateur connecté vers l'accueil. Exemple : `routes/web/auth.php`.
- Ne jamais révéler si un compte existe : même message pour un email inconnu et un compte réel.
- Après une action, afficher un message avec `AlertService` (`Core`) : il survit à la redirection et les deux layouts l'affichent.

### Administration

- Le module `Administration` contient les pages réservées aux admins. Il utilise les services des autres modules, jamais l'inverse.
- Déclarer ses routes dans le groupe de `routes/web/administration.php` : le middleware `RequireAdmin` les protège, et un test le vérifie. Ajouter la page dans la section « Administration » de `AppMenu`.
- Un admin ne peut ni modifier ni supprimer son propre compte depuis cette section (`UserPolicy`) : il ne risque pas de laisser l'application sans admin.

### Tableaux

Une liste à rechercher, filtrer, trier ou paginer utilise le tableau commun de `Core`. Exemple : `UserListService` et `UserTable.vue`.

- Back : décrire le tableau avec `DataTableDto` (colonnes de recherche, tris, filtres), puis appeler `DataTableService::paginate()` avec la requête Eloquent et la Resource d'une ligne. Toute autre valeur dans l'URL est ignorée.
- Front : passer le résultat à `DataTable`, avec les colonnes. La clé d'une colonne est à la fois le champ de la ligne, le nom du slot de sa cellule et celui du tri dans `DataTableDto`. Le slot `toolbar` reçoit les boutons.
- L'état du tableau est dans l'URL, sous la forme `?search=…&sort=…&filters[role]=…`. Après une action sur une ligne, rediriger avec `back()` pour le conserver.
- Précharger les relations affichées (`with()`), et indexer les colonnes triées d'une grande table.
- Envoyer les dates en UTC (`toJSON()`) et les afficher avec `date.service.ts`.

### Utilisateurs et rôles

- Un utilisateur a un seul rôle, décrit par l'enum `UserRole` (`Auth`). Spatie autorise le cumul : créer, modifier ou supprimer un utilisateur et changer son rôle uniquement avec `UserService`, jamais avec `assignRole()` ou `syncRoles()`.
- Changer un mot de passe uniquement avec `UserService::changePassword()` : il désactive aussi « Rester connecté » sur tous les appareils et le lien de mot de passe perdu en attente.
- La page `/profile` porte toujours sur l'utilisateur connecté : ne jamais y accepter l'identifiant d'un autre compte.
- Vérifier un rôle avec l'enum : `$user->hasRole(UserRole::Admin)`.
- Ajouter un rôle : un cas dans `UserRole` et une migration qui le crée. Exemple : `create_default_roles`.
- Ne pas ajouter de propriété, de colonne ou de relation `role`, `roles`, `permission` ou `permissions` au modèle `User` : le package les utilise.
- Le front ne reçoit de l'utilisateur connecté que les champs de `UserResource`.
- Comptes de développement, créés par `php artisan db:seed` sauf en production : `user@example.com`, `admin@example.com`, et `user1@example.com` à `user10@example.com`, mot de passe `password`.

## Front

```text
resources/js/modules/<module>/
├── Components/<Nom>/<Nom>.vue    affichage
├── Components/<Nom>/<nom>.ts     événements et état du composant
├── Pages/                        pages Inertia
├── Services/                     logique et appels au back
└── Types/                        types du module
```

### Le back pilote le front

- Les données arrivent par les props Inertia. Pas d'appel API direct, sauf besoin que les props ne couvrent pas.
- Le titre, le sous-titre et le fil d'Ariane viennent du back : les lire avec `usePageMeta()` (`core/Services/page.service.ts`), sans les écrire en dur ni les déclarer en props. Les layouts les affichent déjà : une page ne contient que son contenu, sans `h1` ni `<Head>`. Exemple : `Pages/Index.vue`.
- Le back calcule les droits et les actions possibles ; le front les affiche. Exemple : `can` et `nextStatuses` dans `TaskResource`, utilisés par `TaskItem.vue`.
- Une information métier n'est définie qu'une fois, dans le back. Le front ne redéclare jamais les valeurs d'un enum PHP et ne compare jamais une valeur en dur (`status === 'done'`). Exemple : `TaskStatus.php` porte les valeurs, libellés, couleurs et transitions, et `TaskResource` les transmet.
- Les types TypeScript décrivent la forme des données reçues, pas la liste des valeurs possibles.
- Un calcul qui dépend d'une règle métier se fait aussi dans le back. Exemple : `remaining`, le nombre de tâches restantes.
- Après une action, le back redirige et Inertia recharge les props. Ne pas recopier ces données dans un store.
- Pas d'état global au niveau d'un module JS : avec le SSR, il serait partagé entre les utilisateurs.

### Style et layouts

- Le layout est choisi selon l'URL, dans `app.ts` : `AuthLayout` (card centrée, sans menu) si un segment du chemin est `auth` (`/auth/login`), `AppLayout` (menu et en-tête) sinon. Une page n'a rien à déclarer. Exemple : <http://localhost:8000/auth/login>.
- `RootLayout` contient ce qui est commun aux deux layouts.
- Les couleurs viennent du logo et sont définies dans `resources/css/app.css` (palette `brand`). Utiliser les couleurs de Nuxt UI (`primary`, `text-muted`, `bg-elevated`…), jamais une valeur en dur.
- Le bleu pâle du logo est réservé aux fonds : il est trop clair pour du texte.
- Le thème est clair uniquement : ne pas écrire de variante `dark:`.

### Composants

- Un fichier `.vue` ne contient que de l'affichage. Les événements vont dans le `.ts` voisin (`useTaskItem`), la logique dans un service.
- Pas de type déclaré dans un `.vue` : les types, props comprises, vont dans `Types/`.
- Découper un composant qui dépasse 100 lignes.
- Extraire un élément d'interface utilisé au moins deux fois.
- Utiliser Nuxt UI en priorité. Ses composants (`UButton`, `UCard`…) sont importés automatiquement.
- Icônes : écrire le nom Lucide complet (`i-lucide-house`), dans le back comme dans le front. Le build n'embarque que les noms trouvés dans le code : ne pas les assembler ni les lire en base.
- Ne jamais écrire une URL en dur : importer l'action générée par Wayfinder depuis `@/actions`. Exemple : `Services/task.service.ts`. `core` n'importe que les routes nommées, depuis `@/routes`. Exemple : `session.service.ts`.

## Nommage

| Élément                 | Convention                 | Exemple                           |
| ----------------------- | -------------------------- | --------------------------------- |
| Module back / front     | `PascalCase` / `camelCase` | `Billing` / `billing`             |
| Composant et page Vue   | `PascalCase.vue`           | `TaskItem.vue`                    |
| Logique d'un composant  | `camelCase.ts`, `useXxx`   | `taskItem.ts`, `useTaskItem`      |
| Service, type, test     | suffixe                    | `task.service.ts`, `task.type.ts` |
| Page rendue par Inertia | chemin depuis `js/`        | `modules/_example/Pages/Index`    |

Pas de préfixe `I` sur les interfaces. Le préfixe `_` est réservé au module d'exemple.

## Tests

- Back : tester chaque route (succès, validation, droits) et chaque règle métier. Se connecter avec `$this->actingAs(User::factory()->create())` pour ouvrir une page.
- Front : tester les services. Placer le test à côté du fichier : `task.service.test.ts`.
- E2E : à ajouter avec Playwright au premier parcours sensible (connexion, paiement…). Pas encore installé.

## Commandes

`make` liste toutes les commandes. Sans `make`, lancer la commande complète.

| Action               | Raccourci          | Commande complète                                                                     |
| -------------------- | ------------------ | ------------------------------------------------------------------------------------- |
| Démarrer             | `make up`          | `docker compose up -d`                                                                |
| Vérifier le back     | `make check-back`  | `docker compose exec php composer test`                                               |
| Vérifier le front    | `make check-front` | `docker compose exec node npm run check` (puis `types:check`, `test`)                 |
| Corriger le format   | `make fix`         | `docker compose exec php composer lint`, `docker compose exec node npm run check:fix` |
| Régénérer les routes | `make routes`      | `docker compose exec php php artisan wayfinder:generate --with-form`                  |
| Créer un admin       | `make admin`       | `docker compose exec php php artisan user:create-admin`                               |

Avant de terminer une tâche, les vérifications back et front doivent passer. La CI lance les mêmes avec `composer ci:check`, et les migrations sur MySQL.

Des hooks Git vérifient le format avant un commit et tout le reste avant un push. S'ils refusent, corriger la cause : ne pas utiliser `--no-verify` sans l'accord de l'utilisateur.

## Créer un module

1. Back : migration, modèle, factory, service, puis requests, resource, controller, routes et fil d'Ariane.
2. Tests Pest.
3. Front : types, service et son test, composants, page.
4. Lancer toutes les vérifications.
