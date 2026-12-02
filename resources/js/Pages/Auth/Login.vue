<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>

        <Head title="Log in" />

        <!-- <div class="mb-6 flex justify-center">
            <img src="/images/akoudata-icon.png" alt="Akoudata Logo" class="h-16 w-auto" />
        </div> -->

        <div v-if="status" class="mb-4 text-sm font-medium text-green-600">
            {{ status }}
        </div>

        <form @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="Email" />

                <TextInput id="email" type="email" class="mt-1 block w-full" v-model="form.email" required autofocus
                    autocomplete="username" />

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div class="mt-4">
                <InputLabel for="password" value="Password" />

                <TextInput id="password" type="password" class="mt-1 block w-full" v-model="form.password" required
                    autocomplete="current-password" />

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div class="mt-4 block">
                <label class="flex items-center">
                    <Checkbox name="remember" v-model:checked="form.remember" />
                    <span class="ms-2 text-sm text-gray-600">Remember me</span>
                </label>
            </div>

            <div class="mt-4 flex items-center justify-end">
                <Link v-if="canResetPassword" :href="route('password.request')"
                    class="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    Forgot your password?
                </Link>

                <PrimaryButton class="ms-4" :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                    Log in
                </PrimaryButton>
            </div>
        </form>

        <div class="mt-6 border-t border-gray-200 pt-4 text-center text-xs text-gray-500">
            <p class="mb-1.5">
                Al iniciar sesión, aceptas nuestros documentos legales:
            </p>
            <div class="flex flex-wrap items-center justify-center gap-x-2 gap-y-1">
                <a href="/legal/politica-privacidad.pdf" target="_blank" rel="noopener noreferrer"
                    class="font-medium text-indigo-600 underline hover:text-indigo-800">
                    Política de Tratamiento de Datos
                </a>
                <span class="text-gray-400">·</span>
                <a href="/legal/terminos-condiciones.pdf" target="_blank" rel="noopener noreferrer"
                    class="font-medium text-indigo-600 underline hover:text-indigo-800">
                    Términos y Condiciones
                </a>
            </div>
        </div>
    </GuestLayout>
</template>