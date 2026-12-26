<script setup lang="ts">
import { divIcon, layerGroup, map as createMap, marker, tileLayer, type Map } from 'leaflet'
import { onBeforeUnmount, onMounted, useTemplateRef, watch } from 'vue'
import type { Place } from './places'
import 'leaflet/dist/leaflet.css'

const props = defineProps<{ places: Place[]; selectedKey?: string }>()
const emit = defineEmits<{ select: [key: string] }>()

const TILES = import.meta.env.VITE_MAP_TILES_URL ?? 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'
const ICON_SIZE = 36
const MAX_ZOOM = 19
const CLOSE_UP_ZOOM = 16

const element = useTemplateRef('element')
const markers = layerGroup()
let map: Map | undefined

function draw() {
  markers.clearLayers()
  for (const { key, latitude, longitude, label, count } of props.places) {
    const className = `map-pin${key === props.selectedKey ? ' map-pin-selected' : ''}`
    marker([latitude, longitude], { icon: divIcon({ className, html: count > 1 ? String(count) : '', iconSize: [ICON_SIZE, ICON_SIZE] }), title: label, alt: label })
      .on('click', () => emit('select', key))
      .addTo(markers)
  }
}

function showAll() {
  if (props.places.length) map?.fitBounds(props.places.map(({ latitude, longitude }) => [latitude, longitude]), { padding: [ICON_SIZE, ICON_SIZE], maxZoom: CLOSE_UP_ZOOM })
}

onMounted(() => {
  if (!element.value) return
  map = createMap(element.value, { attributionControl: true, scrollWheelZoom: false })
  tileLayer(TILES, { maxZoom: MAX_ZOOM, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' }).addTo(map)
  markers.addTo(map)
  draw()
  showAll()
})
onBeforeUnmount(() => map?.remove())

watch(() => props.places, () => {
  draw()
  showAll()
})
watch(() => props.selectedKey, draw)
</script>

<template>
  <!-- Leaflet lays its tiles out from left to right. "isolate" keeps its layers below the app's own. -->
  <div ref="element" dir="ltr" class="isolate w-full" />
</template>

<style>
.map-pin {
  display: grid;
  place-items: center;
  border: 3px solid var(--color-paper);
  border-radius: 50%;
  background: var(--color-pine);
  color: var(--color-paper);
  font: 600 0.875rem var(--font-sans);
  box-shadow: 0 1px 4px rgb(0 0 0 / 40%);
}

.map-pin-selected {
  background: var(--color-marigold);
  color: var(--color-ink);
}
</style>
