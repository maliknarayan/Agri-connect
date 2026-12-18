<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import { CircleAlert, Search, UserCheck, UserX, Users, X } from '@lucide/vue'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Skeleton from 'primevue/skeleton'
import AppPagination from '@/components/common/AppPagination.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import { getRoles, listUsers, updateUserStatus } from '@/services/admin.service'
import { useAuthStore } from '@/stores/auth'
import { getApiError } from '@/utils/errors'
import { formatDate, initials, roleLabel } from '@/utils/format'

const PER_PAGE = 10
const STATUS_OPTIONS = [
  { label: 'Active', value: 'active' },
  { label: 'Inactive', value: 'inactive' },
]

const auth = useAuthStore()
const toast = useToast()
const confirm = useConfirm()

const roles = ref([])
const searchInput = ref('')
const filters = reactive({ search: '', role: null, status: null })

const users = ref([])
const meta = ref(null)
const loading = ref(true)
const error = ref('')
const actionId = ref(null)

const roleOptions = computed(() =>
  roles.value.map((role) => ({ label: role.display_name || roleLabel(role.name), value: role.name })),
)

const hasActiveFilters = computed(() => Boolean(filters.search || filters.role || filters.status))

function displayRole(user, role) {
  return role.display_name || roleLabel(role.name)
}

async function fetchRoles() {
  try {
    const { data } = await getRoles()
    roles.value = data.data ?? []
  } catch {
    // The role filter simply stays empty if roles can't be loaded; the table still works.
    roles.value = []
  }
}

async function fetchUsers(targetPage = 1) {
  loading.value = true
  error.value = ''
  try {
    const params = { page: targetPage, per_page: PER_PAGE }
    if (filters.search) params.search = filters.search
    if (filters.role) params.role = filters.role
    if (filters.status) params.status = filters.status
    const { data } = await listUsers(params)
    users.value = data.data ?? []
    meta.value = data.meta ?? null
  } catch (requestError) {
    error.value = getApiError(requestError, 'Unable to load users right now. Please try again.').message
    users.value = []
    meta.value = null
  } finally {
    loading.value = false
  }
}

function applySearch() {
  filters.search = searchInput.value.trim()
  fetchUsers(1)
}

function onRoleChange(value) {
  filters.role = value ?? null
  fetchUsers(1)
}

function onStatusChange(value) {
  filters.status = value ?? null
  fetchUsers(1)
}

function clearFilters() {
  searchInput.value = ''
  filters.search = ''
  filters.role = null
  filters.status = null
  fetchUsers(1)
}

function changePage(nextPage) {
  fetchUsers(nextPage)
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function confirmStatusChange(user) {
  const nextActive = !user.is_active
  if (!nextActive && user.id === auth.user?.id) return

  confirm.require({
    header: nextActive ? 'Activate user account' : 'Deactivate user account',
    message: nextActive
      ? `Reactivate ${user.name}? They will be able to sign in again with their existing password.`
      : `Deactivate ${user.name}? They will be signed out on all devices immediately and won't be able to sign in again until reactivated.`,
    acceptProps: {
      label: nextActive ? 'Activate account' : 'Deactivate account',
      severity: nextActive ? 'success' : 'danger',
    },
    rejectProps: { label: 'Cancel', severity: 'secondary', outlined: true },
    accept: () => performStatusChange(user, nextActive),
  })
}

async function performStatusChange(user, nextActive) {
  actionId.value = user.id
  try {
    const { data } = await updateUserStatus(user.id, nextActive)
    const index = users.value.findIndex((item) => item.id === user.id)
    if (index !== -1) {
      users.value[index] = { ...users.value[index], ...data.data }
    }
    toast.add({
      severity: 'success',
      summary: nextActive ? 'Account activated' : 'Account deactivated',
      detail: data.message ?? (nextActive ? 'The user can sign in again.' : 'The user has been signed out.'),
      life: 3500,
    })
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to update this account right now. Please try again.')
    toast.add({
      severity: 'error',
      summary: 'Could not update account',
      detail: apiError.message,
      life: 4500,
    })
    if (apiError.status === 404 || apiError.status === 403) {
      await fetchUsers(meta.value?.current_page ?? 1)
    }
  } finally {
    actionId.value = null
  }
}

onMounted(() => {
  fetchUsers(1)
  fetchRoles()
})
</script>

<template>
  <div class="space-y-5">
    <!-- Filters -->
    <form class="surface-card p-4 sm:p-5" @submit.prevent="applySearch">
      <div class="grid gap-3 md:grid-cols-[minmax(0,1.5fr)_minmax(0,0.9fr)_minmax(0,0.9fr)_auto] md:items-end">
        <div>
          <label for="users-search" class="field-label">Search</label>
          <div class="relative">
            <Search :size="16" class="pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-muted" aria-hidden="true" />
            <InputText
              id="users-search"
              v-model="searchInput"
              type="search"
              placeholder="Name, email or mobile number"
              class="pl-9"
            />
          </div>
        </div>

        <div>
          <label for="users-role" class="field-label">Role</label>
          <Select
            input-id="users-role"
            :model-value="filters.role"
            :options="roleOptions"
            option-label="label"
            option-value="value"
            placeholder="All roles"
            show-clear
            :disabled="roleOptions.length === 0"
            @update:model-value="onRoleChange"
          />
        </div>

        <div>
          <label for="users-status" class="field-label">Status</label>
          <Select
            input-id="users-status"
            :model-value="filters.status"
            :options="STATUS_OPTIONS"
            option-label="label"
            option-value="value"
            placeholder="All statuses"
            show-clear
            @update:model-value="onStatusChange"
          />
        </div>

        <div class="flex gap-2">
          <Button type="submit" class="flex-1 md:flex-none">
            <Search :size="15" aria-hidden="true" />
            Search
          </Button>
          <Button
            v-if="hasActiveFilters"
            type="button"
            severity="secondary"
            text
            aria-label="Clear filters"
            @click="clearFilters"
          >
            <X :size="16" aria-hidden="true" />
            <span class="hidden sm:inline">Clear</span>
          </Button>
        </div>
      </div>
    </form>

    <!-- Loading -->
    <div v-if="loading" class="table-shell p-5" role="status" aria-live="polite">
      <div class="space-y-3">
        <Skeleton width="30%" height="0.9rem" />
        <Skeleton v-for="n in 6" :key="n" width="100%" height="3rem" border-radius="0.75rem" />
      </div>
      <p class="sr-only">Loading users…</p>
    </div>

    <!-- Error -->
    <div v-else-if="error" class="surface-card">
      <ErrorState title="We couldn't load users" :message="error" @retry="fetchUsers(meta?.current_page ?? 1)" />
    </div>

    <!-- Empty -->
    <div v-else-if="users.length === 0" class="surface-card">
      <EmptyState
        :icon="Users"
        :title="hasActiveFilters ? 'No users match your filters' : 'No users found'"
        :description="
          hasActiveFilters
            ? 'Try a different search term, role or status — or clear the filters to see every account.'
            : 'Accounts will appear here as farmers, buyers and equipment owners register.'
        "
      >
        <Button v-if="hasActiveFilters" severity="secondary" outlined @click="clearFilters">
          <X :size="15" aria-hidden="true" />
          Clear filters
        </Button>
      </EmptyState>
    </div>

    <!-- Table -->
    <div v-else class="table-shell">
      <div class="overflow-x-auto">
        <table class="data-table min-w-[52rem]">
          <thead>
            <tr>
              <th scope="col">User</th>
              <th scope="col">Mobile</th>
              <th scope="col">Roles</th>
              <th scope="col">Status</th>
              <th scope="col">Joined</th>
              <th scope="col" class="text-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="user in users" :key="user.id">
              <td>
                <div class="flex items-center gap-3">
                  <span class="grid h-10 w-10 shrink-0 place-items-center overflow-hidden rounded-full bg-brand-100 text-xs font-bold text-brand-800">
                    <img v-if="user.avatar_url" :src="user.avatar_url" :alt="user.name" class="h-full w-full object-cover" />
                    <template v-else>{{ initials(user.name) }}</template>
                  </span>
                  <div class="min-w-0">
                    <p class="flex items-center gap-1.5 whitespace-nowrap font-semibold text-ink">
                      {{ user.name }}
                      <span
                        v-if="user.id === auth.user?.id"
                        class="rounded-full bg-harvest-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-harvest-700 ring-1 ring-inset ring-harvest-100"
                      >
                        You
                      </span>
                    </p>
                    <p class="text-xs text-muted">{{ user.email }}</p>
                  </div>
                </div>
              </td>
              <td class="whitespace-nowrap text-muted">+91 {{ user.mobile_number }}</td>
              <td>
                <div class="flex flex-wrap gap-1">
                  <span
                    v-for="role in user.roles ?? []"
                    :key="role.name"
                    class="rounded-full bg-sand px-2.5 py-0.5 text-[11px] font-semibold text-brand-800"
                  >
                    {{ displayRole(user, role) }}
                  </span>
                  <span v-if="!(user.roles ?? []).length" class="text-xs text-muted">No roles</span>
                </div>
              </td>
              <td>
                <StatusBadge :status="user.is_active ? 'active' : 'inactive'" :label="user.is_active ? 'Active' : 'Inactive'" />
              </td>
              <td class="whitespace-nowrap text-muted">{{ formatDate(user.created_at) }}</td>
              <td class="text-right">
                <Button
                  v-if="user.is_active"
                  size="small"
                  severity="danger"
                  outlined
                  :loading="actionId === user.id"
                  :disabled="actionId === user.id || user.id === auth.user?.id"
                  :title="user.id === auth.user?.id ? 'You cannot deactivate your own account' : undefined"
                  @click="confirmStatusChange(user)"
                >
                  <UserX v-if="actionId !== user.id" :size="14" aria-hidden="true" />
                  Deactivate
                </Button>
                <Button
                  v-else
                  size="small"
                  severity="success"
                  outlined
                  :loading="actionId === user.id"
                  :disabled="actionId === user.id"
                  @click="confirmStatusChange(user)"
                >
                  <UserCheck v-if="actionId !== user.id" :size="14" aria-hidden="true" />
                  Activate
                </Button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <AppPagination :meta="meta" unit="users" @change="changePage" />
    </div>

    <p class="flex items-start gap-2 text-xs leading-relaxed text-muted">
      <CircleAlert :size="14" class="mt-0.5 shrink-0" aria-hidden="true" />
      Deactivating an account signs the user out everywhere immediately. You cannot deactivate your own account.
    </p>
  </div>
</template>
