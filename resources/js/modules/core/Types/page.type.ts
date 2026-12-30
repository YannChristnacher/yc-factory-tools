export interface PageBreadcrumb {
    label: string;
    /** Missing on the current page. */
    to?: string;
}

/** Mirrors the "page" prop sent by App\Modules\Core\Http\Controllers\PageController. */
export interface PageMeta {
    title: string;
    subtitle: string | null;
    breadcrumbs: PageBreadcrumb[];
}
