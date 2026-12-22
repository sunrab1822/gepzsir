<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2, X } from 'lucide-vue-next';
import { ref } from 'vue';

interface User {
    id: number;
    name: string;
    email: string;
    employee_id: number | null;
    employee: { id: number; name: string } | null;
    roles: { id: number; name: string }[];
}

const props = defineProps<{
    users: User[];
    roles: { id: number; name: string }[];
    employees: { id: number; name: string }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Felhasználók', href: '/admin/users' }];

const roleLabels: Record<string, string> = {
    admin: 'Adminisztrátor',
    'karbantartas-vezeto': 'Karbantartás-vezető',
    karbantarto: 'Karbantartó',
};

function roleLabel(name: string): string {
    return roleLabels[name] ?? name;
}

const showForm = ref(false);
const editingUser = ref<User | null>(null);

const form = useForm({
    name: '',
    email: '',
    password: '',
    role: 'karbantarto',
    employee_id: null as number | null,
});

function startCreate() {
    editingUser.value = null;
    form.reset();
    form.role = 'karbantarto';
    showForm.value = true;
}

function startEdit(user: User) {
    editingUser.value = user;
    form.name = user.name;
    form.email = user.email;
    form.password = '';
    form.role = user.roles[0]?.name ?? 'karbantarto';
    form.employee_id = user.employee_id;
    showForm.value = true;
}

function submit() {
    if (editingUser.value) {
        form.put(`/admin/users/${editingUser.value.id}`, {
            preserveScroll: true,
            onSuccess: () => (showForm.value = false),
        });
    } else {
        form.post('/admin/users', {
            preserveScroll: true,
            onSuccess: () => (showForm.value = false),
        });
    }
}

function destroy(user: User) {
    if (confirm(`Biztosan törli a felhasználót: ${user.name}?`)) {
        router.delete(`/admin/users/${user.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Felhasználók" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-bold">Felhasználók</h1>
                <Button @click="startCreate">
                    <Plus class="mr-2 h-4 w-4" />
                    Új felhasználó
                </Button>
            </div>

            <form v-if="showForm" class="grid max-w-4xl grid-cols-1 items-end gap-3 rounded-lg border bg-muted/30 p-4 md:grid-cols-3" @submit.prevent="submit">
                <div>
                    <Label>Név *</Label>
                    <Input v-model="form.name" required class="mt-1" />
                    <InputError :message="form.errors.name" />
                </div>
                <div>
                    <Label>E-mail *</Label>
                    <Input v-model="form.email" type="email" required class="mt-1" />
                    <InputError :message="form.errors.email" />
                </div>
                <div>
                    <Label>Jelszó {{ editingUser ? '(üres = változatlan)' : '*' }}</Label>
                    <Input v-model="form.password" type="password" :required="!editingUser" class="mt-1" />
                    <InputError :message="form.errors.password" />
                </div>
                <div>
                    <Label>Szerepkör *</Label>
                    <select v-model="form.role" required class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                        <option v-for="r in roles" :key="r.id" :value="r.name">{{ roleLabel(r.name) }}</option>
                    </select>
                    <InputError :message="form.errors.role" />
                </div>
                <div>
                    <Label>Kapcsolt alkalmazott</Label>
                    <select v-model="form.employee_id" class="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm">
                        <option :value="null">–</option>
                        <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.name }}</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <Button type="submit" :disabled="form.processing">{{ editingUser ? 'Mentés' : 'Létrehozás' }}</Button>
                    <Button type="button" variant="outline" @click="showForm = false">
                        <X class="mr-1 h-4 w-4" />
                        Mégse
                    </Button>
                </div>
            </form>

            <div class="overflow-x-auto rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">Név</th>
                            <th class="px-4 py-3 font-medium">E-mail</th>
                            <th class="px-4 py-3 font-medium">Szerepkör</th>
                            <th class="px-4 py-3 font-medium">Kapcsolt alkalmazott</th>
                            <th class="px-4 py-3 font-medium text-right">Műveletek</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="user in users" :key="user.id" class="hover:bg-muted/30">
                            <td class="px-4 py-3 font-medium">{{ user.name }}</td>
                            <td class="px-4 py-3">{{ user.email }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded px-1.5 py-0.5 text-xs font-medium" :class="{
                                    'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400': user.roles[0]?.name === 'admin',
                                    'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400': user.roles[0]?.name === 'karbantartas-vezeto',
                                    'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300': user.roles[0]?.name === 'karbantarto',
                                }">
                                    {{ roleLabel(user.roles[0]?.name ?? '') }}
                                </span>
                            </td>
                            <td class="px-4 py-3">{{ user.employee?.name ?? '–' }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="icon" @click="startEdit(user)">
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                    <Button variant="ghost" size="icon" @click="destroy(user)">
                                        <Trash2 class="h-4 w-4 text-destructive" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="rounded-lg border p-4 text-sm text-muted-foreground">
                <h2 class="mb-2 font-semibold text-foreground">Szerepkörök jogosultságai</h2>
                <ul class="list-inside list-disc space-y-1">
                    <li><strong>Adminisztrátor:</strong> minden funkció, beleértve a felhasználókezelést és a kódlisták karbantartását.</li>
                    <li><strong>Karbantartás-vezető:</strong> ütemezés, kiértékelések, raktárkezelés, törzsadatok (gépek, alkatrészek, alkalmazottak, partnerek) karbantartása.</li>
                    <li><strong>Karbantartó:</strong> gépek és alkatrészek megtekintése, karbantartás-elvégzések és eseti javítások rögzítése, számláló-leolvasás.</li>
                </ul>
            </div>
        </div>
    </AppLayout>
</template>
