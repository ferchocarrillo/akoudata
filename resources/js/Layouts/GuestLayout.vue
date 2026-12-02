<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div
        class="flex min-h-screen flex-col items-center bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-950 pt-6 sm:justify-center sm:pt-0">
        <div>
            <Link href="/">
                <img src="/images/akoudata-icon.png" alt="Akoudata Logo"
                    class="h-40 w-auto drop-shadow-[0_0_12px_rgba(255,255,255,0.85)] transition-all duration-300 hover:drop-shadow-[0_0_18px_rgba(255,255,255,1)]" />
            </Link>
        </div>

        <div class="mt-6 w-full overflow-hidden bg-white px-6 py-4 shadow-xl sm:max-w-md sm:rounded-lg">
            <slot />
        </div>
    </div>
</template>