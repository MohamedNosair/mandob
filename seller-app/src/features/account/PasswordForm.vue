<script setup lang="ts">
import { usePasswordForm } from './usePasswordForm'
import PasswordField from '@/shared/components/PasswordField.vue'

const { form, fieldErrors, errorKey, isSubmitting, isChanged, submit } = usePasswordForm()
</script>

<template>
  <form class="flex flex-col gap-4 rounded-2xl bg-paper px-5 py-5" novalidate @submit.prevent="submit">
    <h2 class="text-lg font-semibold">{{ $t('account.changePassword') }}</h2>
    <PasswordField v-model="form.current" :label="$t('account.currentPassword')" :error="fieldErrors.current_password?.[0]" autocomplete="current-password" />
    <PasswordField v-model="form.next" :label="$t('account.newPassword')" :error="fieldErrors.password?.[0]" autocomplete="new-password" />
    <p v-if="errorKey" role="alert" class="font-semibold text-danger">{{ $t(errorKey) }}</p>
    <p v-if="isChanged" role="status" class="font-semibold text-ok">{{ $t('account.passwordChanged') }}</p>
    <button type="submit" :disabled="isSubmitting || !form.current || !form.next" class="min-h-14 rounded-2xl bg-pine text-lg font-semibold text-white disabled:bg-line disabled:text-muted">
      {{ $t('account.savePassword') }}
    </button>
  </form>
</template>
