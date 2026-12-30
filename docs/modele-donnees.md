# Modèle de données

À mettre à jour avec chaque migration qui ajoute une table métier ou une relation.

## MCD

Les rectangles sont les entités, les losanges les associations. Les cardinalités se lisent du côté de l'entité : « un utilisateur possède un et un seul rôle ; un rôle est possédé par zéro à plusieurs utilisateurs ».

```mermaid
flowchart LR
    U["<b>UTILISATEUR</b><br/>identifiant<br/>prénom<br/>nom<br/>email<br/>mot de passe<br/>dernière connexion"]
    R["<b>RÔLE</b><br/>identifiant<br/>nom"]
    T["<b>TÂCHE</b> (exemple)<br/>identifiant<br/>titre<br/>statut"]
    L["<b>LIEN DE MOT DE PASSE PERDU</b><br/>jeton<br/>date de création"]
    P{posséder}
    A{appartenir}
    D{demander}

    U ---|1,1| P
    P ---|0,n| R
    U ---|0,n| A
    A ---|0,1| T
    U ---|0,1| D
    D ---|1,1| L
```

- **Rôle** : la base autorise zéro ou plusieurs rôles par utilisateur. C'est `UserService` qui garantit qu'il y en a un seul.
- **Tâche** : une tâche sans propriétaire est publique, visible et modifiable par tous les utilisateurs connectés. L'entité sert d'exemple et n'a pas de page en production.
- **Lien de mot de passe perdu** : un seul lien en attente par utilisateur, valable 60 minutes.

## Tables métier

```mermaid
erDiagram
    users ||--o{ model_has_roles : "model_id (sans clé étrangère)"
    roles ||--o{ model_has_roles : "role_id"
    users |o--o{ example_tasks : "user_id"
    users ||--o| password_reset_tokens : "email (sans clé étrangère)"

    users {
        bigint id PK
        string first_name
        string last_name
        string email UK "en minuscules"
        timestamp email_verified_at "null, inutilisé"
        string password "haché"
        string remember_token "null"
        timestamp last_login_at "null = jamais connecté"
        timestamp created_at
        timestamp updated_at
    }
    roles {
        bigint id PK
        string name UK "user, admin ; unique avec guard_name"
        string guard_name UK "web"
        timestamp created_at
        timestamp updated_at
    }
    model_has_roles {
        bigint role_id PK, FK
        bigint model_id PK "id de l'utilisateur"
        string model_type PK "classe User"
    }
    example_tasks {
        bigint id PK
        bigint user_id FK "null = publique"
        string title
        string status "todo, in_progress, done"
        timestamp created_at
        timestamp updated_at
    }
    password_reset_tokens {
        string email PK
        string token "haché"
        timestamp created_at
    }
```

### Ce que le schéma ne montre pas

- Les valeurs de `roles.name` et de `example_tasks.status` viennent des enums `UserRole` et `TaskStatus`. La base accepte n'importe quel texte.
- `model_type` contient le nom complet de la classe `User` : la déplacer ou la renommer demande une migration des données.
- L'unicité de l'email est garantie par la base. Le modèle `User` le met en minuscules à chaque écriture.

### Suppression d'un utilisateur

Elle est définitive et passe par `UserService::delete()`.

| Données                      | Supprimées par                                       |
| ---------------------------- | ---------------------------------------------------- |
| Ses tâches                   | la base (`cascadeOnDelete`)                          |
| Son rôle (`model_has_roles`) | le package Spatie, quand le modèle est supprimé      |
| Son lien de mot de passe     | `UserService`, car la table n'a pas de clé étrangère |

Une suppression en SQL ou avec `User::query()->delete()` laisserait donc des lignes orphelines.

## Tables techniques

| Tables                                                         | État                                                                     |
| -------------------------------------------------------------- | ------------------------------------------------------------------------ |
| `permissions`, `model_has_permissions`, `role_has_permissions` | Créées par Spatie, vides : le projet n'utilise que les rôles             |
| `sessions`, `cache`, `cache_locks`, `jobs`                     | Inutilisées avec la configuration de `.env.example` : Redis les remplace |
| `failed_jobs`, `job_batches`                                   | Utilisées par la file, même avec Redis                                   |
| `migrations`                                                   | Migrations déjà exécutées                                                |

## Consulter la base

```bash
docker compose exec php php artisan db:show --counts
docker compose exec php php artisan db:table users
docker compose exec php php artisan migrate:status
```
