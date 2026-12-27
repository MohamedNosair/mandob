<script setup lang="ts">
import { computed, ref } from 'vue'
import { apiSend } from '@/services/apiClient'
import type { CompanyAdmin } from '@/services/records'
import ConfirmDialog from '@/shared/components/ConfirmDialog.vue'

const props = defineProps<{ companyId: number; admin: CompanyAdmin }>()
const emit = defineEmits<{ changed: [] }>()
const isChanging = ref(false)
const change = computed(() => (props.admin.may_sell ? 'stopSelling' : 'letSell'))
const save = () => apiSend('PUT', `platform/companies/${props.companyId}/admins/${props.admin.id}/selling`, { may_sell: !props.admin.may_sell })

function onDone() {
  isChanging.value = false
  emit('changed')
}
</script>

<template>
  <div class="mb-2">
    <p class="flex flex-wrap gap-x-2"><bdi class="font-semibold">{{ admin.name }}</bdi><bdi dir="ltr" class="text-muted">{{ admin.phone }}</bdi></p>
    <p class="flex flex-wrap items-center gap-x-1 text-sm text-muted">
      {{ $t(`platform.kind.${admin.may_sell ? 'sells' : 'only'}`) }}
      <button type="button" class="text-action" :aria-label="$t(`platform.kind.${change}Title`, { name: admin.name })" @click="isChanging = true">{{ $t('platform.kind.change') }}</button>
    </p>
    <ConfirmDialog
      v-if="isChanging"
      :title="$t(`platform.kind.${change}Title`, { name: admin.name })"
      :text="$t(`platform.kind.${change}Hint`)"
      :confirm="$t(`platform.kind.${change}`)"
      :action="save"
      @close="isChanging = false"
      @done="onDone"
    />
  </div>
</template>
