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
        label: 'New registrations',
        data: props.items.map((item) => item.count),
        backgroundColor: '#3f8a5c',
        hoverBackgroundColor: '#23573a',
        borderRadius: 8,
        maxBarThickness: 42,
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
    type: 'bar',
    data: buildData(),
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#14231a',
          padding: 10,
          displayColors: false,
          callbacks: {
            label: (context) => `${context.parsed.y} registration${context.parsed.y === 1 ? '' : 's'}`,
          },
        },
      },
      scales: {
        x: {
          grid: { display: false },
          border: { display: false },
          ticks: { color: '#5b6b60', font: { size: 11, weight: '600' } },
        },
        y: {
          beginAtZero: true,
          ticks: { precision: 0, color: '#5b6b60', font: { size: 11 } },
          grid: { color: '#f0ece2' },
          border: { display: false },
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
    <canvas ref="canvas" role="img" aria-label="Bar chart of new user registrations over the last six months"></canvas>
  </div>
</template>
