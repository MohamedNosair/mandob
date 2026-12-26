<script setup lang="ts">
import { ref } from 'vue'
import AreaForm from './AreaForm.vue'
import { apiGet } from '@/services/apiClient'
import type { Area } from '@/services/records'
import AppIcon from '@/shared/components/AppIcon.vue'
import LoadState from '@/shared/components/LoadState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { useLoad } from '@/shared/composables/useLoad'

const { data: areas, errorKey, isLoading, reload } = useLoad(() => apiGet<Area[]>('admin/areas'))
/** Null while adding a new one. */
const edited = ref<Area | null>()

function onSaved() {
  edited.value = undefined
  void reload()
}
</script>

<template>
  <section>
    <PageHeader :title="$t('areas.title')" :hint="$t('areas.hint')">
      <button type="button" class="btn btn-main" @click="edited = null"><AppIcon name="add" />{{ $t('areas.add') }}</button>
    </PageHeader>
    <LoadState :is-loading="isLoading" :error-key="errorKey" :is-empty="!areas?.length" :empty="$t('areas.empty')" @retry="reload" />
    <ul v-if="areas?.length" class="divide-y divide-line overflow-hidden rounded-2xl bg-paper">
      <li v-for="area in areas" :key="area.id">
        <button type="button" class="min-h-16 w-full px-5 py-3 text-start hover:bg-canvas/60" @click="edited = area">
          <span dir="auto" class="typed-name block font-semibold">{{ area.name }}</span>
        </button>
      </li>
    </ul>
    <AreaForm v-if="edited !== undefined" :area="edited" @close="edited = undefined" @saved="onSaved" />
  </section>
</template>
