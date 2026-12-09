<script setup lang="ts">
import { onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { Plus, FolderKanban, Pencil, Trash2, X } from 'lucide-vue-next'
import AppLayout from '@/components/layout/AppLayout.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseSelect from '@/components/ui/BaseSelect.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseTable, { type TableColumn } from '@/components/ui/BaseTable.vue'
import api, { extractApiError } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import type { PaginatedResponse, Project, ProjectStatus } from '@/types'

const authStore = useAuthStore()
const uiStore = useUiStore()

const projects = ref<Project[]>([])
const loading = ref(true)
const search = ref('')
const statusFilter = ref<ProjectStatus | ''>('')
const pagination = reactive({
  currentPage: 1,
  lastPage: 1,
  total: 0,
})

const modalOpen = ref(false)
const saving = ref(false)
const editingProject = ref<Project | null>(null)
const form = reactive({
  name: '',
  description: '',
  status: 'activo' as ProjectStatus,
})
const nameError = ref('')

const columns: TableColumn[] = [
  { key: 'name', label: 'Proyecto' },
  { key: 'status', label: 'Estado' },
  { key: 'tasks_count', label: 'Tareas' },
  { key: 'owner', label: 'Responsable' },
  { key: 'actions', label: 'Acciones', class: 'text-right' },
]

const statusOptions = [
  { value: 'activo', label: 'Activo' },
  { value: 'archivado', label: 'Archivado' },
]

async function fetchProjects(page = 1): Promise<void> {
  loading.value = true
  try {
    const params: Record<string, string | number> = { page, per_page: 10 }
    if (search.value.trim()) params.search = search.value.trim()
    if (statusFilter.value) params.status = statusFilter.value

    const { data } = await api.get<PaginatedResponse<Project>>('/projects', { params })
    projects.value = data.data
    pagination.currentPage = data.current_page
    pagination.lastPage = data.last_page
    pagination.total = data.total
  } catch (error) {
    uiStore.notify(extractApiError(error), 'error')
  } finally {
    loading.value = false
  }
}

let searchTimer: number | undefined
watch(search, () => {
  window.clearTimeout(searchTimer)
  searchTimer = window.setTimeout(() => {
    void fetchProjects(1)
  }, 350)
})

watch(statusFilter, () => {
  void fetchProjects(1)
})

function openCreateModal(): void {
  editingProject.value = null
  form.name = ''
  form.description = ''
  form.status = 'activo'
  nameError.value = ''
  modalOpen.value = true
}

function openEditModal(project: Project): void {
  editingProject.value = project
  form.name = project.name
  form.description = project.description ?? ''
  form.status = project.status
  nameError.value = ''
  modalOpen.value = true
}

async function handleSaveProject(): Promise<void> {
  nameError.value = form.name.trim() ? '' : 'El nombre del proyecto es obligatorio.'
  if (nameError.value) return

  saving.value = true
  try {
    const payload = {
      name: form.name.trim(),
      description: form.description.trim(),
      status: form.status,
    }

    if (editingProject.value) {
      await api.put(`/projects/${editingProject.value.id}`, payload)
      uiStore.notify('Proyecto actualizado correctamente.', 'success')
    } else {
      await api.post('/projects', payload)
      uiStore.notify('Proyecto creado correctamente.', 'success')
    }

    modalOpen.value = false
    await fetchProjects(pagination.currentPage)
  } catch (error) {
    uiStore.notify(extractApiError(error), 'error')
  } finally {
    saving.value = false
  }
}

async function handleDeleteProject(project: Project): Promise<void> {
  if (!window.confirm(`¿Eliminar el proyecto "${project.name}" y todas sus tareas?`)) return

  try {
    await api.delete(`/projects/${project.id}`)
    uiStore.notify('Proyecto eliminado correctamente.', 'info')
    await fetchProjects(pagination.currentPage)
  } catch (error) {
    uiStore.notify(extractApiError(error), 'error')
  }
}

onMounted(() => {
  void fetchProjects(1)
})

onBeforeUnmount(() => {
  window.clearTimeout(searchTimer)
})
</script>

<template>
  <AppLayout>
    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Proyectos</h1>
          <p class="text-sm text-slate-500 dark:text-slate-400">
            Gestiona los proyectos del equipo y accede a sus tableros Kanban
          </p>
        </div>

        <BaseButton v-if="authStore.isAdmin" @click="openCreateModal">
          <Plus class="h-4 w-4" />
          Nuevo proyecto
        </BaseButton>
      </div>

      <!-- Filtros -->
      <div
        class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:grid-cols-3 dark:border-slate-800 dark:bg-slate-900"
      >
        <div class="sm:col-span-2">
          <BaseInput
            v-model="search"
            type="search"
            placeholder="Buscar proyecto por nombre o descripción..."
          />
        </div>
        <BaseSelect
          v-model="statusFilter"
          placeholder="Todos los estados"
          :options="statusOptions"
        />
      </div>

      <!-- Tabla reutilizable -->
      <BaseTable
        :columns="columns"
        :items="projects"
        :loading="loading"
        empty-message="No hay proyectos que coincidan con los filtros."
      >
        <template #cell-name="{ item }">
          <div>
            <RouterLink
              :to="`/projects/${item.id}`"
              class="font-semibold text-indigo-600 hover:underline dark:text-indigo-400"
            >
              {{ item.name }}
            </RouterLink>
            <p
              v-if="item.description"
              class="line-clamp-1 text-xs text-slate-500 dark:text-slate-400"
            >
              {{ item.description }}
            </p>
          </div>
        </template>

        <template #cell-status="{ item }">
          <span
            class="rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize"
            :class="
              item.status === 'activo'
                ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'
                : 'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300'
            "
          >
            {{ item.status }}
          </span>
        </template>

        <template #cell-tasks_count="{ item }">
          <span class="font-medium">{{ item.tasks_count ?? 0 }} tareas</span>
        </template>

        <template #cell-owner="{ item }">
          <span>{{ item.owner?.name ?? 'Admin' }}</span>
        </template>

        <template #cell-actions="{ item }">
          <div class="flex items-center justify-end gap-2">
            <RouterLink
              :to="`/projects/${item.id}`"
              class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
            >
              <FolderKanban class="h-3.5 w-3.5 text-indigo-600 dark:text-indigo-400" />
              Tablero
            </RouterLink>

            <template v-if="authStore.isAdmin">
              <button
                type="button"
                class="cursor-pointer rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-indigo-600 dark:hover:bg-slate-800"
                title="Editar proyecto"
                @click="openEditModal(item)"
              >
                <Pencil class="h-4 w-4" />
              </button>
              <button
                type="button"
                class="cursor-pointer rounded-lg p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/50"
                title="Eliminar proyecto"
                @click="handleDeleteProject(item)"
              >
                <Trash2 class="h-4 w-4" />
              </button>
            </template>
          </div>
        </template>
      </BaseTable>

      <!-- Paginación -->
      <div
        v-if="pagination.lastPage > 1"
        class="flex items-center justify-between text-sm text-slate-600 dark:text-slate-400"
      >
        <span
          >Mostrando página {{ pagination.currentPage }} de {{ pagination.lastPage }} ({{
            pagination.total
          }}
          proyectos)</span
        >
        <div class="flex gap-2">
          <BaseButton
            size="sm"
            variant="secondary"
            :disabled="pagination.currentPage <= 1"
            @click="fetchProjects(pagination.currentPage - 1)"
          >
            Anterior
          </BaseButton>
          <BaseButton
            size="sm"
            variant="secondary"
            :disabled="pagination.currentPage >= pagination.lastPage"
            @click="fetchProjects(pagination.currentPage + 1)"
          >
            Siguiente
          </BaseButton>
        </div>
      </div>
    </div>

    <!-- Modal Crear / Editar Proyecto -->
    <div
      v-if="modalOpen"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
      @click.self="modalOpen = false"
    >
      <div
        class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-800 dark:bg-slate-900"
      >
        <div class="mb-4 flex items-center justify-between">
          <h2 class="text-lg font-bold text-slate-900 dark:text-white">
            {{ editingProject ? 'Editar proyecto' : 'Nuevo proyecto' }}
          </h2>
          <button
            type="button"
            class="cursor-pointer rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
            @click="modalOpen = false"
          >
            <X class="h-5 w-5" />
          </button>
        </div>

        <form class="space-y-4" @submit.prevent="handleSaveProject">
          <BaseInput
            v-model="form.name"
            label="Nombre del proyecto"
            placeholder="Ej. Plataforma Web TaskFlow"
            :error="nameError"
            required
          />

          <div>
            <label class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">
              Descripción
            </label>
            <textarea
              v-model="form.description"
              rows="3"
              placeholder="Objetivo y alcance del proyecto..."
              class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
            />
          </div>

          <BaseSelect v-model="form.status" label="Estado" :options="statusOptions" />

          <div class="flex justify-end gap-2 pt-2">
            <BaseButton type="button" variant="secondary" @click="modalOpen = false">
              Cancelar
            </BaseButton>
            <BaseButton type="submit" :loading="saving">
              {{ editingProject ? 'Guardar cambios' : 'Crear proyecto' }}
            </BaseButton>
          </div>
        </form>
      </div>
    </div>
  </AppLayout>
</template>
