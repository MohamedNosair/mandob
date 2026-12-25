<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useLoginForm } from './useLoginForm'
import AppIcon from '@/shared/components/AppIcon.vue'
import FormField from '@/shared/components/FormField.vue'
import LanguageSwitch from '@/shared/components/LanguageSwitch.vue'

const router = useRouter()
const { form, fieldErrors, deviceError, errorKey, isSubmitting, needsTenantCode, submit } = useLoginForm(() =>
  router.replace({ name: 'home' }),
)
const isPasswordVisible = ref(false)
</script>

<template>
  <main class="flex min-h-dvh flex-col bg-pine">
    <header class="relative flex flex-1 flex-col justify-end px-6 pb-8 pt-[calc(2rem+env(safe-area-inset-top))] text-white">
      <LanguageSwitch class="absolute end-5 top-[calc(1.25rem+env(safe-area-inset-top))]" />
      <img src="/icons/icon.svg" alt="" class="mb-5 size-14 rounded-2xl ring-1 ring-white/25" />
      <h1 class="text-3xl font-semibold">{{ $t('login.title') }}</h1>
      <p class="mt-2 max-w-sm text-base leading-relaxed text-white/85">{{ $t('login.hint') }}</p>
    </header>

    <form
      class="flex flex-col gap-5 rounded-t-3xl bg-paper px-6 pb-[calc(1.5rem+env(safe-area-inset-bottom))] pt-7"
      novalidate
      @submit.prevent="submit"
    >
      <FormField v-slot="field" :label="$t('login.phone')" :error="fieldErrors.phone?.[0]">
        <input v-bind="field" v-model="form.phone" type="tel" inputmode="tel" autocomplete="username" dir="ltr" class="w-full bg-transparent px-4 outline-none" />
      </FormField>

      <FormField v-slot="field" :label="$t('login.password')" :error="fieldErrors.password?.[0]">
        <input
          v-bind="field"
          v-model="form.password"
          :type="isPasswordVisible ? 'text' : 'password'"
          autocomplete="current-password"
          dir="ltr"
          class="min-w-0 flex-1 bg-transparent px-4 outline-none"
        />
        <button
          type="button"
          class="grid w-14 place-items-center text-muted"
          :aria-label="isPasswordVisible ? $t('login.hidePassword') : $t('login.showPassword')"
          :aria-pressed="isPasswordVisible"
          @click="isPasswordVisible = !isPasswordVisible"
        >
          <AppIcon :name="isPasswordVisible ? 'eyeOff' : 'eye'" />
        </button>
      </FormField>

      <FormField v-if="needsTenantCode" v-slot="field" :label="$t('login.tenantCode')" :error="fieldErrors.tenant_code?.[0]">
        <input v-bind="field" v-model="form.tenantCode" autocapitalize="none" autocomplete="organization" dir="ltr" class="w-full bg-transparent px-4 outline-none" />
      </FormField>

      <p v-if="deviceError || errorKey" role="alert" class="rounded-xl bg-danger/10 px-4 py-3 font-semibold text-danger">
        {{ deviceError ?? $t(String(errorKey)) }}
      </p>

      <button type="submit" :disabled="isSubmitting" class="min-h-14 rounded-2xl bg-marigold text-lg font-semibold text-ink active:brightness-95 disabled:opacity-60">
        {{ isSubmitting ? $t('login.submitting') : $t('login.submit') }}
      </button>
    </form>
  </main>
</template>
