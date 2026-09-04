<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{
  role: 'user' | 'assistant'
  text: string
  visualization?: 'bar' | 'pie' | 'table'
  data?: Record<string, unknown>[]
  dimensionKey?: string
  measureKey?: string
  error?: boolean
}>()

const chartData = computed(() => {
  if (!props.data || !props.dimensionKey || !props.measureKey) return null
  return {
    labels: props.data.map((r) => String(r[props.dimensionKey!] ?? '—')),
    values: props.data.map((r) => Number(r[props.measureKey!] ?? 0)),
  }
})

const showChart = computed(
  () => (props.visualization === 'bar' || props.visualization === 'pie') && !!chartData.value?.labels.length
)
const showTable = computed(
  () => props.visualization === 'table' || (!showChart.value && !!props.data?.length)
)
</script>

<template>
  <div class="flex" :class="role === 'user' ? 'justify-end' : 'justify-start'">
    <div
      class="max-w-[85%] rounded-2xl px-4 py-3"
      :class="
        role === 'user'
          ? 'bg-indigo-600 text-white'
          : error
            ? 'bg-red-50 text-red-700 dark:bg-red-950/40 dark:text-red-300'
            : 'bg-white text-gray-900 dark:bg-gray-900 dark:text-gray-100 border border-gray-200 dark:border-gray-800'
      "
    >
      <p class="whitespace-pre-wrap text-sm leading-relaxed">{{ text }}</p>

      <div v-if="showChart" class="mt-3">
        <ChartView :type="visualization as 'bar' | 'pie'" :labels="chartData!.labels" :values="chartData!.values" />
      </div>
      <div v-else-if="showTable" class="mt-3">
        <ResultTable :rows="data!" />
      </div>
    </div>
  </div>
</template>
