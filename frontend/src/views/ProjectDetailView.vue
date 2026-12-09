<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { ArrowLeft, Plus, Calendar, GripVertical, Filter } from 'lucide-vue-next'
import AppLayout from '@/components/layout/AppLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import TaskModal from '@/components/tasks/TaskModal.vue'
import api, { extractApiError } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { useTasksStore } from '@/stores/tasks'
import { useUiStore } from '@/stores/ui'
import {
  TASK_PRIORITY_META,
  TASK_STATUS_META,
  type Project,
  type Task,
  type TaskPriority,
  type TaskStatus,
} from '@/types'

const route = useRoute()
const authStore = useAuthStore()
const tasksStore = useTasksStore()
const uiStore = useUiStore()

const projectId = Number(route.params.id)
const project = ref<Project | null>(null)
const loading = ref(true)
const priorityFilter = ref<TaskPriority | ''>('')

const taskModalOpen = ref(false)
const selectedTaskId = ref<number | null>(null)

const draggedTask = ref<Task | null>(null)
const dragOverColumn = ref<TaskStatus | null>(null)

const statuses: TaskStatus[] = ['pendiente', 'en_progreso', 'en_revision', 'completada']

const filteredTasks = computed(() => {
  const list = project.value?.tasks ?? []
  if (!priorityFilter.value) return list
  return list.filter((t) => t.priority === priorityFilter.value)
})

function tasksByStatus(status: TaskStatus): Task[] {
  return filteredTasks.value.filter((t) => t.status === status)
}

async function loadProject(): Promise<void> {
  loading.value = true
  try {
    const { data } = await api.get<{ data: Project }>(`/projects/${projectId}`)
    project.value = data.data
  } catch (error) {
    uiStore.notify(extractApiError(error), 'error')
  } finally {
    loading.value = false
  }
}

function openNewTaskModal(): void {
  selectedTaskId.value = null
  taskModalOpen.value = true
}

function openTaskDetailModal(taskId: number): void {
  selectedTaskId.value = taskId
  taskModalOpen.value = true
}

function canDragTask(task: Task): boolean {
  return authStore.isAdmin || task.assigned_to === authStore.user?.id
}

function onDragStart(task: Task): void {
  draggedTask.value = task
}

function onDragOver(status: TaskStatus): void {
  dragOverColumn.value = status
}

function onDragLeave(): void {
  dragOverColumn.value = null
}

async function onDrop(targetStatus: TaskStatus): Promise<void> {
  dragOverColumn.value = null
  const task = draggedTask.value
  draggedTask.value = null

  if (!task || task.status === targetStatus) return

  try {
    await tasksStore.changeTaskStatus(task.id, targetStatus)
    uiStore.notify(`Tarea movida a "${TASK_STATUS_META[targetStatus].label}".`, 'success')
    await loadProject()
  } catch (error) {
    uiStore.notify(extractApiError(error), 'error')
  }
}

onMounted(() => {
  void loadProject()
})
</script>

<template>
  <AppLayout>
    <div class="space-y-6">
      <!-- Breadcrumb & Header -->
      <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-1">
          <RouterLink
            to="/projects"
            class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-indigo-600 dark:text-slate-400"
          >
            <ArrowLeft class="h-3.5 w-3.5" />
            Volver a proyectos
          </RouterLink>

          <div v-if="project" class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">
              {{ project.name }}
            </h1>
            <span
              class="rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize"
              :class="
                project.status === 'activo'
                  ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'
                  : 'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300'
              "
            >
              {{ project.status }}
            </span>
          </div>

          <p
            v-if="project?.description"
            class="max-w-3xl text-sm text-slate-500 dark:text-slate-400"
          >
            {{ project.description }}
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
          <div class="flex items-center gap-2">
            <Filter class="h-4 w-4 text-slate-400" />
            <select
              v-model="priorityFilter"
              class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
            >
              <option value="">Todas las prioridades</option>
              <option value="baja">Prioridad: Baja</option>
              <option value="media">Prioridad: Media</option>
              <option value="alta">Prioridad: Alta</option>
              <option value="crítica">Prioridad: Crítica</option>
            </select>
          </div>

          <BaseButton v-if="authStore.isAdmin" @click="openNewTaskModal">
            <Plus class="h-4 w-4" />
            Nueva tarea
          </BaseButton>
        </div>
      </div>

      <p class="text-xs text-slate-500 dark:text-slate-400">
        Consejo: Arrastra las tarjetas entre columnas adyacentes para cambiar su estado, o haz clic
        en una tarjeta para ver comentarios e historial.
      </p>

      <!-- Tablero Kanban -->
      <div v-if="loading" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div
          v-for="n in 4"
          :key="n"
          class="h-96 animate-pulse rounded-xl bg-white p-4 dark:bg-slate-900"
        />
      </div>

      <div v-else class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div
          v-for="st in statuses"
          :key="st"
          class="flex min-h-[28rem] flex-col rounded-xl border border-t-4 border-slate-200 bg-slate-100/70 p-3.5 transition dark:border-slate-800 dark:bg-slate-900/60"
          :class="[
            TASK_STATUS_META[st].columnClass,
            dragOverColumn === st ? 'ring-2 ring-indigo-500' : '',
          ]"
          @dragover.prevent="onDragOver(st)"
          @dragleave="onDragLeave"
          @drop="onDrop(st)"
        >
          <div class="mb-3 flex items-center justify-between px-1">
            <h2 class="text-sm font-bold text-slate-800 dark:text-slate-200">
              {{ TASK_STATUS_META[st].label }}
            </h2>
            <span
              class="rounded-full bg-white px-2 py-0.5 text-xs font-semibold text-slate-600 shadow-2xs dark:bg-slate-800 dark:text-slate-300"
            >
              {{ tasksByStatus(st).length }}
            </span>
          </div>

          <div class="flex flex-1 flex-col gap-3">
            <div
              v-for="task in tasksByStatus(st)"
              :key="task.id"
              :draggable="canDragTask(task)"
              class="group cursor-pointer rounded-xl border border-slate-200 bg-white p-3.5 shadow-xs transition hover:border-indigo-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-700"
              @dragstart="onDragStart(task)"
              @click="openTaskDetailModal(task.id)"
            >
              <div class="mb-2 flex items-start justify-between gap-2">
                <span
                  class="rounded-full px-2 py-0.5 text-[11px] font-semibold"
                  :class="TASK_PRIORITY_META[task.priority].badgeClass"
                >
                  {{ TASK_PRIORITY_META[task.priority].label }}
                </span>

                <GripVertical
                  v-if="canDragTask(task)"
                  class="h-4 w-4 text-slate-300 group-hover:text-slate-500 dark:text-slate-600"
                />
              </div>

              <h3 class="text-sm font-semibold text-slate-900 dark:text-white">
                {{ task.title }}
              </h3>

              <p
                v-if="task.description"
                class="mt-1 line-clamp-2 text-xs text-slate-500 dark:text-slate-400"
              >
                {{ task.description }}
              </p>

              <div
                class="mt-3 flex items-center justify-between border-t border-slate-100 pt-2.5 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400"
              >
                <span class="truncate font-medium">
                  {{ task.assignee?.name ?? 'Sin asignar' }}
                </span>

                <span v-if="task.due_date" class="flex shrink-0 items-center gap-1">
                  <Calendar class="h-3 w-3" />
                  {{ task.due_date }}
                </span>
              </div>
            </div>

            <div
              v-if="tasksByStatus(st).length === 0"
              class="flex flex-1 items-center justify-center rounded-lg border border-dashed border-slate-300 p-4 text-center text-xs text-slate-400 dark:border-slate-700"
            >
              Sin tareas en esta columna
            </div>
          </div>
        </div>
      </div>
    </div>

    <TaskModal
      :open="taskModalOpen"
      :task-id="selectedTaskId"
      :default-project-id="projectId"
      :projects="project ? [project] : []"
      @close="taskModalOpen = false"
      @saved="loadProject"
    />
  </AppLayout>
</template>
