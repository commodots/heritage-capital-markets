<script setup>
import { computed, ref } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'

const props = defineProps({
    users: { type: Array, default: () => [] },
    roles: { type: Array, default: () => [] },
    features: { type: Object, default: () => ({}) },
})

const page = usePage()
const initialTab = new URLSearchParams(page.url.split('?')[1] || '').get('tab')
const activeTab = ref(initialTab === 'roles' ? 'roles' : 'users')
const activeRoles = computed(() => props.roles.filter(role => role.is_active))
const editingUser = ref(null)
const editingRole = ref(null)

const userForm = useForm({
    name: '',
    email: '',
    password: '',
    admin_role_id: '',
})

const roleForm = useForm({
    name: '',
    description: '',
    permissions: [],
    is_active: true,
})

function editUser(user) {
    activeTab.value = 'users'
    editingUser.value = user
    userForm.name = user.name
    userForm.email = user.email
    userForm.password = ''
    userForm.admin_role_id = user.admin_role_id || ''
    userForm.clearErrors()
}

function resetUserForm() {
    editingUser.value = null
    userForm.reset()
    userForm.clearErrors()
}

function submitUser() {
    const options = {
        preserveScroll: true,
        onSuccess: resetUserForm,
    }

    if (editingUser.value) {
        userForm.put(`/admin/users/${editingUser.value.id}`, options)
        return
    }

    userForm.post('/admin/users', options)
}

function toggleUser(user) {
    if (user.is_super_admin) return
    router.post(`/admin/users/${user.id}/toggle`, {}, { preserveScroll: true })
}

function editRole(role) {
    activeTab.value = 'roles'
    editingRole.value = role
    roleForm.name = role.name
    roleForm.description = role.description || ''
    roleForm.permissions = [...(role.permissions || [])]
    roleForm.is_active = role.is_active
    roleForm.clearErrors()
}

function resetRoleForm() {
    editingRole.value = null
    roleForm.reset()
    roleForm.clearErrors()
}

function submitRole() {
    const options = {
        preserveScroll: true,
        onSuccess: resetRoleForm,
    }

    if (editingRole.value) {
        roleForm.put(`/admin/user-types/${editingRole.value.id}`, options)
        return
    }

    roleForm.post('/admin/user-types', options)
}
</script>

<template>
    <AdminLayout>
        <div class="border-b border-heritage-border bg-white px-6 py-6 lg:px-8">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-heritage-gold">Access Management</p>
            <h1 class="mt-1 font-display text-3xl text-heritage-navy">Admin Access</h1>
            <p class="mt-1 text-sm text-heritage-muted">Manage administrator accounts, assign user types, and configure permissions in one place.</p>
        </div>

        <div class="space-y-6 p-6 lg:p-8">
            <div class="flex flex-wrap gap-2 border-b border-heritage-border" role="tablist" aria-label="Admin access sections">
                <button
                    id="users-tab"
                    type="button"
                    role="tab"
                    aria-controls="users-panel"
                    :aria-selected="activeTab === 'users'"
                    :class="['border-b-2 px-4 py-3 text-sm font-semibold', activeTab === 'users' ? 'border-heritage-gold text-heritage-navy' : 'border-transparent text-slate-500 hover:text-heritage-navy']"
                    @click="activeTab = 'users'"
                >
                    Administrators
                </button>
                <button
                    id="roles-tab"
                    type="button"
                    role="tab"
                    aria-controls="roles-panel"
                    :aria-selected="activeTab === 'roles'"
                    :class="['border-b-2 px-4 py-3 text-sm font-semibold', activeTab === 'roles' ? 'border-heritage-gold text-heritage-navy' : 'border-transparent text-slate-500 hover:text-heritage-navy']"
                    @click="activeTab = 'roles'"
                >
                    User Types &amp; Permissions
                </button>
            </div>

            <section v-if="activeTab === 'users'" id="users-panel" role="tabpanel" aria-labelledby="users-tab" class="space-y-6">
                <form class="grid gap-4 rounded-xl border border-heritage-border bg-white p-5 md:grid-cols-2 xl:grid-cols-5" @submit.prevent="submitUser">
                    <h2 class="font-semibold text-heritage-navy md:col-span-2 xl:col-span-5">
                        {{ editingUser ? `Edit ${editingUser.name}` : 'Add Administrator' }}
                    </h2>
                    <label class="text-sm font-medium text-heritage-navy">
                        Full name
                        <input v-model="userForm.name" required maxlength="255" class="mt-1 w-full rounded border border-heritage-border px-3 py-2.5 text-sm">
                        <span v-if="userForm.errors.name" class="mt-1 block text-xs text-red-600">{{ userForm.errors.name }}</span>
                    </label>
                    <label class="text-sm font-medium text-heritage-navy">
                        Email
                        <input v-model="userForm.email" required type="email" class="mt-1 w-full rounded border border-heritage-border px-3 py-2.5 text-sm">
                        <span v-if="userForm.errors.email" class="mt-1 block text-xs text-red-600">{{ userForm.errors.email }}</span>
                    </label>
                    <label class="text-sm font-medium text-heritage-navy">
                        {{ editingUser ? 'Reset temporary password (optional)' : 'Temporary password' }}
                        <input v-model="userForm.password" :required="!editingUser" :minlength="10" type="password" autocomplete="new-password" class="mt-1 w-full rounded border border-heritage-border px-3 py-2.5 text-sm">
                        <span v-if="userForm.errors.password" class="mt-1 block text-xs text-red-600">{{ userForm.errors.password }}</span>
                    </label>
                    <label class="text-sm font-medium text-heritage-navy">
                        User type
                        <select v-model="userForm.admin_role_id" required class="mt-1 w-full rounded border border-heritage-border px-3 py-2.5 text-sm">
                            <option value="" disabled>Select a user type</option>
                            <option
                                v-for="role in props.roles.filter(item => !item.is_active && item.id === userForm.admin_role_id)"
                                :key="role.id"
                                :value="role.id"
                                disabled
                            >
                                {{ role.name }} (inactive; select an active type)
                            </option>
                            <option v-for="role in activeRoles" :key="role.id" :value="role.id">{{ role.name }}</option>
                        </select>
                        <span v-if="userForm.errors.admin_role_id" class="mt-1 block text-xs text-red-600">{{ userForm.errors.admin_role_id }}</span>
                    </label>
                    <div class="flex items-end gap-2">
                        <button :disabled="userForm.processing || !activeRoles.length" class="rounded bg-heritage-navy px-4 py-3 text-sm font-semibold text-white hover:bg-heritage-deep disabled:opacity-50">
                            {{ userForm.processing ? 'Saving...' : editingUser ? 'Save Changes' : 'Create Administrator' }}
                        </button>
                        <button v-if="editingUser" type="button" class="rounded border border-heritage-border px-3 py-3 text-sm" @click="resetUserForm">Cancel</button>
                    </div>
                    <p v-if="!activeRoles.length" class="text-xs text-amber-700 md:col-span-2 xl:col-span-5">Create an active user type before adding administrators.</p>
                </form>

                <section class="overflow-hidden rounded-xl border border-heritage-border bg-white">
                    <div class="border-b border-heritage-border px-5 py-4">
                        <h2 class="font-semibold text-heritage-navy">Administrators</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[42rem] text-left">
                            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="px-5 py-3">Name</th>
                                    <th class="px-5 py-3">Email</th>
                                    <th class="px-5 py-3">User type</th>
                                    <th class="px-5 py-3">Status</th>
                                    <th class="px-5 py-3">Created</th>
                                    <th class="px-5 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-heritage-border text-sm">
                                <tr v-for="user in users" :key="user.id">
                                    <td class="px-5 py-4 font-medium text-heritage-navy">
                                        {{ user.name }}
                                        <span v-if="user.is_super_admin" class="ml-1 text-[10px] text-heritage-gold">Super Admin</span>
                                    </td>
                                    <td class="px-5 py-4 text-slate-600">{{ user.email }}</td>
                                    <td class="px-5 py-4 text-slate-600">{{ user.admin_role?.name || 'No user type' }}</td>
                                    <td class="px-5 py-4">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold"
                                            :class="user.is_admin ? 'bg-green-50 text-green-700' : 'bg-slate-100 text-slate-500'">
                                            {{ user.is_admin ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-xs text-slate-500">{{ new Date(user.created_at).toLocaleDateString() }}</td>
                                    <td class="px-5 py-4 text-right">
                                        <div class="flex justify-end gap-2">
                                            <button v-if="!user.is_super_admin" type="button" class="rounded border px-3 py-1.5 text-xs font-semibold" @click="editUser(user)">Edit / Assign type</button>
                                            <button v-if="!user.is_super_admin" type="button"
                                                class="rounded border px-3 py-1.5 text-xs font-semibold"
                                                :class="user.is_admin ? 'border-red-200 text-red-700' : 'border-green-200 text-green-700'"
                                                @click="toggleUser(user)">
                                                {{ user.is_admin ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="!users.length">
                                    <td colspan="6" class="px-5 py-10 text-center text-slate-500">No administrator users found.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </section>

            <section v-else id="roles-panel" role="tabpanel" aria-labelledby="roles-tab" class="space-y-6">
                <form class="space-y-5 rounded-xl border border-heritage-border bg-white p-5" @submit.prevent="submitRole">
                    <h2 class="font-semibold text-heritage-navy">
                        {{ editingRole ? `Edit ${editingRole.name}` : 'Create User Type' }}
                    </h2>
                    <div class="grid gap-4 md:grid-cols-2">
                        <label class="text-sm font-medium text-heritage-navy">
                            Name
                            <input v-model="roleForm.name" required maxlength="100" class="mt-1 w-full rounded border border-heritage-border px-3 py-2.5">
                            <span v-if="roleForm.errors.name" class="mt-1 block text-xs text-red-600">{{ roleForm.errors.name }}</span>
                        </label>
                        <label class="text-sm font-medium text-heritage-navy">
                            Description
                            <input v-model="roleForm.description" class="mt-1 w-full rounded border border-heritage-border px-3 py-2.5">
                            <span v-if="roleForm.errors.description" class="mt-1 block text-xs text-red-600">{{ roleForm.errors.description }}</span>
                        </label>
                    </div>

                    <fieldset>
                        <legend class="mb-3 text-sm font-semibold text-heritage-navy">Module access</legend>
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            <label v-for="(label, feature) in props.features" :key="feature"
                                class="flex items-center gap-2 rounded border border-heritage-border px-3 py-2 text-sm text-slate-700">
                                <input v-model="roleForm.permissions" type="checkbox" :value="feature"
                                    class="rounded border-slate-300 text-heritage-gold">
                                {{ label }}
                            </label>
                        </div>
                        <span v-if="roleForm.errors.permissions" class="mt-2 block text-xs text-red-600">{{ roleForm.errors.permissions }}</span>
                    </fieldset>

                    <label v-if="editingRole" class="flex items-center gap-2 text-sm text-heritage-navy">
                        <input v-model="roleForm.is_active" type="checkbox" class="rounded border-slate-300 text-heritage-gold">
                        Active user type
                    </label>

                    <div class="flex gap-2">
                        <button :disabled="roleForm.processing" class="rounded bg-heritage-navy px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50">
                            {{ roleForm.processing ? 'Saving...' : editingRole ? 'Save Changes' : 'Create User Type' }}
                        </button>
                        <button v-if="editingRole" type="button" class="rounded border border-heritage-border px-4 py-2.5 text-sm" @click="resetRoleForm">
                            Cancel
                        </button>
                    </div>
                </form>

                <section class="overflow-hidden rounded-xl border border-heritage-border bg-white">
                    <div class="border-b border-heritage-border px-5 py-4">
                        <h2 class="font-semibold text-heritage-navy">Existing User Types</h2>
                    </div>
                    <div class="divide-y divide-heritage-border">
                        <article v-for="role in props.roles" :key="role.id" class="flex flex-col gap-4 p-5 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-semibold text-heritage-navy">{{ role.name }}</h3>
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                        :class="role.is_active ? 'bg-green-50 text-green-700' : 'bg-slate-100 text-slate-500'">
                                        {{ role.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                    <span class="text-xs text-slate-500">{{ role.users_count }} administrator(s)</span>
                                </div>
                                <p v-if="role.description" class="mt-1 text-sm text-slate-600">{{ role.description }}</p>
                                <p class="mt-2 text-xs text-slate-500">
                                    {{ (role.permissions || []).map(feature => props.features[feature]).filter(Boolean).join(', ') || 'No modules assigned' }}
                                </p>
                            </div>
                            <button type="button" class="rounded border border-heritage-border px-3 py-2 text-xs font-semibold text-heritage-navy" @click="editRole(role)">
                                Edit
                            </button>
                        </article>
                        <p v-if="!props.roles.length" class="p-8 text-center text-sm text-slate-500">No user types yet.</p>
                    </div>
                </section>
            </section>
        </div>
    </AdminLayout>
</template>
