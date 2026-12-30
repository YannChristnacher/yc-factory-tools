# Parcours d'une requête

Il n'y a pas d'API : le front est une page Vue dont les données (props) sont préparées par le controller. Inertia fait le lien et évite de recharger la page entière.

## Afficher une page

Exemple : un admin ouvre `/administration/users`.

```mermaid
sequenceDiagram
    participant N as Navigateur
    participant M as Middlewares
    participant C as UserController
    participant S as UserListService
    participant P as PageController

    N->>M: GET /administration/users
    M->>M: connecté ? admin ?
    M->>C: index()
    C->>S: list()
    S-->>C: lignes et état du tableau
    C->>P: renderPage(PageDto)
    P-->>N: composant + props
    N->>N: app.ts choisit le layout et affiche la page
```

1. `RequireLogin` renvoie un visiteur vers la connexion. `RequireAdmin` répond 403 à un non-admin, avant même de chercher les modèles de l'URL : un 404 révélerait lesquels existent.
2. Le controller appelle un service, puis `renderPage()` avec un `PageDto`.
3. `component: 'modules/administration/Pages/Users/Index'` désigne le fichier `resources/js/modules/administration/Pages/Users/Index.vue`.
4. `app.ts` choisit le layout selon l'URL : `AuthLayout` sous `/auth/`, `AppLayout` ailleurs.

### Props reçues par toutes les pages

| Prop        | Contenu                               | Envoyée par             | Lue avec        |
| ----------- | ------------------------------------- | ----------------------- | --------------- |
| `page`      | Titre, sous-titre, fil d'Ariane       | `PageController`        | `usePageMeta()` |
| `menu`      | Items visibles, avec l'item actif     | `HandleInertiaRequests` | `useMenu()`     |
| `name`      | Nom de l'application                  | `HandleInertiaRequests` | `$page.props`   |
| `auth.user` | Utilisateur connecté (`UserResource`) | `ShareUser`             | `$page.props`   |

Le message d'`AlertService` n'est pas une prop : il est envoyé une seule fois (flash) et lu avec `useAlert()`.

## Envoyer un formulaire

Exemple : un admin crée un utilisateur.

```mermaid
sequenceDiagram
    participant V as UserForm.vue
    participant F as user.service.ts
    participant R as StoreUserRequest
    participant C as UserController
    participant S as UserService

    V->>F: createUser(form)
    F->>R: POST (action Wayfinder)
    alt données invalides
        R-->>V: retour au formulaire avec les erreurs
    else données valides
        R->>C: store()
        C->>S: create(CreateUserDto)
        S-->>C: utilisateur
        C-->>V: message + redirection vers la liste
    end
```

- La **FormRequest** vérifie la forme des données, le **service** les règles métier. Les deux signalent une erreur par une `ValidationException`, qui arrive dans `form.errors`.
- Après la redirection, Inertia recharge les props : le front n'a rien à mettre à jour lui-même.
- Si le formulaire est resté ouvert trop longtemps (erreur 419), l'utilisateur revient sur la page avec un message au lieu d'une page d'erreur.

## Qui vérifie les droits

| Niveau     | Vérifie                      | Exemple                                         |
| ---------- | ---------------------------- | ----------------------------------------------- |
| Middleware | L'accès à une section        | `RequireLogin`, `RequireAdmin`                  |
| Policy     | L'action sur un objet précis | `UserPolicy::delete()` refuse son propre compte |
| Resource   | Rien : elle informe le front | `can.delete` affiche ou masque le bouton        |

Masquer un bouton ou un item de menu ne protège rien : la route garde ses propres contrôles.
