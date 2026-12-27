<script setup lang="ts">
import { useSessionStore } from './sessionStore'
import AppIcon from '@/shared/components/AppIcon.vue'
import { useSubmit } from '@/shared/composables/useSubmit'

defineOptions({ inheritAttrs: false })
const store = useSessionStore()
const { errorKey, isSubmitting, submit } = useSubmit()
</script>

<template>
  <div>
    <button type="button" v-bind="$attrs" :disabled="isSubmitting" @click="submit(store.logOut)"><AppIcon name="logOut" class="shrink-0" />{{ $t(store.entered ? 'platform.leave' : 'account.logOut') }}</button>
    <p v-if="errorKey" role="alert" class="notice mt-2 bg-danger/10 text-danger">{{ $t(errorKey) }}</p>
  </div>
</template>
