<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import {
  LayoutDashboard,
  FolderKanban,
  CheckSquare,
  Sun,
  Moon,
  LogOut,
  Menu,
  X,
  ShieldCheck,
  User as UserIcon,
} from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const uiStore = useUiStore()
const mobileMenuOpen = ref(false)

const navItems = [
  { name: 'dashboard', label: 'Dashboard', to: '/', icon: LayoutDashboard },
  { name: 'projects', label: 'Proyectos', to: '/projects', icon: FolderKanban },
  { name: 'tasks', label: 'Tareas', to: '/tasks', icon: CheckSquare },
]

async function handleLogout(): Promise<void> {
  await authStore.logout()
  uiStore.notify('Sesión cerrada correctamente.', 'info')
  await router.push('/login')
}
</script>

<template>
  <div class="min-h-screen bg-slate-50 dark:bg-slate-950">
    <header
      class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur-md dark:border-slate-800 dark:bg-slate-900/90"
    >
      <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <div class="flex items-center gap-6">
          <RouterLink to="/" class="flex items-center gap-2.5">
            <div
              class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 font-bold text-white"
            >
              T
            </div>
            <span class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
              TaskFlow <span class="font-normal text-indigo-600 dark:text-indigo-400">Tasks</span>
            </span>
          </RouterLink>

          <nav class="hidden items-center gap-1 md:flex">
            <RouterLink
              v-for="item in navItems"
              :key="item.name"
              :to="item.to"
              class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition"
              :class="
                route.path === item.to || (item.to !== '/' && route.path.startsWith(item.to))
                  ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300'
                  : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'
              "
            >
              <component :is="item.icon" class="h-4 w-4" />
              {{ item.label }}
            </RouterLink>
          </nav>
        </div>

        <div class="hidden items-center gap-3 md:flex">
          <button
            type="button"
            class="cursor-pointer rounded-lg border border-slate-200 p-2 text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
            :title="uiStore.isDark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
            @click="uiStore.toggleDarkMode"
          >
            <Sun v-if="uiStore.isDark" class="h-4 w-4 text-amber-400" />
            <Moon v-else class="h-4 w-4" />
          </button>

          <div
            v-if="authStore.user"
            class="flex items-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 dark:border-slate-800 dark:bg-slate-800/60"
          >
            <ShieldCheck
              v-if="authStore.isAdmin"
              class="h-4 w-4 text-indigo-600 dark:text-indigo-400"
            />
            <UserIcon v-else class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
            <div class="text-xs">
              <p class="font-semibold text-slate-900 dark:text-white">
                {{ authStore.user.name }}
              </p>
              <p class="text-slate-500 uppercase dark:text-slate-400">
                {{ authStore.user.role }}
              </p>
            </div>
          </div>

          <button
            type="button"
            class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/50"
            @click="handleLogout"
          >
            <LogOut class="h-4 w-4" />
            Salir
          </button>
        </div>

        <button
          type="button"
          class="rounded-lg p-2 text-slate-600 md:hidden dark:text-slate-300"
          @click="mobileMenuOpen = !mobileMenuOpen"
        >
          <X v-if="mobileMenuOpen" class="h-6 w-6" />
          <Menu v-else class="h-6 w-6" />
        </button>
      </div>

      <div
        v-if="mobileMenuOpen"
        class="border-t border-slate-200 bg-white px-4 py-3 md:hidden dark:border-slate-800 dark:bg-slate-900"
      >
        <div class="flex flex-col gap-1">
          <RouterLink
            v-for="item in navItems"
            :key="item.name"
            :to="item.to"
            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-slate-700 dark:text-slate-200"
            @click="mobileMenuOpen = false"
          >
            <component :is="item.icon" class="h-4 w-4" />
            {{ item.label }}
          </RouterLink>
          <div
            class="mt-2 flex items-center justify-between border-t border-slate-200 pt-2 dark:border-slate-800"
          >
            <button
              type="button"
              class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300"
              @click="uiStore.toggleDarkMode"
            >
              <Sun v-if="uiStore.isDark" class="h-4 w-4 text-amber-400" />
              <Moon v-else class="h-4 w-4" />
              {{ uiStore.isDark ? 'Modo claro' : 'Modo oscuro' }}
            </button>
            <button
              type="button"
              class="flex items-center gap-1.5 text-sm font-medium text-rose-600 dark:text-rose-400"
              @click="handleLogout"
            >
              <LogOut class="h-4 w-4" />
              Salir
            </button>
          </div>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
      <slot />
    </main>
  </div>
</template>
