<script setup lang="ts">
import AppAlert from '@/modules/core/Components/AppAlert/AppAlert.vue';
import { usePageMeta } from '@/modules/core/Services/page.service';

const { title, subtitle } = usePageMeta();
</script>

<template>
    <!-- A minimum height, not a fixed one: a tall card must stay reachable by scrolling. -->
    <main
        class="flex min-h-dvh items-center justify-center bg-elevated px-4 py-8"
    >
        <UCard class="w-full max-w-md">
            <div class="mb-6 text-center">
                <img src="/imgs/logo.svg" alt="" class="mx-auto mb-4 size-16" />
                <h1 class="text-xl font-semibold text-highlighted">
                    {{ title }}
                </h1>
                <p v-if="subtitle" class="mt-1 text-sm text-muted">
                    {{ subtitle }}
                </p>
            </div>
            <AppAlert />
            <slot />
        </UCard>
    </main>
</template>
