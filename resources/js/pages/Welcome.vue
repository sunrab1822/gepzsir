<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Gépzsír" />

    <div class="flex min-h-screen items-center justify-center bg-background p-6 text-foreground">
        <main class="w-full max-w-md rounded-2xl border bg-card p-8 text-center shadow-sm">
            <div class="mx-auto mb-6 flex size-24 items-center justify-center">
                <AppLogoIcon class="size-24 rounded-2xl" />
            </div>

            <h1 class="text-3xl font-bold">Gépzsír</h1>
            <p class="mt-3 text-sm text-muted-foreground">Karbantartási és ütemezési rendszer</p>

            <div class="mt-8 flex flex-col gap-3">
                <Link
                    v-if="$page.props.auth.user"
                    :href="route('dashboard')"
                    class="inline-flex items-center justify-center rounded-md bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                >
                    Vezérlőpult
                </Link>
                <template v-else>
                    <Link
                        :href="route('login')"
                        class="inline-flex items-center justify-center rounded-md bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                    >
                        Bejelentkezés
                    </Link>
                    <Link
                        :href="route('register')"
                        class="inline-flex items-center justify-center rounded-md border border-input bg-background px-5 py-2.5 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground"
                    >
                        Regisztráció
                    </Link>
                </template>
            </div>
        </main>
    </div>
</template>
