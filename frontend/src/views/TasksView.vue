<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { Plus, Download, RotateCcw, MessageSquare, Eye } from 'lucide-vue-next'
import AppLayout from '@/components/layout/AppLayout.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseSelect from '@/components/ui/BaseSelect.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseTable, { type TableColumn } from '@/components/ui/BaseTable.vue'
import TaskModal from '@/components/tasks/TaskModal.vue'
import api, { extractApiError } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { useTasksStore } from '@/stores/tasks'
import { useUiStore } from '@/stores/ui'
import { TASK_PRIORITY_META, TASK_STATUS_META, type PaginatedResponse, type Project } from '@/types'

const authStore = useAuthStore()
const tasksStore = useTasksStore()
const uiStore = useUiStore()

const projects = ref<Project[]>([])
const exporting = ref(false)
const modalOpen = ref(false)
const selectedTaskId = ref<number | null>(null)

const columns: TableColumn[] = [
  { key: 'title', label: 'Tarea' },
  { key: 'project', label: 'Proyecto' },
  { key: 'status', label: 'Estado' },
  { key: 'priority', label: 'Prioridad' },
  { key: 'assignee', label: 'Asignado a' },
  { key: 'due_date', label: 'Vencimiento' },
  { key: 'actions', label: 'Detalle', class: 'text-right' },
]

const statusOptions = [
  { value: 'pendiente', label: 'Pendiente' },
  { value: 'en_progreso', label: 'En progreso' },
  { value: 'en_revision', label: 'En revisión' },
  { value: 'completada', label: 'Completada' },
]

const priorityOptions = [
  { value: 'baja', label: 'Baja' },
  { value: 'media', label: 'Media' },
  { value: 'alta', label: 'Alta' },
  { value: 'crítica', label: 'Crítica' },
]

const projectOptions = computed(() => projects.value.map((p) => ({ value: p.id, label: p.name })))

const userOptions = computed(() => tasksStore.users.map((u) => ({ value: u.id, label: u.name })))

async function loadProjectsCatalog(): Promise<void> {
  try {
    const { data } = await api.get<PaginatedResponse<Project>>('/projects', {
      params: { per_page: 50 },
    })
    projects.value = data.data
  } catch (error) {
    uiStore.notify(extractApiError(error), 'error')
  }
}

// Búsqueda global con debounce (Bonus)
let debounceTimer: number | undefined
watch(
  () => tasksStore.filters.search,
  () => {
    window.clearTimeout(debounceTimer)
    debounceTimer = window.setTimeout(() => {
      void tasksStore.fetchTasks(1)
    }, 400)
  }
)

watch(
  () => [
    tasksStore.filters.status,
    tasksStore.filters.priority,
    tasksStore.filters.project_id,
    tasksStore.filters.assigned_to,
  ],
  () => {
    void tasksStore.fetchTasks(1)
  }
)

function handleResetFilters(): void {
  tasksStore.resetFilters()
  void tasksStore.fetchTasks(1)
}

async function handleExportCsv(): Promise<void> {
  exporting.value = true
  try {
    await tasksStore.downloadCsv()
    uiStore.notify('Archivo CSV descargado correctamente.', 'success')
  } catch (error) {
    uiStore.notify(extractApiError(error), 'error')
  } finally {
    exporting.value = false
  }
}

function openCreateModal(): void {
  selectedTaskId.value = null
  modalOpen.value = true
}

function openDetailModal(taskId: number): void {
  selectedTaskId.value = taskId
  modalOpen.value = true
}

onMounted(() => {
  void loadProjectsCatalog()
  void tasksStore.fetchUsers()
  void tasksStore.fetchTasks(1)
})

onBeforeUnmount(() => {
  window.clearTimeout(debounceTimer)
})
</script>

<template>
  <AppLayout>
    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Todas las Tareas</h1>
          <p class="text-sm text-slate-500 dark:text-slate-400">
            Filtra por proyecto, estado, prioridad o responsable y exporta reportes CSV
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <BaseButton variant="secondary" :loading="exporting" @click="handleExportCsv">
            <Download class="h-4 w-4" />
            Exportar CSV
          </BaseButton>

          <BaseButton v-if="authStore.isAdmin" @click="openCreateModal">
            <Plus class="h-4 w-4" />
            Nueva tarea
          </BaseButton>
        </div>
      </div>

      <!-- Barra de Filtros -->
      <div
        class="grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:grid-cols-2 lg:grid-cols-6 dark:border-slate-800 dark:bg-slate-900"
      >
        <div class="lg:col-span-2">
          <BaseInput
            v-model="tasksStore.filters.search"
            type="search"
            placeholder="Buscar tarea (debounce 400ms)..."
          />
        </div>

        <BaseSelect
          v-model="tasksStore.filters.project_id"
          placeholder="Proyecto"
          :options="projectOptions"
        />

        <BaseSelect
          v-model="tasksStore.filters.status"
          placeholder="Estado"
          :options="statusOptions"
        />

        <BaseSelect
          v-model="tasksStore.filters.priority"
          placeholder="Prioridad"
          :options="priorityOptions"
        />

        <div class="flex gap-2">
          <BaseSelect
            v-model="tasksStore.filters.assigned_to"
            placeholder="Asignado a"
            :options="userOptions"
          />
          <button
            type="button"
            title="Limpiar filtros"
            class="cursor-pointer rounded-lg border border-slate-300 px-2.5 text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
            @click="handleResetFilters"
          >
            <RotateCcw class="h-4 w-4" />
          </button>
        </div>
      </div>

      <!-- Tabla -->
      <BaseTable
        :columns="columns"
        :items="tasksStore.tasks"
        :loading="tasksStore.loading"
        empty-message="No se encontraron tareas con los filtros seleccionados."
      >
        <template #cell-title="{ item }">
          <div>
            <button
              type="button"
              class="cursor-pointer text-left font-semibold text-slate-900 hover:text-indigo-600 dark:text-white dark:hover:text-indigo-400"
              @click="openDetailModal(item.id)"
            >
              {{ item.title }}
            </button>
            <div class="mt-0.5 flex items-center gap-2 text-xs text-slate-400">
              <span class="inline-flex items-center gap-1">
                <MessageSquare class="h-3 w-3" />
                {{ item.comments_count ?? 0 }}
              </span>
            </div>
          </div>
        </template>

        <template #cell-project="{ item }">
          <RouterLink
            :to="`/projects/${item.project_id}`"
            class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400"
          >
            {{ item.project?.name ?? '-' }}
          </RouterLink>
        </template>

        <template #cell-status="{ item }">
          <span
            class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
            :class="TASK_STATUS_META[item.status].badgeClass"
          >
            {{ TASK_STATUS_META[item.status].label }}
          </span>
        </template>

        <template #cell-priority="{ item }">
          <span
            class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
            :class="TASK_PRIORITY_META[item.priority].badgeClass"
          >
            {{ TASK_PRIORITY_META[item.priority].label }}
          </span>
        </template>

        <template #cell-assignee="{ item }">
          <span>{{ item.assignee?.name ?? 'Sin asignar' }}</span>
        </template>

        <template #cell-due_date="{ item }">
          <span>{{ item.due_date ?? 'Sin fecha' }}</span>
        </template>

        <template #cell-actions="{ item }">
          <button
            type="button"
            class="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
            @click="openDetailModal(item.id)"
          >
            <Eye class="h-3.5 w-3.5 text-indigo-600 dark:text-indigo-400" />
            Abrir
          </button>
        </template>
      </BaseTable>

      <!-- Paginación -->
      <div
        v-if="tasksStore.pagination.lastPage > 1"
        class="flex items-center justify-between text-sm text-slate-600 dark:text-slate-400"
      >
        <span>
          Página {{ tasksStore.pagination.currentPage }} de {{ tasksStore.pagination.lastPage }} ({{
            tasksStore.pagination.total
          }}
          tareas)
        </span>
        <div class="flex gap-2">
          <BaseButton
            size="sm"
            variant="secondary"
            :disabled="tasksStore.pagination.currentPage <= 1"
            @click="tasksStore.fetchTasks(tasksStore.pagination.currentPage - 1)"
          >
            Anterior
          </BaseButton>
          <BaseButton
            size="sm"
            variant="secondary"
            :disabled="tasksStore.pagination.currentPage >= tasksStore.pagination.lastPage"
            @click="tasksStore.fetchTasks(tasksStore.pagination.currentPage + 1)"
          >
            Siguiente
          </BaseButton>
        </div>
      </div>
    </div>

    <TaskModal
      :open="modalOpen"
      :task-id="selectedTaskId"
      :projects="projects"
      @close="modalOpen = false"
      @saved="tasksStore.fetchTasks(tasksStore.pagination.currentPage)"
    />
  </AppLayout>
</template>
