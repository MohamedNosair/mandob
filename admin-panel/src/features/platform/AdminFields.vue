<script setup lang="ts">
import AdminKind from './AdminKind.vue'
import FormField from '@/shared/components/FormField.vue'
import PasswordField from '@/shared/components/PasswordField.vue'

/** `prefix` is where the server keeps these fields in its answer, such as "admin.". */
const { prefix = '' } = defineProps<{ errors: Record<string, string[]>; prefix?: string }>()
const admin = defineModel<{ name: string; phone: string; password: string; may_sell: boolean | null }>({ required: true })
</script>

<template>
  <FormField v-slot="field" :label="$t('platform.adminName')" :error="errors[`${prefix}name`]?.[0]">
    <input v-bind="field" v-model="admin.name" dir="auto" maxlength="255" autocomplete="off" class="field" />
  </FormField>
  <FormField v-slot="field" :label="$t('platform.adminPhone')" :hint="$t('platform.adminPhoneHint')" :error="errors[`${prefix}phone`]?.[0]">
    <input v-bind="field" v-model="admin.phone" type="tel" dir="ltr" autocomplete="off" class="field" />
  </FormField>
  <PasswordField v-model="admin.password" :label="$t('sellers.password')" :hint="$t('platform.passwordHint')" :error="errors[`${prefix}password`]?.[0]" autocomplete="new-password" />
  <AdminKind v-model="admin.may_sell" :error="errors[`${prefix}may_sell`]?.[0]" />
</template>
