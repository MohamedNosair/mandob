<script setup lang="ts">
import type { Photo } from '@/services/records'

/** isOptional: a cash sale, where a missing photo is not a gap. */
defineProps<{ photos: Photo[]; isOptional: boolean }>()
const TYPES: Photo['type'][] = ['paper_invoice', 'place']
</script>

<template>
  <div class="grid grid-cols-2 gap-3">
    <figure v-for="type in TYPES" :key="type" class="min-w-0">
      <template v-for="photo in photos.filter((candidate) => candidate.type === type)" :key="photo.url">
        <a :href="photo.url" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-xl bg-canvas">
          <img :src="photo.url" :alt="$t(`invoices.photos.${type}`)" loading="lazy" class="aspect-[3/4] w-full object-cover" />
        </a>
      </template>
      <div v-if="!photos.some((photo) => photo.type === type)" class="grid aspect-[3/4] place-items-center rounded-xl border border-dashed border-line p-3 text-center text-sm text-muted">{{ $t(isOptional ? 'invoices.noPhoto' : 'invoices.photoNotReceived') }}</div>
      <figcaption class="mt-1 text-sm text-muted">{{ $t(`invoices.photos.${type}`) }}</figcaption>
    </figure>
  </div>
</template>
