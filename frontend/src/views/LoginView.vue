<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ShieldCheck, User as UserIcon } from 'lucide-vue-next'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import { extractApiError } from '@/services/api'

const router = useRouter()
const authStore = useAuthStore()
const uiStore = useUiStore()

const form = reactive({
  email: '',
  password: '',
})

const errors = reactive({
  email: '',
  password: '',
})

const serverError = ref('')

function validateClient(): boolean {
  serverError.value = ''
  errors.email = ''
  errors.password = ''

  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
  if (!form.email.trim()) {
    errors.email = 'El correo electrónico es obligatorio.'
  } else if (!emailRegex.test(form.email)) {
    errors.email = 'Ingresa un correo electrónico válido.'
  }

  if (!form.password) {
    errors.password = 'La contraseña es obligatoria.'
  } else if (form.password.length < 6) {
    errors.password = 'La contraseña debe tener al menos 6 caracteres.'
  }

  return !errors.email && !errors.password
}

function fillDemoAccount(email: string): void {
  form.email = email
  form.password = 'Password123!'
  errors.email = ''
  errors.password = ''
  serverError.value = ''
}

async function handleLogin(): Promise<void> {
  if (!validateClient()) return

  try {
    await authStore.login({
      email: form.email.trim(),
      password: form.password,
    })
    uiStore.notify(`Bienvenido, ${authStore.user?.name ?? 'usuario'}.`, 'success')
    await router.push('/')
  } catch (error) {
    serverError.value = extractApiError(error)
  }
}
</script>

<template>
  <div class="flex min-h-screen items-center justify-center bg-slate-100 px-4 dark:bg-slate-950">
    <div
      class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-xl dark:border-slate-800 dark:bg-slate-900"
    >
      <div class="mb-6 text-center">
        <div
          class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-600 text-xl font-bold text-white"
        >
          T
        </div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">TaskFlow Task Manager</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
          Inicia sesión para gestionar proyectos y tareas
        </p>
      </div>

      <div
        v-if="serverError"
        class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-300"
      >
        {{ serverError }}
      </div>

      <form class="space-y-4" novalidate @submit.prevent="handleLogin">
        <BaseInput
          v-model="form.email"
          type="email"
          label="Correo electrónico"
          placeholder="admin@taskflow.com.co"
          :error="errors.email"
          required
        />

        <BaseInput
          v-model="form.password"
          type="password"
          label="Contraseña"
          placeholder="••••••••"
          :error="errors.password"
          required
        />

        <BaseButton type="submit" class="w-full" size="lg" :loading="authStore.loading">
          Iniciar sesión
        </BaseButton>
      </form>

      <div class="mt-6 border-t border-slate-200 pt-5 dark:border-slate-800">
        <p class="mb-2.5 text-center text-xs font-medium text-slate-500 dark:text-slate-400">
          Credenciales de demostración (1 clic):
        </p>
        <div class="grid grid-cols-2 gap-2">
          <button
            type="button"
            class="flex cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
            @click="fillDemoAccount('admin@taskflow.com.co')"
          >
            <ShieldCheck class="h-3.5 w-3.5 text-indigo-600" />
            Admin
          </button>
          <button
            type="button"
            class="flex cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
            @click="fillDemoAccount('carlos@taskflow.com.co')"
          >
            <UserIcon class="h-3.5 w-3.5 text-emerald-600" />
            Member
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
