<script setup lang="ts">
import { onMounted, onUnmounted, ref, watch } from 'vue'
import * as echarts from 'echarts'

const props = defineProps<{
  type: 'bar' | 'pie'
  labels: string[]
  values: number[]
}>()

const el = ref<HTMLDivElement | null>(null)
let chart: echarts.ECharts | null = null

function render() {
  if (!chart) return

  const isDark = document.documentElement.classList.contains('dark')
  const ink = isDark ? '#E7EEEC' : '#1F2937'
  const grid = isDark ? '#2A3733' : '#E5E7EB'
  const accent = '#4F46E5'

  const common = {
    textStyle: { color: ink, fontFamily: 'inherit' },
    tooltip: { trigger: props.type === 'pie' ? 'item' : 'axis' },
  }

  chart.setOption(
    props.type === 'pie'
      ? {
          ...common,
          series: [
            {
              type: 'pie',
              radius: ['40%', '70%'],
              data: props.labels.map((name, i) => ({ name, value: props.values[i] })),
              label: { color: ink },
              itemStyle: { borderColor: isDark ? '#182220' : '#fff', borderWidth: 2 },
            },
          ],
        }
      : {
          ...common,
          grid: { left: 8, right: 16, top: 24, bottom: 8, containLabel: true },
          xAxis: {
            type: 'category',
            data: props.labels,
            axisLine: { lineStyle: { color: grid } },
            axisLabel: { color: ink },
          },
          yAxis: {
            type: 'value',
            splitLine: { lineStyle: { color: grid } },
            axisLabel: { color: ink },
          },
          series: [
            {
              type: 'bar',
              data: props.values,
              itemStyle: { color: accent, borderRadius: [4, 4, 0, 0] },
              barMaxWidth: 48,
            },
          ],
        }
  )
}

onMounted(() => {
  if (!el.value) return
  chart = echarts.init(el.value)
  render()

  const resize = () => chart?.resize()
  window.addEventListener('resize', resize)
  onUnmounted(() => {
    window.removeEventListener('resize', resize)
    chart?.dispose()
  })
})

watch(() => [props.labels, props.values, props.type], render, { deep: true })
</script>

<template>
  <div ref="el" class="h-64 w-full" role="img" :aria-label="`График (${type}) по ${labels.length} значениям`" />
</template>
