<script setup lang="ts">
import { ref } from 'vue'
import TurnOffSecondFactor from './TurnOffSecondFactor.vue'
import TurnOnSecondFactor from './TurnOnSecondFactor.vue'
import { apiGet } from '@/services/apiClient'
import LoadState from '@/shared/components/LoadState.vue'
import { useLoad } from '@/shared/composables/useLoad'

const { data: factor, errorKey, isLoading, reload } = useLoad(() => apiGet<{ is_on: boolean; recovery_codes_left: number }>('admin/second-factor'))
const open = ref<'on' | 'off' | null>(null)
</script>

<template>
  <div class="rounded-2xl bg-paper p-6">
    <h2 class="text-lg font-semibold">{{ $t('secondFactor.title') }}</h2>
    <LoadState :is-loading="isLoading" :error-key="errorKey" :is-empty="false" empty="" @retry="reload" />
    <template v-if="factor">
      <p class="mt-2 leading-relaxed text-muted">{{ $t('secondFactor.why') }}</p>
      <p class="notice mt-4" :class="factor.is_on ? 'bg-ok/10 text-ok' : 'bg-wait/10 text-wait'">
        {{ factor.is_on ? $t('secondFactor.isOn') : $t('secondFactor.isOff') }}
        <span v-if="factor.is_on" class="block font-normal">{{ $t('secondFactor.codesLeft', factor.recovery_codes_left) }}</span>
      </p>
      <button v-if="factor.is_on" type="button" class="btn btn-plain mt-4 w-full" @click="open = 'off'">{{ $t('secondFactor.turnOff') }}</button>
      <button v-else type="button" class="btn btn-main mt-4 w-full" @click="open = 'on'">{{ $t('secondFactor.turnOn') }}</button>
    </template>
    <TurnOnSecondFactor v-if="open === 'on'" @close="open = null" @changed="reload" />
    <TurnOffSecondFactor v-if="open === 'off'" @close="open = null" @changed="reload" />
  </div>
</template>
