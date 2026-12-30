<script setup lang="ts">
import { useAlert } from '@/modules/core/Services/alert.service';

const alert = useAlert();
</script>

<template>
    <!-- Always present: a screen reader only announces what changes inside. -->
    <div role="status">
        <UAlert
            v-if="alert"
            :color="alert.color"
            :description="alert.text"
            variant="subtle"
            class="mb-6"
        />
    </div>
</template>
