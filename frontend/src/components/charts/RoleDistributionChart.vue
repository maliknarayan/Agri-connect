<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import Chart from 'chart.js/auto'

const props = defineProps({
  items: { type: Array, default: () => [] },
})

const canvas = ref(null)
let chart = null

function buildData() {
  return {
    labels: props.items.map((item) => item.label),
    datasets: [
      {
        data: props.items.map((item) => item.value),
        backgroundColor: props.items.map((item) => item.color),
        borderColor: '#ffffff',
        borderWidth: 3,
        hoverOffset: 6,
      },
    ],
  }
}

function update() {
  if (!chart) return
  chart.data = buildData()
  chart.update()
}

onMounted(() => {
  if (!canvas.value) return

  chart = new Chart(canvas.value, {
    type: 'doughnut',
    data: buildData(),
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '68%',
      plugins: {
        legend: {
          position: 'bottom',
          labels: {
            usePointStyle: true,
            pointStyle: 'circle',
            boxWidth: 8,
            boxHeight: 8,
            padding: 14,
            color: '#39342c',
            font: { size: 12, weight: '600' },
          },
        },
        tooltip: {
          backgroundColor: '#14231a',
          padding: 10,
          callbacks: {
            label: (context) => ` ${context.label}: ${context.parsed} user${context.parsed === 1 ? '' : 's'}`,
          },
        },
      },
    },
  })
})

watch(() => props.items, update, { deep: true })

onBeforeUnmount(() => {
  chart?.destroy()
  chart = null
})
</script>

<template>
  <div class="relative h-64">
    <canvas ref="canvas" role="img" aria-label="Doughnut chart showing the distribution of users by role"></canvas>
  </div>
</template>
