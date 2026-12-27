<script setup lang="ts">
import { reactive, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { useSessionStore } from './sessionStore'
import CodeField from '@/features/account/CodeField.vue'
import FormField from '@/shared/components/FormField.vue'
import LanguageSwitch from '@/shared/components/LanguageSwitch.vue'
import PasswordField from '@/shared/components/PasswordField.vue'
import SubmitRow from '@/shared/components/SubmitRow.vue'
import { useSubmit } from '@/shared/composables/useSubmit'

const props = defineProps<{ isPlatform?: boolean }>()
const store = useSessionStore()
const form = reactive({ phone: '', password: '', tenantCode: '', code: '' })
const { fieldErrors, errorKey, isSubmitting, submit } = useSubmit()

// Asked for only when the same phone and password open several companies.
const needsTenantCode = ref(false)
// Asked for only after the password was right, on an account that switched it on.
const needsCode = ref(false)
watch(fieldErrors, (errors) => {
  needsTenantCode.value ||= 'tenant_code' in errors
  needsCode.value ||= 'code' in errors
})

const logIn = () => submit(() => store.logIn({ phone: form.phone, password: form.password, tenant_code: form.tenantCode || null, code: form.code || null }, props.isPlatform))
</script>

<template>
  <main class="flex min-h-dvh flex-col bg-pine lg:flex-row">
    <header class="relative flex flex-1 flex-col justify-end px-6 pb-8 pt-24 text-white lg:justify-center lg:px-16 lg:py-16">
      <LanguageSwitch class="absolute end-5 top-5 lg:end-auto lg:start-16 lg:top-12" />
      <img src="/icon.svg" alt="" class="mb-5 size-14 rounded-2xl ring-1 ring-white/25" />
      <h1 class="text-3xl font-semibold lg:text-4xl">{{ $t(isPlatform ? 'platform.loginTitle' : 'login.title') }}</h1>
      <p class="mt-2 max-w-sm leading-relaxed text-white/85">{{ $t(isPlatform ? 'platform.loginHint' : 'login.hint') }}</p>
    </header>

    <form class="flex flex-col justify-center gap-5 rounded-t-3xl bg-paper px-6 pb-8 pt-7 lg:w-[28rem] lg:rounded-none lg:px-12" novalidate @submit.prevent="logIn">
      <p v-if="store.hasExpired" role="status" class="notice bg-wait/10 text-wait">{{ $t('errors.sessionExpired') }}</p>
      <FormField v-slot="field" :label="$t('login.phone')" :error="fieldErrors.phone?.[0]">
        <input v-bind="field" v-model="form.phone" type="tel" autocomplete="username" dir="ltr" class="field" />
      </FormField>
      <PasswordField v-model="form.password" :label="$t('login.password')" :error="fieldErrors.password?.[0]" autocomplete="current-password" />
      <FormField v-if="needsTenantCode" v-slot="field" :label="$t('login.tenantCode')" :error="fieldErrors.tenant_code?.[0]">
        <input v-bind="field" v-model="form.tenantCode" autocapitalize="none" autocomplete="organization" dir="ltr" class="field" />
      </FormField>
      <CodeField v-if="needsCode" v-model="form.code" :error="fieldErrors.code?.[0]" />
      <SubmitRow :label="$t('login.submit')" :is-submitting="isSubmitting" :error-key="errorKey" />
      <!-- One way only: a client is not shown that the platform has a login of its own. -->
      <RouterLink v-if="isPlatform" :to="{ name: 'login' }" class="text-action text-center">{{ $t('platform.toPanel') }}</RouterLink>
    </form>
  </main>
</template>
