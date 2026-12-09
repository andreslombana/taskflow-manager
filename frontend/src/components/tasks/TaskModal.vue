<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import {
  X,
  MessageSquare,
  History,
  ArrowRight,
  Send,
  Trash2,
  Calendar,
  User as UserIcon,
} from 'lucide-vue-next'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseSelect from '@/components/ui/BaseSelect.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import { useAuthStore } from '@/stores/auth'
import { useTasksStore } from '@/stores/tasks'
import { useUiStore } from '@/stores/ui'
import { extractApiError } from '@/services/api'
import {
  TASK_PRIORITY_META,
  TASK_STATUS_META,
  type Project,
  type Task,
  type TaskPriority,
  type TaskStatus,
} from '@/types'

interface Props {
  open: boolean
  taskId?: number | null
  defaultProjectId?: number | null
  projects?: Project[]
}

const props = withDefaults(defineProps<Props>(), {
  taskId: null,
  defaultProjectId: null,
  projects: () => [],
})

const emit = defineEmits<{
  close: []
  saved: []
}>()

const authStore = useAuthStore()
const tasksStore = useTasksStore()
const uiStore = useUiStore()

const loadingDetail = ref(false)
const saving = ref(false)
const changingStatus = ref(false)
const sendingComment = ref(false)
const taskDetail = ref<Task | null>(null)
const newComment = ref('')

const form = reactive({
  title: '',
  description: '',
  priority: 'media' as TaskPriority,
  project_id: '' as string | number,
  assigned_to: '' as string | number,
  due_date: '',
})

const formErrors = reactive({
  title: '',
  project_id: '',
})

const isEditMode = computed(() => Boolean(props.taskId))

const canEditTask = computed(() => {
  if (!isEditMode.value) return authStore.isAdmin
  if (authStore.isAdmin) return true
  return taskDetail.value?.assigned_to === authStore.user?.id
})

const priorityOptions = [
  { value: 'baja', label: 'Baja' },
  { value: 'media', label: 'Media' },
  { value: 'alta', label: 'Alta' },
  { value: 'crítica', label: 'Crítica' },
]

const projectOptions = computed(() => props.projects.map((p) => ({ value: p.id, label: p.name })))

const userOptions = computed(() =>
  tasksStore.users.map((u) => ({ value: u.id, label: `${u.name} (${u.role})` }))
)

function resetForm(): void {
  taskDetail.value = null
  form.title = ''
  form.description = ''
  form.priority = 'media'
  form.project_id = props.defaultProjectId ?? ''
  form.assigned_to = ''
  form.due_date = ''
  formErrors.title = ''
  formErrors.project_id = ''
  newComment.value = ''
}

async function loadTask(): Promise<void> {
  await tasksStore.fetchUsers()

  if (!props.taskId) {
    resetForm()
    return
  }

  loadingDetail.value = true
  try {
    const data = await tasksStore.fetchTaskDetail(props.taskId)
    taskDetail.value = data
    form.title = data.title
    form.description = data.description ?? ''
    form.priority = data.priority
    form.project_id = data.project_id
    form.assigned_to = data.assigned_to ?? ''
    form.due_date = data.due_date ?? ''
  } catch (error) {
    uiStore.notify(extractApiError(error), 'error')
    emit('close')
  } finally {
    loadingDetail.value = false
  }
}

watch(
  () => [props.open, props.taskId],
  ([isOpen]) => {
    if (isOpen) {
      void loadTask()
    }
  },
  { immediate: true }
)

function validateClient(): boolean {
  formErrors.title = form.title.trim() ? '' : 'El título de la tarea es obligatorio.'
  formErrors.project_id = form.project_id ? '' : 'Debe seleccionar un proyecto.'
  return !formErrors.title && !formErrors.project_id
}

async function handleSubmit(): Promise<void> {
  if (!validateClient()) return

  saving.value = true
  try {
    const payload = {
      title: form.title.trim(),
      description: form.description.trim(),
      priority: form.priority,
      project_id: Number(form.project_id),
      assigned_to: form.assigned_to ? Number(form.assigned_to) : null,
      due_date: form.due_date || null,
    }

    if (isEditMode.value && props.taskId) {
      await tasksStore.updateTask(props.taskId, payload)
      uiStore.notify('Tarea actualizada correctamente.', 'success')
      await loadTask()
    } else {
      await tasksStore.createTask(payload)
      uiStore.notify('Tarea creada correctamente.', 'success')
      emit('close')
    }
    emit('saved')
  } catch (error) {
    uiStore.notify(extractApiError(error), 'error')
  } finally {
    saving.value = false
  }
}

async function handleStatusTransition(nextStatus: TaskStatus): Promise<void> {
  if (!props.taskId) return

  changingStatus.value = true
  try {
    await tasksStore.changeTaskStatus(props.taskId, nextStatus)
    uiStore.notify(`Estado actualizado a "${TASK_STATUS_META[nextStatus].label}".`, 'success')
    await loadTask()
    emit('saved')
  } catch (error) {
    uiStore.notify(extractApiError(error), 'error')
  } finally {
    changingStatus.value = false
  }
}

async function handleAddComment(): Promise<void> {
  if (!props.taskId || !newComment.value.trim()) return

  sendingComment.value = true
  try {
    await tasksStore.addComment(props.taskId, newComment.value.trim())
    newComment.value = ''
    uiStore.notify('Comentario agregado.', 'success')
    await loadTask()
  } catch (error) {
    uiStore.notify(extractApiError(error), 'error')
  } finally {
    sendingComment.value = false
  }
}

async function handleDelete(): Promise<void> {
  if (!props.taskId || !authStore.isAdmin) return
  if (!window.confirm('¿Seguro que deseas eliminar esta tarea?')) return

  saving.value = true
  try {
    await tasksStore.deleteTask(props.taskId)
    uiStore.notify('Tarea eliminada correctamente.', 'info')
    emit('saved')
    emit('close')
  } catch (error) {
    uiStore.notify(extractApiError(error), 'error')
  } finally {
    saving.value = false
  }
}

function formatDateTime(iso: string): string {
  return new Date(iso).toLocaleString('es-CO', {
    dateStyle: 'short',
    timeStyle: 'short',
  })
}
</script>

<template>
  <div
    v-if="open"
    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
    @click.self="emit('close')"
  >
    <div
      class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900"
    >
      <!-- Header -->
      <div
        class="flex items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-slate-800"
      >
        <div class="flex items-center gap-3">
          <h2 class="text-lg font-bold text-slate-900 dark:text-white">
            {{ isEditMode ? `Tarea #${taskId}` : 'Nueva Tarea' }}
          </h2>
          <span
            v-if="taskDetail"
            class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
            :class="TASK_STATUS_META[taskDetail.status].badgeClass"
          >
            {{ TASK_STATUS_META[taskDetail.status].label }}
          </span>
          <span
            v-if="taskDetail"
            class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
            :class="TASK_PRIORITY_META[taskDetail.priority].badgeClass"
          >
            {{ TASK_PRIORITY_META[taskDetail.priority].label }}
          </span>
        </div>

        <button
          type="button"
          class="cursor-pointer rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800"
          @click="emit('close')"
        >
          <X class="h-5 w-5" />
        </button>
      </div>

      <!-- Body -->
      <div class="flex-1 space-y-6 overflow-y-auto p-6">
        <div v-if="loadingDetail" class="space-y-3 py-8">
          <div class="h-6 w-2/3 animate-pulse rounded bg-slate-200 dark:bg-slate-800" />
          <div class="h-24 w-full animate-pulse rounded bg-slate-200 dark:bg-slate-800" />
        </div>

        <template v-else>
          <!-- Barra de Transiciones Válidas (solo edición) -->
          <div
            v-if="isEditMode && taskDetail && canEditTask"
            class="rounded-xl border border-indigo-100 bg-indigo-50/70 p-4 dark:border-indigo-900/50 dark:bg-indigo-950/30"
          >
            <p
              class="mb-2 text-xs font-semibold tracking-wide text-indigo-800 uppercase dark:text-indigo-300"
            >
              Transiciones de estado disponibles
            </p>
            <div class="flex flex-wrap items-center gap-2">
              <span
                class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs dark:bg-slate-800 dark:text-slate-200"
              >
                Actual: {{ TASK_STATUS_META[taskDetail.status].label }}
              </span>
              <ArrowRight class="h-4 w-4 text-indigo-500" />
              <BaseButton
                v-for="nextSt in taskDetail.allowed_next_statuses"
                :key="nextSt"
                size="sm"
                variant="primary"
                :loading="changingStatus"
                @click="handleStatusTransition(nextSt)"
              >
                Mover a {{ TASK_STATUS_META[nextSt].label }}
              </BaseButton>
            </div>
          </div>

          <!-- Formulario principal -->
          <form class="space-y-4" @submit.prevent="handleSubmit">
            <BaseInput
              v-model="form.title"
              label="Título de la tarea"
              placeholder="Ej. Implementar autenticación JWT"
              :error="formErrors.title"
              :disabled="!canEditTask"
              required
            />

            <div>
              <label class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">
                Descripción
              </label>
              <textarea
                v-model="form.description"
                rows="3"
                :disabled="!canEditTask"
                placeholder="Detalles técnicos, criterios de aceptación..."
                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-xs transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none disabled:opacity-60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
              />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <BaseSelect
                v-if="!isEditMode && projects.length > 0"
                v-model="form.project_id"
                label="Proyecto"
                placeholder="Seleccione un proyecto"
                :options="projectOptions"
                :error="formErrors.project_id"
                required
              />

              <BaseSelect
                v-model="form.priority"
                label="Prioridad"
                :options="priorityOptions"
                :disabled="!canEditTask"
                required
              />

              <BaseSelect
                v-model="form.assigned_to"
                label="Responsable asignado"
                placeholder="Sin asignar"
                :options="userOptions"
                :disabled="!authStore.isAdmin"
              />

              <BaseInput
                v-model="form.due_date"
                type="date"
                label="Fecha límite"
                :disabled="!canEditTask"
              />
            </div>

            <div
              v-if="canEditTask"
              class="flex items-center justify-between border-t border-slate-200 pt-4 dark:border-slate-800"
            >
              <BaseButton
                v-if="isEditMode && authStore.isAdmin"
                type="button"
                variant="danger"
                size="sm"
                :loading="saving"
                @click="handleDelete"
              >
                <Trash2 class="h-4 w-4" />
                Eliminar tarea
              </BaseButton>
              <div v-else />

              <div class="flex items-center gap-2">
                <BaseButton type="button" variant="secondary" @click="emit('close')">
                  Cancelar
                </BaseButton>
                <BaseButton type="submit" :loading="saving">
                  {{ isEditMode ? 'Guardar cambios' : 'Crear tarea' }}
                </BaseButton>
              </div>
            </div>
          </form>

          <!-- Sección de Comentarios y Log de Actividad (solo en detalle de tarea) -->
          <div
            v-if="isEditMode && taskDetail"
            class="grid grid-cols-1 gap-6 border-t border-slate-200 pt-6 lg:grid-cols-2 dark:border-slate-800"
          >
            <!-- Comentarios -->
            <div class="space-y-3">
              <h3 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                <MessageSquare class="h-4 w-4 text-indigo-600 dark:text-indigo-400" />
                Comentarios ({{ taskDetail.comments?.length ?? 0 }})
              </h3>

              <div v-if="canEditTask" class="flex gap-2">
                <input
                  v-model="newComment"
                  type="text"
                  placeholder="Escribe una actualización..."
                  class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-900"
                  @keyup.enter="handleAddComment"
                />
                <BaseButton
                  size="sm"
                  :loading="sendingComment"
                  :disabled="!newComment.trim()"
                  @click="handleAddComment"
                >
                  <Send class="h-3.5 w-3.5" />
                </BaseButton>
              </div>

              <div class="max-h-56 space-y-2.5 overflow-y-auto pr-1">
                <p
                  v-if="!taskDetail.comments || taskDetail.comments.length === 0"
                  class="text-xs text-slate-500 dark:text-slate-400"
                >
                  Aún no hay comentarios en esta tarea.
                </p>
                <div
                  v-for="comment in taskDetail.comments"
                  :key="comment.id"
                  class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs dark:border-slate-800 dark:bg-slate-800/50"
                >
                  <div
                    class="mb-1 flex items-center justify-between text-slate-500 dark:text-slate-400"
                  >
                    <span
                      class="flex items-center gap-1 font-semibold text-slate-800 dark:text-slate-200"
                    >
                      <UserIcon class="h-3 w-3" />
                      {{ comment.user?.name ?? 'Usuario' }}
                    </span>
                    <span>{{ formatDateTime(comment.created_at) }}</span>
                  </div>
                  <p class="text-slate-700 dark:text-slate-300">{{ comment.body }}</p>
                </div>
              </div>
            </div>

            <!-- Activity Log -->
            <div class="space-y-3">
              <h3 class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                <History class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                Historial de actividad ({{ taskDetail.activity_logs?.length ?? 0 }})
              </h3>

              <div class="max-h-64 space-y-2.5 overflow-y-auto pr-1">
                <p
                  v-if="!taskDetail.activity_logs || taskDetail.activity_logs.length === 0"
                  class="text-xs text-slate-500 dark:text-slate-400"
                >
                  Sin cambios de estado registrados todavía.
                </p>
                <div
                  v-for="log in taskDetail.activity_logs"
                  :key="log.id"
                  class="rounded-xl border border-slate-200 bg-white p-3 text-xs dark:border-slate-800 dark:bg-slate-950/60"
                >
                  <div
                    class="mb-1 flex items-center justify-between text-slate-500 dark:text-slate-400"
                  >
                    <span class="font-semibold text-slate-800 dark:text-slate-200">
                      {{ log.user?.name ?? 'Sistema' }}
                    </span>
                    <span class="flex items-center gap-1">
                      <Calendar class="h-3 w-3" />
                      {{ formatDateTime(log.created_at) }}
                    </span>
                  </div>
                  <p class="text-slate-600 dark:text-slate-300">
                    {{ log.description ?? `${log.from_status} → ${log.to_status}` }}
                  </p>
                </div>
              </div>
            </div>
          </div>
        </template>
      </div>
    </div>
  </div>
</template>
