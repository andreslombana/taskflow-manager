import { ref } from 'vue'
import { defineStore } from 'pinia'

export interface ToastNotification {
  id: number
  type: 'success' | 'error' | 'info'
  message: string
}

export const useUiStore = defineStore('ui', () => {
  const isDark = ref(localStorage.getItem('taskflow_theme') === 'dark')
  const notifications = ref<ToastNotification[]>([])
  let nextId = 1

  function applyTheme(): void {
    document.documentElement.classList.toggle('dark', isDark.value)
  }

  function toggleDarkMode(): void {
    isDark.value = !isDark.value
    localStorage.setItem('taskflow_theme', isDark.value ? 'dark' : 'light')
    applyTheme()
  }

  function notify(message: string, type: ToastNotification['type'] = 'info'): void {
    const id = nextId++
    notifications.value.push({ id, type, message })
    window.setTimeout(() => {
      removeNotification(id)
    }, 4200)
  }

  function removeNotification(id: number): void {
    notifications.value = notifications.value.filter((n) => n.id !== id)
  }

  applyTheme()

  return {
    isDark,
    notifications,
    toggleDarkMode,
    notify,
    removeNotification,
  }
})
