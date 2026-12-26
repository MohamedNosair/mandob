<script setup lang="ts">
import { ref } from 'vue'
import QrCode from './QrCode.vue'
import { apiSend } from '@/services/apiClient'
import AppDialog from '@/shared/components/AppDialog.vue'
import FormField from '@/shared/components/FormField.vue'
import PasswordField from '@/shared/components/PasswordField.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useSubmit } from '@/shared/composables/useSubmit'

const emit = defineEmits<{ close: []; changed: [] }>()
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()

const password = ref('')
const code = ref('')
const setup = ref<{ secret: string; uri: string } | null>(null)
const recoveryCodes = ref<string[]>([])

const start = () =>
  submit(async () => {
    setup.value = await apiSend('POST', 'admin/second-factor', { current_password: password.value })
  })

async function confirm() {
  const isOn = await submit(async () => {
    recoveryCodes.value = (await apiSend<{ recovery_codes: string[] }>('POST', 'admin/second-factor/confirmation', { code: code.value })).recovery_codes
  })
  // The list behind is told at once: closing this dialog any way must not leave it saying "off".
  if (isOn) emit('changed')
}
</script>

<template>
  <AppDialog :title="$t('secondFactor.title')" @close="emit('close')">
    <form v-if="!setup" class="flex flex-col gap-4" novalidate @submit.prevent="start">
      <p class="leading-relaxed">{{ $t('secondFactor.needsApp') }}</p>
      <PasswordField v-model="password" :label="$t('account.currentPassword')" :error="fieldErrors.current_password?.[0]" autocomplete="current-password" />
      <SubmitRow :label="$t('common.next')" :is-submitting="isSubmitting" :error-key="errorKey" />
    </form>

    <form v-else-if="!recoveryCodes.length" class="flex flex-col gap-4" novalidate @submit.prevent="confirm">
      <p class="leading-relaxed">{{ $t('secondFactor.scan') }}</p>
      <QrCode :text="setup.uri" :label="$t('secondFactor.qr')" class="mx-auto w-48" />
      <a :href="setup.uri" class="btn btn-plain">{{ $t('secondFactor.openApp') }}</a>
      <p class="text-sm text-muted">
        {{ $t('secondFactor.typeKey') }}
        <bdi dir="ltr" class="mt-1 block select-all text-center font-semibold tracking-wider text-ink">{{ setup.secret.match(/.{1,4}/g)?.join(' ') }}</bdi>
      </p>
      <FormField v-slot="field" :label="$t('secondFactor.firstCode')" :error="fieldErrors.code?.[0]">
        <input v-bind="field" v-model="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" dir="ltr" class="field text-lg font-semibold tracking-widest" />
      </FormField>
      <SubmitRow :label="$t('secondFactor.turnOn')" :is-submitting="isSubmitting" :error-key="errorKey" />
    </form>

    <div v-else class="flex flex-col gap-4">
      <p role="status" class="notice bg-ok/10 text-ok">{{ $t('secondFactor.isOnNow') }}</p>
      <p class="leading-relaxed">{{ $t('secondFactor.keepCodes') }}</p>
      <ul dir="ltr" class="grid select-all grid-cols-2 gap-2 rounded-xl bg-canvas p-4 text-center font-semibold tracking-wider">
        <li v-for="recovery in recoveryCodes" :key="recovery">{{ recovery }}</li>
      </ul>
      <button type="button" class="btn btn-main" @click="emit('close')">{{ $t('secondFactor.savedCodes') }}</button>
    </div>
  </AppDialog>
</template>
