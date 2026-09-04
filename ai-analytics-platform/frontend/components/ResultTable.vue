<script setup lang="ts">
const props = defineProps<{ rows: Record<string, unknown>[] }>()

const columns = computed(() => (props.rows.length ? Object.keys(props.rows[0]) : []))

function short(col: string) {
  // Cube отдаёт имена вида "forecast_results.status" - показываем короткий хвост.
  return col.split('.').pop() || col
}
</script>

<template>
  <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-800">
    <table class="w-full text-sm">
      <thead class="bg-gray-50 dark:bg-gray-900">
        <tr>
          <th
            v-for="col in columns"
            :key="col"
            class="px-3 py-2 text-left font-medium text-gray-500 dark:text-gray-400"
          >
            {{ short(col) }}
          </th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
        <tr v-for="(row, i) in rows" :key="i">
          <td v-for="col in columns" :key="col" class="px-3 py-2 tabular-nums">
            {{ row[col] }}
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
