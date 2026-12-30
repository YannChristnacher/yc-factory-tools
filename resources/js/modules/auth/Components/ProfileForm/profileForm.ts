import { useForm } from '@inertiajs/vue3';
import { updateProfile } from '@/modules/auth/Services/profile.service';
import type { Profile, ProfileProps } from '@/modules/auth/Types/profile.type';

export const useProfileForm = ({ profile }: ProfileProps) => {
    const form = useForm<Profile>({ ...profile });

    const onSubmit = () => updateProfile(form);

    return { form, onSubmit };
};
