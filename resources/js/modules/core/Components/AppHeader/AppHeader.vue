<script setup lang="ts">
import { usePageMeta } from '@/modules/core/Services/page.service';

const { title, subtitle, breadcrumbs, hasBreadcrumbs } = usePageMeta();
</script>

<template>
    <header class="mb-8">
        <UBreadcrumb v-if="hasBreadcrumbs" :items="breadcrumbs" class="mb-3" />
        <h1 class="text-2xl font-semibold text-highlighted">{{ title }}</h1>
        <p v-if="subtitle" class="mt-1 text-muted">{{ subtitle }}</p>
    </header>
</template>
