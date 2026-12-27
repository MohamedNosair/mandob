<script setup lang="ts">
import { reactive, ref } from 'vue'
import SecondFactorCard from './SecondFactorCard.vue'
import SubscriptionCard from './SubscriptionCard.vue'
import LogOutButton from '@/features/auth/LogOutButton.vue'
import { useSessionStore } from '@/features/auth/sessionStore'
import { apiSend } from '@/services/apiClient'
import PageHeader from '@/shared/components/PageHeader.vue'
import PasswordField from '@/shared/components/PasswordField.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useSubmit } from '@/shared/composables/useSubmit'

const store = useSessionStore()
const form = reactive({ current: '', next: '' })
const isChanged = ref(false)
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()

async function changePassword() {
  isChanged.value = await submit(() => apiSend('PUT', 'me/password', { current_password: form.current, password: form.next }))
  if (isChanged.value) Object.assign(form, { current: '', next: '' })
}
</script>

<template>
  <section class="max-w-lg">
    <PageHeader :title="$t('account.title')">
      <p v-if="store.session" class="text-muted"><bdi>{{ store.session.user.phone }}</bdi></p>
    </PageHeader>
    <SubscriptionCard />
    <template v-if="!store.entered">
      <form class="mt-4 flex flex-col gap-4 rounded-2xl bg-paper p-6" novalidate @submit.prevent="changePassword">
        <h2 class="text-lg font-semibold">{{ $t('account.changePassword') }}</h2>
        <PasswordField v-model="form.current" :label="$t('account.currentPassword')" :error="fieldErrors.current_password?.[0]" autocomplete="current-password" />
        <PasswordField v-model="form.next" :label="$t('account.newPassword')" :error="fieldErrors.password?.[0]" autocomplete="new-password" />
        <p v-if="isChanged" role="status" class="notice bg-ok/10 text-ok">{{ $t('account.passwordChanged') }}</p>
        <SubmitRow :label="$t('account.savePassword')" :is-submitting="isSubmitting" :error-key="errorKey" />
      </form>
      <SecondFactorCard class="mt-4" />
    </template>
    <LogOutButton class="btn btn-plain mt-4 w-full gap-2 text-danger" />
  </section>
</template>
