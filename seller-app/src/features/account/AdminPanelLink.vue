<script setup lang="ts">
import { useSessionStore } from '@/features/auth/sessionStore'
import AppIcon from '@/shared/components/AppIcon.vue'

const store = useSessionStore()
const url = import.meta.env.VITE_ADMIN_PANEL_URL as string | undefined
</script>

<template>
  <!-- Only a shortcut: the panel asks for its own login and the server decides who is an admin. -->
  <a v-if="url && store.session?.user.role === 'admin'" :href="url" class="flex min-h-touch items-center gap-3 rounded-2xl bg-paper px-5 py-3 font-semibold text-pine">
    <AppIcon name="switch" class="shrink-0" />{{ $t('account.openPanel') }}
  </a>
</template>
