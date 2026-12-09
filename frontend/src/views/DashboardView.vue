<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import Chart from 'chart.js/auto'
import { Clock, PlayCircle, Eye, CheckCircle2, CalendarClock, ArrowUpRight } from 'lucide-vue-next'
import AppLayout from '@/components/layout/AppLayout.vue'
import api, { extractApiError } from '@/services/api'
import { useUiStore } from '@/stores/ui'
import { TASK_PRIORITY_META, TASK_STATUS_META, type DashboardResponse } from '@/types'

const uiStore = useUiStore()
const loading = ref(true)
const dashboard = ref<DashboardResponse | null>(null)

const statusCanvas = ref<HTMLCanvasElement | null>(null)
const priorityCanvas = ref<HTMLCanvasElement | null>(null)
let statusChart: Chart | null = null
let priorityChart: Chart | null = null

function renderCharts(): void {
  if (!dashboard.value) return

  statusChart?.destroy()
  priorityChart?.destroy()

  const { by_status, by_priority } = dashboard.value.summary

  if (statusCanvas.value) {
    statusChart = new Chart(statusCanvas.value, {
      type: 'doughnut',
      data: {
        labels: ['Pendiente', 'En progreso', 'En revisión', 'Completada'],
        datasets: [
          {
            data: [
              by_status.pendiente,
              by_status.en_progreso,
              by_status.en_revision,
              by_status.completada,
            ],
            backgroundColor: ['#94a3b8', '#3b82f6', '#f59e0b', '#10b981'],
            borderWidth: 0,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'bottom' },
        },
      },
    })
  }

  if (priorityCanvas.value) {
    priorityChart = new Chart(priorityCanvas.value, {
      type: 'bar',
      data: {
        labels: ['Baja', 'Media', 'Alta', 'Crítica'],
        datasets: [
          {
            label: 'Tareas',
            data: [by_priority.baja, by_priority.media, by_priority.alta, by_priority.crítica],
            backgroundColor: ['#94a3b8', '#0ea5e9', '#f97316', '#f43f5e'],
            borderRadius: 6,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
        },
        scales: {
          y: { beginAtZero: true, ticks: { stepSize: 1 } },
        },
      },
    })
  }
}

async function loadDashboard(): Promise<void> {
  loading.value = true
  try {
    const { data } = await api.get<DashboardResponse>('/dashboard')
    dashboard.value = data
    loading.value = false
    await nextTick()
    renderCharts()
  } catch (error) {
    loading.value = false
    uiStore.notify(extractApiError(error), 'error')
  }
}

onMounted(() => {
  void loadDashboard()
})

onBeforeUnmount(() => {
  statusChart?.destroy()
  priorityChart?.destroy()
})
</script>

<template>
  <AppLayout>
    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Dashboard</h1>
          <p class="text-sm text-slate-500 dark:text-slate-400">
            Resumen de productividad, estados de tareas y próximos vencimientos
          </p>
        </div>
        <RouterLink
          to="/projects"
          class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-xs transition hover:bg-indigo-700"
        >
          Ver proyectos
          <ArrowUpRight class="h-4 w-4" />
        </RouterLink>
      </div>

      <!-- KPIs por estado -->
      <div v-if="loading" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div
          v-for="n in 4"
          :key="n"
          class="h-28 animate-pulse rounded-xl bg-white p-5 shadow-xs dark:bg-slate-900"
        />
      </div>

      <div v-else-if="dashboard" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div
          class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
        >
          <div class="flex items-center justify-between">
            <span class="text-sm font-medium text-slate-500 dark:text-slate-400">Pendientes</span>
            <Clock class="h-5 w-5 text-slate-400" />
          </div>
          <p class="mt-2 text-3xl font-bold text-slate-900 dark:text-white">
            {{ dashboard.summary.by_status.pendiente }}
          </p>
        </div>

        <div
          class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
        >
          <div class="flex items-center justify-between">
            <span class="text-sm font-medium text-slate-500 dark:text-slate-400">En progreso</span>
            <PlayCircle class="h-5 w-5 text-blue-500" />
          </div>
          <p class="mt-2 text-3xl font-bold text-blue-600 dark:text-blue-400">
            {{ dashboard.summary.by_status.en_progreso }}
          </p>
        </div>

        <div
          class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
        >
          <div class="flex items-center justify-between">
            <span class="text-sm font-medium text-slate-500 dark:text-slate-400">En revisión</span>
            <Eye class="h-5 w-5 text-amber-500" />
          </div>
          <p class="mt-2 text-3xl font-bold text-amber-600 dark:text-amber-400">
            {{ dashboard.summary.by_status.en_revision }}
          </p>
        </div>

        <div
          class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
        >
          <div class="flex items-center justify-between">
            <span class="text-sm font-medium text-slate-500 dark:text-slate-400">Completadas</span>
            <CheckCircle2 class="h-5 w-5 text-emerald-500" />
          </div>
          <p class="mt-2 text-3xl font-bold text-emerald-600 dark:text-emerald-400">
            {{ dashboard.summary.by_status.completada }}
          </p>
        </div>
      </div>

      <!-- Gráficas Chart.js (Bonus) -->
      <div v-if="!loading && dashboard" class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div
          class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900"
        >
          <h2 class="mb-4 text-base font-bold text-slate-900 dark:text-white">
            Distribución por estado
          </h2>
          <div class="h-64">
            <canvas ref="statusCanvas" />
          </div>
        </div>

        <div
          class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900"
        >
          <h2 class="mb-4 text-base font-bold text-slate-900 dark:text-white">
            Carga por nivel de prioridad
          </h2>
          <div class="h-64">
            <canvas ref="priorityCanvas" />
          </div>
        </div>
      </div>

      <!-- Tareas próximas a vencer -->
      <div
        v-if="!loading && dashboard"
        class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900"
      >
        <div class="mb-4 flex items-center justify-between">
          <h2 class="flex items-center gap-2 text-base font-bold text-slate-900 dark:text-white">
            <CalendarClock class="h-5 w-5 text-amber-500" />
            Tareas próximas a vencer (próximos 7 días)
          </h2>
          <RouterLink
            to="/tasks"
            class="text-sm font-medium text-indigo-600 hover:underline dark:text-indigo-400"
          >
            Ver todas las tareas
          </RouterLink>
        </div>

        <p
          v-if="dashboard.upcoming_tasks.length === 0"
          class="py-6 text-center text-sm text-slate-500 dark:text-slate-400"
        >
          No hay tareas pendientes por vencer en los próximos 7 días.
        </p>

        <div v-else class="divide-y divide-slate-200 dark:divide-slate-800">
          <div
            v-for="task in dashboard.upcoming_tasks"
            :key="task.id"
            class="flex flex-wrap items-center justify-between gap-3 py-3"
          >
            <div>
              <RouterLink
                :to="`/projects/${task.project_id}`"
                class="font-medium text-slate-900 hover:text-indigo-600 dark:text-white dark:hover:text-indigo-400"
              >
                {{ task.title }}
              </RouterLink>
              <p class="text-xs text-slate-500 dark:text-slate-400">
                {{ task.project?.name }} · Asignada a: {{ task.assignee?.name ?? 'Sin asignar' }}
              </p>
            </div>

            <div class="flex items-center gap-2">
              <span
                class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                :class="TASK_PRIORITY_META[task.priority].badgeClass"
              >
                {{ TASK_PRIORITY_META[task.priority].label }}
              </span>
              <span
                class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                :class="TASK_STATUS_META[task.status].badgeClass"
              >
                {{ TASK_STATUS_META[task.status].label }}
              </span>
              <span class="text-xs font-semibold text-amber-600 dark:text-amber-400">
                Vence: {{ task.due_date }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
