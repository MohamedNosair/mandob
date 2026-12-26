<script setup lang="ts">
import AdminPanelLink from './AdminPanelLink.vue'
import LogOutPanel from './LogOutPanel.vue'
import PasswordForm from './PasswordForm.vue'
import { useSessionStore } from '@/features/auth/sessionStore'

const store = useSessionStore()
</script>

<template>
  <section class="flex flex-col gap-4">
    <div>
      <h1 class="text-2xl font-semibold">{{ $t('account.title') }}</h1>
      <p v-if="store.session" class="mt-1 text-muted">
        <bdi>{{ store.session.user.phone }}</bdi> · {{ $t('account.device') }} <bdi>{{ store.session.invoice_prefix }}</bdi>
      </p>
    </div>
    <AdminPanelLink />
    <PasswordForm />
    <LogOutPanel />
  </section>
</template>
