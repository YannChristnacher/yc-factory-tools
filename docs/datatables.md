# Tableaux (datatables)

Le tableau commun de `Core` gère la recherche, les filtres, le tri et la pagination. Le back fait tout le calcul ; le front affiche les lignes reçues et demande un nouvel état.

Exemple réel : `UserListService` et `UserTable.vue`, sur `/administration/users`.

## Fonctionnement

```mermaid
sequenceDiagram
    participant U as Utilisateur
    participant D as DataTable.vue
    participant S as useDataTableState
    participant B as DataTableService

    U->>D: clique sur l'en-tête « Nom »
    D->>S: toggleSort('name')
    S->>B: GET ?sort=name&direction=asc&page=1…
    B->>B: valide l'URL, puis recherche, filtre, compte, trie, pagine
    B-->>D: rows, state, total…
    D-->>U: nouvelles lignes
```

L'état vit dans l'URL : la page peut être rechargée ou partagée. Chaque changement remplace l'entrée de l'historique : le bouton « Précédent » quitte le tableau au lieu d'annuler un tri.

### Paramètres de l'URL

| Paramètre        | Valeurs acceptées                  | Sinon                                       |
| ---------------- | ---------------------------------- | ------------------------------------------- |
| `search`         | Texte, coupé à 255 caractères      | Pas de recherche                            |
| `sort`           | Une clé de `sortable`              | `defaultSort`                               |
| `direction`      | `asc`, `desc`                      | `defaultDirection`                          |
| `page`           | À partir de 1                      | 1, ou la dernière page si elle est dépassée |
| `per_page`       | 10, 25, 50                         | 10                                          |
| `filters[<nom>]` | Une valeur des `options` du filtre | Filtre ignoré                               |

Une URL incorrecte ne provoque donc jamais d'erreur, et aucun nom de colonne ne vient de l'URL.

### Comportements à connaître

- **Recherche** : chaque mot doit se trouver dans au moins une des colonnes. « jean dupont » trouve donc un prénom et un nom rangés dans deux colonnes. `%` et `_` sont cherchés tels quels.
- **Saisie** : la recherche part 300 ms après la dernière frappe.
- **Page** : changer la recherche, un filtre, le tri ou la taille ramène à la page 1.
- **Tri** : l'identifiant est toujours ajouté en dernier critère. Sans lui, des lignes de même valeur pourraient apparaître sur deux pages.

## Ajouter un tableau

Exemple fictif : une liste de factures dans un module `Billing`.

### 1. Resource d'une ligne

Elle contient tout ce que la ligne affiche, droits compris. `id` est obligatoire.

```php
/** @mixin Invoice */
class InvoiceRowResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'customer' => $this->customer->name,
            'status' => ['label' => $this->status->label(), 'color' => $this->status->color()],
            'created_at' => $this->created_at?->toJSON(),
        ];
    }
}
```

### 2. Service

```php
class InvoiceListService
{
    public function __construct(private readonly DataTableService $tables) {}

    /**
     * @return array<string, mixed>
     */
    public function list(Request $request): array
    {
        return $this->tables->paginate(
            Invoice::query()->with('customer'),
            $this->table(),
            $request,
            InvoiceRowResource::class,
        );
    }

    private function table(): DataTableDto
    {
        return new DataTableDto(
            searchable: ['number'],
            sortable: [
                // Name in the URL => columns of the table.
                'number' => ['number'],
                'created_at' => ['created_at'],
            ],
            defaultSort: 'created_at',
            defaultDirection: 'desc',
            filters: [
                'status' => new DataTableFilterDto(
                    label: 'Statut',
                    options: InvoiceStatus::options(),
                    apply: fn (Builder $query, string $status) => $query->where('status', $status),
                ),
            ],
        );
    }
}
```

La requête passée à `paginate()` peut déjà être restreinte, par exemple aux factures de l'utilisateur connecté.

### 3. Controller

```php
public function index(Request $request): Response
{
    return $this->renderPage(new PageDto(
        component: 'modules/billing/Pages/Invoices/Index',
        title: 'Factures',
        props: ['invoices' => $this->list->list($request)],
    ));
}
```

### 4. Types et colonnes

```ts
// Types/invoice.type.ts
export interface InvoiceRow {
    id: number;
    number: string;
    customer: string;
    status: { label: string; color: BadgeProps['color'] };
    created_at: string | null;
}

export interface InvoiceTableProps {
    invoices: DataTable<InvoiceRow>;
}
```

```ts
// Components/InvoiceTable/invoiceTable.ts
const columns: DataTableColumn[] = [
    { key: 'number', label: 'Numéro' },
    { key: 'customer', label: 'Client' },
    { key: 'status', label: 'Statut' },
    { key: 'created_at', label: 'Créée le' },
];
```

La `key` sert trois fois : champ de la ligne, nom du slot de la cellule et clé de `sortable`. L'en-tête devient cliquable dès que la clé est dans `sortable`.

### 5. Composant

```vue
<DataTable :table="invoices" :columns="columns" empty="Aucune facture trouvée.">
    <template #status="{ row }">
        <UBadge :color="row.status.color" :label="row.status.label" variant="subtle" />
    </template>
    <template #created_at="{ row }">
        {{ createdAt(row.created_at) }}
    </template>
</DataTable>
```

Sans slot, la cellule affiche la valeur brute. Le slot `toolbar` reçoit les boutons placés à droite de la recherche. Pour des boutons par ligne, ajouter une colonne `actions` et son slot, comme dans `UserTable.vue`.

La recherche, les listes de filtres et la pagination s'affichent sans code supplémentaire.

### 6. Tests

`DataTableServiceTest` couvre déjà le mécanisme commun. Tester ce qui est propre au tableau : colonnes de recherche, tris, filtres, champs envoyés et droits. Exemple : `UserListTest`.

## Limites actuelles

- **Un seul tableau par page** : deux tableaux se partageraient les mêmes paramètres d'URL.
- **Les autres paramètres de l'URL sont perdus** au premier changement d'état du tableau.
- **Recherche et tri sur les colonnes de la table principale.** Une relation se filtre avec `whereHas()`, comme le rôle des utilisateurs, mais ne se trie pas directement.
- **Un filtre est une liste à choix unique** : ni dates, ni choix multiple.
- **La recherche `like '%mot%'` n'utilise pas d'index** : à revoir pour une très grande table.

## Où est le code

| Fichier                                                   | Rôle                                        |
| --------------------------------------------------------- | ------------------------------------------- |
| `app/Modules/Core/Services/DataTableService.php`          | Lit l'URL et construit la requête           |
| `app/Modules/Core/Dtos/DataTableDto.php`                  | Ce qui est recherchable, triable, filtrable |
| `app/Modules/Core/Dtos/DataTableFilterDto.php`            | Un filtre                                   |
| `resources/js/modules/core/Services/dataTable.service.ts` | État du tableau et appels au back           |
| `resources/js/modules/core/Components/DataTable*`         | Affichage : tableau, barre d'outils, pied   |
| `resources/js/modules/core/Types/dataTable.type.ts`       | Forme des données échangées                 |
