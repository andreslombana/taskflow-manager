import { reactive, ref } from 'vue'
import { defineStore } from 'pinia'
import api from '@/services/api'
import type { PaginatedResponse, Task, TaskFilters, TaskPayload, TaskStatus, User } from '@/types'

export const useTasksStore = defineStore('tasks', () => {
  const tasks = ref<Task[]>([])
  const users = ref<User[]>([])
  const loading = ref(false)
  const pagination = reactive({
    currentPage: 1,
    lastPage: 1,
    total: 0,
  })

  const filters = reactive<TaskFilters>({
    status: '',
    priority: '',
    project_id: '',
    assigned_to: '',
    search: '',
  })

  async function fetchUsers(): Promise<void> {
    if (users.value.length > 0) return
    const { data } = await api.get<{ data: User[] }>('/users')
    users.value = data.data
  }

  async function fetchTasks(page = 1): Promise<void> {
    loading.value = true
    try {
      const params: Record<string, string | number> = { page, per_page: 20 }
      if (filters.status) params.status = filters.status
      if (filters.priority) params.priority = filters.priority
      if (filters.project_id) params.project_id = filters.project_id
      if (filters.assigned_to) params.assigned_to = filters.assigned_to
      if (filters.search.trim()) params.search = filters.search.trim()

      const { data } = await api.get<PaginatedResponse<Task>>('/tasks', { params })
      tasks.value = data.data
      pagination.currentPage = data.current_page
      pagination.lastPage = data.last_page
      pagination.total = data.total
    } finally {
      loading.value = false
    }
  }

  async function fetchTaskDetail(taskId: number): Promise<Task> {
    const { data } = await api.get<{ data: Task }>(`/tasks/${taskId}`)
    return data.data
  }

  async function createTask(payload: TaskPayload): Promise<Task> {
    const { data } = await api.post<{ data: Task }>('/tasks', payload)
    return data.data
  }

  async function updateTask(taskId: number, payload: Partial<TaskPayload>): Promise<Task> {
    const { data } = await api.put<{ data: Task }>(`/tasks/${taskId}`, payload)
    return data.data
  }

  async function changeTaskStatus(taskId: number, status: TaskStatus): Promise<Task> {
    const { data } = await api.patch<{ data: Task }>(`/tasks/${taskId}/status`, { status })
    return data.data
  }

  async function deleteTask(taskId: number): Promise<void> {
    await api.delete(`/tasks/${taskId}`)
  }

  async function addComment(taskId: number, body: string): Promise<void> {
    await api.post(`/tasks/${taskId}/comments`, { body })
  }

  async function downloadCsv(): Promise<void> {
    const params: Record<string, string | number> = {}
    if (filters.status) params.status = filters.status
    if (filters.priority) params.priority = filters.priority
    if (filters.project_id) params.project_id = filters.project_id
    if (filters.assigned_to) params.assigned_to = filters.assigned_to
    if (filters.search.trim()) params.search = filters.search.trim()

    const response = await api.get('/tasks/export/csv', {
      params,
      responseType: 'blob',
    })

    const url = window.URL.createObjectURL(new Blob([response.data]))
    const link = document.createElement('a')
    link.href = url
    link.setAttribute('download', `tareas-taskflow-${new Date().toISOString().slice(0, 10)}.csv`)
    document.body.appendChild(link)
    link.click()
    link.remove()
    window.URL.revokeObjectURL(url)
  }

  function resetFilters(): void {
    filters.status = ''
    filters.priority = ''
    filters.project_id = ''
    filters.assigned_to = ''
    filters.search = ''
  }

  return {
    tasks,
    users,
    loading,
    pagination,
    filters,
    fetchUsers,
    fetchTasks,
    fetchTaskDetail,
    createTask,
    updateTask,
    changeTaskStatus,
    deleteTask,
    addComment,
    downloadCsv,
    resetFilters,
  }
})
