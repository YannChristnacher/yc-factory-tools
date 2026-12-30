<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { fr } from '@nuxt/ui/locale';
import { usePageMeta } from '@/modules/core/Services/page.service';

const { title } = usePageMeta();
</script>

<template>
    <Head :title="title" />
    <UApp :locale="fr">
        <slot />
    </UApp>
</template>
