import { computed } from 'vue';
import type { DataTableFooterProps } from '@/modules/core/Types/dataTable.type';

export const useDataTableFooter = (props: DataTableFooterProps) => {
    const range = computed(() => {
        if (props.total === 0) {
            return '0 résultat';
        }

        const { page, perPage } = props.state;
        const first = (page - 1) * perPage + 1;
        const last = Math.min(page * perPage, props.total);

        return `${first} à ${last} sur ${props.total}`;
    });

    const perPageItems = computed(() =>
        props.perPageOptions.map((value) => ({
            value,
            label: `${value} par page`,
        })),
    );

    return { range, perPageItems };
};
