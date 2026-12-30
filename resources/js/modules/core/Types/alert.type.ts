import type { AlertProps } from '@nuxt/ui';

/** Mirrors App\Modules\Core\Services\AlertService. */
export interface Alert {
    color: AlertProps['color'];
    text: string;
}
