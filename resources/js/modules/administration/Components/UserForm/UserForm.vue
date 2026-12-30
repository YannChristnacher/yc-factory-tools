<script setup lang="ts">
import { useUserForm } from '@/modules/administration/Components/UserForm/userForm';
import type { UserFormProps } from '@/modules/administration/Types/user.type';

const props = defineProps<UserFormProps>();

const { form, onSubmit, cancelUrl } = useUserForm(props);
</script>

<template>
    <UCard class="max-w-2xl">
        <form class="space-y-4" novalidate @submit.prevent="onSubmit">
            <UFormField label="Prénom" :error="form.errors.first_name">
                <UInput
                    v-model="form.first_name"
                    name="first_name"
                    autocomplete="off"
                    class="w-full"
                />
            </UFormField>
            <UFormField label="Nom" :error="form.errors.last_name">
                <UInput
                    v-model="form.last_name"
                    name="last_name"
                    autocomplete="off"
                    class="w-full"
                />
            </UFormField>
            <UFormField label="Adresse email" :error="form.errors.email">
                <UInput
                    v-model="form.email"
                    type="email"
                    name="email"
                    autocomplete="off"
                    class="w-full"
                />
            </UFormField>
            <UFormField label="Rôle" :error="form.errors.role">
                <USelect v-model="form.role" :items="roles" class="w-full" />
            </UFormField>
            <UFormField
                :label="user ? 'Nouveau mot de passe' : 'Mot de passe'"
                :help="user && 'Laisser vide pour ne pas le changer.'"
                :error="form.errors.password"
            >
                <UInput
                    v-model="form.password"
                    type="password"
                    name="password"
                    autocomplete="new-password"
                    class="w-full"
                />
            </UFormField>
            <UFormField label="Confirmation du mot de passe">
                <UInput
                    v-model="form.password_confirmation"
                    type="password"
                    name="password_confirmation"
                    autocomplete="new-password"
                    class="w-full"
                />
            </UFormField>
            <div class="flex gap-2">
                <UButton
                    type="submit"
                    label="Enregistrer"
                    :loading="form.processing"
                />
                <UButton
                    :to="cancelUrl"
                    label="Annuler"
                    color="neutral"
                    variant="ghost"
                />
            </div>
        </form>
    </UCard>
</template>
