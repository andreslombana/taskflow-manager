<script setup lang="ts">
import { CheckCircle2, AlertCircle, Info, X } from 'lucide-vue-next'
import { useUiStore } from '@/stores/ui'

const uiStore = useUiStore()
</script>

<template>
  <div class="fixed right-4 bottom-4 z-50 flex w-full max-w-sm flex-col gap-2">
    <div
      v-for="toast in uiStore.notifications"
      :key="toast.id"
      class="flex items-start gap-3 rounded-xl border p-3.5 shadow-lg transition"
      :class="{
        'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-100':
          toast.type === 'success',
        'border-rose-200 bg-rose-50 text-rose-900 dark:border-rose-800 dark:bg-rose-950 dark:text-rose-100':
          toast.type === 'error',
        'border-slate-200 bg-white text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100':
          toast.type === 'info',
      }"
    >
      <CheckCircle2
        v-if="toast.type === 'success'"
        class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400"
      />
      <AlertCircle
        v-else-if="toast.type === 'error'"
        class="mt-0.5 h-5 w-5 shrink-0 text-rose-600 dark:text-rose-400"
      />
      <Info v-else class="mt-0.5 h-5 w-5 shrink-0 text-indigo-600 dark:text-indigo-400" />

      <p class="flex-1 text-sm font-medium">{{ toast.message }}</p>

      <button
        type="button"
        class="cursor-pointer rounded p-0.5 opacity-70 hover:opacity-100"
        @click="uiStore.removeNotification(toast.id)"
      >
        <X class="h-4 w-4" />
      </button>
    </div>
  </div>
</template>
