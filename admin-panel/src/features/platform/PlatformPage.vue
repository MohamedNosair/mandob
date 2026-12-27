<script setup lang="ts">
import { computed, ref, shallowRef } from 'vue'
import { useI18n } from 'vue-i18n'
import AddAdminForm from './AddAdminForm.vue'
import CompanyCard from './CompanyCard.vue'
import CompanyForm from './CompanyForm.vue'
import PlatformSummary from './PlatformSummary.vue'
import RenewForm from './RenewForm.vue'
import { useSessionStore } from '@/features/auth/sessionStore'
import { apiGet, apiSend } from '@/services/apiClient'
import type { Company, CompanyPeople } from '@/services/records'
import AppIcon from '@/shared/components/AppIcon.vue'
import ConfirmDialog from '@/shared/components/ConfirmDialog.vue'
import LanguageSwitch from '@/shared/components/LanguageSwitch.vue'
import LoadState from '@/shared/components/LoadState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { useLoad } from '@/shared/composables/useLoad'
import { useSubmit } from '@/shared/composables/useSubmit'
import { byUrgency } from '@/shared/subscription'

const { t } = useI18n()
const store = useSessionStore()
const leaving = useSubmit()
const entering = useSubmit()
const actionError = computed(() => leaving.errorKey.value ?? entering.errorKey.value)
const { data, errorKey, isLoading, reload } = useLoad(async () => {
  const [companies, people] = await Promise.all([apiGet<Company[]>('platform/companies'), apiGet<CompanyPeople[]>('platform/people')])
  return companies.sort(byUrgency).map((company) => ({ company, people: people.find(({ company_id }) => company_id === company.id) }))
})

const isAdding = ref(false)
const renewed = shallowRef<Company>()
const staffed = shallowRef<Company>()
const toggled = shallowRef<Company>()
const toggleKind = computed(() => (toggled.value?.is_active ? 'stop' : 'start'))
const toggle = () => apiSend('PUT', `platform/companies/${toggled.value?.id}/status`, { is_active: !toggled.value?.is_active })

function closeAll() {
  isAdding.value = false
  renewed.value = undefined
  staffed.value = undefined
  toggled.value = undefined
}

function onSaved() {
  closeAll()
  void reload()
}
</script>

<template>
  <div v-if="store.session" class="min-h-dvh">
    <div class="bg-pine text-white">
      <div class="mx-auto flex w-full max-w-5xl items-center gap-3 px-4 pb-3 pt-[calc(0.75rem+env(safe-area-inset-top))] sm:px-6 lg:px-10">
        <img src="/icon.svg" alt="" class="size-10 rounded-xl ring-1 ring-white/25" />
        <span dir="auto" class="typed-name min-w-0 flex-1 text-lg font-semibold">{{ store.session.user.name }}</span>
        <LanguageSwitch />
        <button type="button" class="flex min-h-touch items-center gap-2 rounded-xl px-3 font-semibold hover:bg-white/10" :disabled="leaving.isSubmitting.value" @click="leaving.submit(store.logOut)">
          <AppIcon name="logOut" />{{ $t('account.logOut') }}
        </button>
      </div>
    </div>
    <main class="mx-auto w-full max-w-5xl px-4 py-6 sm:px-6 lg:px-10 lg:py-10">
      <PageHeader :title="$t('platform.title')">
        <button type="button" class="btn btn-main" @click="isAdding = true"><AppIcon name="add" />{{ $t('platform.add') }}</button>
      </PageHeader>
      <p v-if="actionError" role="alert" class="notice mb-4 bg-danger/10 text-danger">{{ $t(actionError) }}</p>
      <LoadState :is-loading="isLoading" :error-key="errorKey" :is-empty="!data?.length" :empty="$t('platform.empty')" @retry="reload" />
      <PlatformSummary v-if="data?.length" :companies="data.map(({ company }) => company)" />
      <div class="flex flex-col gap-4">
        <CompanyCard
          v-for="{ company, people } in data"
          :key="company.id"
          :company="company"
          :people="people"
          @enter="entering.submit(() => store.enter(company))"
          @renew="renewed = company"
          @add-admin="staffed = company"
          @toggle="toggled = company"
          @changed="reload"
        />
      </div>
    </main>
    <CompanyForm v-if="isAdding" @close="closeAll" @saved="onSaved" />
    <RenewForm v-if="renewed" :company="renewed" @close="closeAll" @saved="onSaved" />
    <AddAdminForm v-if="staffed" :company="staffed" @close="closeAll" @saved="onSaved" />
    <ConfirmDialog
      v-if="toggled"
      :title="t(`platform.${toggleKind}Title`, { name: toggled.name })"
      :text="t(`platform.${toggleKind}Hint`)"
      :confirm="t(`platform.${toggleKind}`)"
      :is-danger="toggled.is_active"
      :action="toggle"
      @close="closeAll"
      @done="onSaved"
    />
  </div>
</template>
