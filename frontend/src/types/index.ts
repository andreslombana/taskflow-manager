export type UserRole = 'admin' | 'member'

export interface User {
  id: number
  name: string
  email: string
  role: UserRole
  avatar: string | null
  created_at?: string
}

export type ProjectStatus = 'activo' | 'archivado'

export interface Project {
  id: number
  name: string
  description: string | null
  status: ProjectStatus
  owner_id: number
  owner?: Pick<User, 'id' | 'name' | 'email' | 'role'>
  tasks_count?: number
  tasks?: Task[]
  created_at: string
  updated_at: string
}

export interface ProjectPayload {
  name: string
  description: string
  status: ProjectStatus
}

export type TaskStatus = 'pendiente' | 'en_progreso' | 'en_revision' | 'completada'
export type TaskPriority = 'baja' | 'media' | 'alta' | 'crítica'

export interface Comment {
  id: number
  body: string
  task_id: number
  user_id: number
  user?: Pick<User, 'id' | 'name' | 'email' | 'role'>
  created_at: string
}

export interface ActivityLog {
  id: number
  task_id: number
  user_id: number | null
  from_status: TaskStatus
  to_status: TaskStatus
  description: string | null
  user?: Pick<User, 'id' | 'name' | 'email' | 'role'> | null
  created_at: string
}

export interface Task {
  id: number
  title: string
  description: string | null
  status: TaskStatus
  priority: TaskPriority
  project_id: number
  assigned_to: number | null
  due_date: string | null
  completed_at: string | null
  allowed_next_statuses: TaskStatus[]
  comments_count?: number
  project?: Pick<Project, 'id' | 'name' | 'status'>
  assignee?: Pick<User, 'id' | 'name' | 'email' | 'role'> | null
  comments?: Comment[]
  activity_logs?: ActivityLog[]
  created_at: string
  updated_at: string
}

export interface TaskPayload {
  title: string
  description: string
  priority: TaskPriority
  project_id: number
  assigned_to: number | null
  due_date: string | null
}

export interface TaskFilters {
  status: TaskStatus | ''
  priority: TaskPriority | ''
  project_id: number | ''
  assigned_to: number | ''
  search: string
}

export interface PaginatedResponse<T> {
  current_page: number
  data: T[]
  last_page: number
  per_page: number
  total: number
}

export interface DashboardSummary {
  total_projects: number
  total_tasks: number
  by_status: Record<TaskStatus, number>
  by_priority: Record<TaskPriority, number>
}

export interface DashboardResponse {
  summary: DashboardSummary
  upcoming_tasks: Task[]
}

export interface LoginCredentials {
  email: string
  password: string
}

export interface AuthResponse {
  access_token: string
  token_type: string
  expires_in: number
  user: User
}

export const TASK_STATUS_META: Record<
  TaskStatus,
  { label: string; badgeClass: string; columnClass: string }
> = {
  pendiente: {
    label: 'Pendiente',
    badgeClass: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
    columnClass: 'border-t-slate-400',
  },
  en_progreso: {
    label: 'En progreso',
    badgeClass: 'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300',
    columnClass: 'border-t-blue-500',
  },
  en_revision: {
    label: 'En revisión',
    badgeClass: 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
    columnClass: 'border-t-amber-500',
  },
  completada: {
    label: 'Completada',
    badgeClass: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
    columnClass: 'border-t-emerald-500',
  },
}

export const TASK_PRIORITY_META: Record<TaskPriority, { label: string; badgeClass: string }> = {
  baja: {
    label: 'Baja',
    badgeClass: 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
  },
  media: {
    label: 'Media',
    badgeClass: 'bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300',
  },
  alta: {
    label: 'Alta',
    badgeClass: 'bg-orange-100 text-orange-700 dark:bg-orange-950 dark:text-orange-300',
  },
  crítica: {
    label: 'Crítica',
    badgeClass: 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300',
  },
}
