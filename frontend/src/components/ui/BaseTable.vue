<script setup lang="ts" generic="T extends object">
export interface TableColumn {
  key: string
  label: string
  class?: string
}

interface Props {
  columns: TableColumn[]
  items: T[]
  loading?: boolean
  emptyMessage?: string
  rowKey?: string
}

withDefaults(defineProps<Props>(), {
  loading: false,
  emptyMessage: 'No se encontraron registros para mostrar.',
  rowKey: 'id',
})

function getCellValue(item: T, key: string): unknown {
  return (item as Record<string, unknown>)[key]
}
</script>

<template>
  <div
    class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900"
  >
    <div class="overflow-x-auto">
      <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800">
        <thead class="bg-slate-50 dark:bg-slate-800/60">
          <tr>
            <th
              v-for="col in columns"
              :key="col.key"
              scope="col"
              class="px-4 py-3 text-left text-xs font-semibold tracking-wider text-slate-600 uppercase dark:text-slate-300"
              :class="col.class"
            >
              {{ col.label }}
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
          <template v-if="loading">
            <tr v-for="n in 4" :key="n">
              <td v-for="col in columns" :key="col.key" class="px-4 py-3.5">
                <div class="h-4 w-3/4 animate-pulse rounded bg-slate-200 dark:bg-slate-800" />
              </td>
            </tr>
          </template>

          <tr v-else-if="items.length === 0">
            <td
              :colspan="columns.length"
              class="px-4 py-10 text-center text-sm text-slate-500 dark:text-slate-400"
            >
              {{ emptyMessage }}
            </td>
          </tr>

          <tr
            v-for="(item, index) in items"
            v-else
            :key="String(getCellValue(item, rowKey) ?? index)"
            class="transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
          >
            <td
              v-for="col in columns"
              :key="col.key"
              class="px-4 py-3.5 text-sm text-slate-700 dark:text-slate-200"
              :class="col.class"
            >
              <slot :name="`cell-${col.key}`" :item="item">
                {{ getCellValue(item, col.key) ?? '-' }}
              </slot>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
