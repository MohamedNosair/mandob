<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import { db } from '@/db'
import { useSessionStore } from '@/features/auth/sessionStore'
import { unsentCounts } from '@/features/sync/unsentCounts'
import { errorKeyOf } from '@/services/errorKey'
import { useLiveQuery } from '@/shared/composables/useLiveQuery'

const store = useSessionStore()
const router = useRouter()
const isAsking = ref(false)
const isLeaving = ref(false)
const errorKey = ref<string | null>(null)
const counts = useLiveQuery(() => unsentCounts(db), null)
const hasUnsent = computed(() => counts.value !== null && Object.values(counts.value).some((count) => count > 0))

async function logOut() {
  isLeaving.value = true
  errorKey.value = null

  try {
    await store.logOut()
    await router.replace({ name: 'login' })
  } catch (error) {
    errorKey.value = errorKeyOf(error)
  } finally {
    isLeaving.value = false
  }
}
</script>

<template>
  <section class="rounded-2xl bg-paper px-5 py-4">
    <button v-if="!isAsking" type="button" class="min-h-touch w-full text-start text-lg font-semibold text-danger" @click="isAsking = true">{{ $t('account.logOut') }}</button>
    <template v-else>
      <h2 class="text-lg font-semibold">{{ $t('account.logOutQuestion') }}</h2>
      <p class="mt-1 text-muted">{{ $t('account.logOutHint') }}</p>
      <p v-if="hasUnsent" class="mt-2 font-semibold text-wait">{{ $t('account.logOutUnsent') }}</p>
      <p v-if="errorKey" role="alert" class="mt-2 font-semibold text-danger">{{ $t(errorKey) }}</p>
      <div class="mt-4 flex gap-3">
        <button type="button" class="min-h-touch flex-1 rounded-xl font-semibold ring-2 ring-pine/25" :disabled="isLeaving" @click="isAsking = false">{{ $t('account.stay') }}</button>
        <button type="button" class="min-h-touch flex-1 rounded-xl bg-danger font-semibold text-white disabled:opacity-60" :disabled="isLeaving" @click="logOut">{{ $t('account.logOut') }}</button>
      </div>
    </template>
  </section>
</template>
