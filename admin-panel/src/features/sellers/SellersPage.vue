<script setup lang="ts">
import { ref, shallowRef } from 'vue'
import { useI18n } from 'vue-i18n'
import MoveInvoicesForm from './MoveInvoicesForm.vue'
import ResetPasswordForm from './ResetPasswordForm.vue'
import SellerCard from './SellerCard.vue'
import SellerForm from './SellerForm.vue'
import { apiGet, apiSend } from '@/services/apiClient'
import type { Phone, Seller } from '@/services/records'
import AppIcon from '@/shared/components/AppIcon.vue'
import ConfirmDialog from '@/shared/components/ConfirmDialog.vue'
import LoadState from '@/shared/components/LoadState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { useLoad } from '@/shared/composables/useLoad'

interface Question {
  title: string
  text: string
  confirm: string
  isDanger: boolean
  action: () => Promise<unknown>
}

const { t } = useI18n()
const { data: sellers, errorKey, isLoading, reload } = useLoad(() => apiGet<Seller[]>('admin/sellers'))
/** Null while adding a new one. */
const edited = ref<Seller | null>()
const reset = ref<Seller>()
const moved = ref<Seller>()
const question = shallowRef<Question>()

function askToToggle({ id, name, is_active }: Seller) {
  const kind = is_active ? 'stop' : 'start'
  question.value = {
    title: t(`sellers.${kind}Title`, { name }),
    text: t(`sellers.${kind}Hint`),
    confirm: t(`sellers.${kind}`),
    isDanger: is_active,
    action: () => apiSend('PUT', `admin/sellers/${id}/status`, { is_active: !is_active }),
  }
}

function askToRevoke({ id, invoice_prefix }: Phone) {
  question.value = {
    title: t('sellers.revokeTitle', { device: invoice_prefix }),
    text: t('sellers.revokeHint'),
    confirm: t('sellers.revoke'),
    isDanger: true,
    action: () => apiSend('DELETE', `admin/devices/${id}`),
  }
}

function closeAll() {
  edited.value = undefined
  reset.value = undefined
  moved.value = undefined
  question.value = undefined
}

function onSaved() {
  closeAll()
  void reload()
}
</script>

<template>
  <section>
    <PageHeader :title="$t('sellers.title')">
      <button type="button" class="btn btn-main" @click="edited = null"><AppIcon name="add" />{{ $t('sellers.add') }}</button>
    </PageHeader>
    <LoadState :is-loading="isLoading" :error-key="errorKey" :is-empty="!sellers?.length" :empty="$t('sellers.empty')" @retry="reload" />
    <div class="grid items-start gap-4 md:grid-cols-2">
      <SellerCard
        v-for="seller in sellers"
        :key="seller.id"
        :seller="seller"
        @edit="edited = seller"
        @reset="reset = seller"
        @move="moved = seller"
        @toggle="askToToggle(seller)"
        @revoke="askToRevoke"
      />
    </div>
    <SellerForm v-if="edited !== undefined" :seller="edited" @close="closeAll" @saved="onSaved" />
    <ResetPasswordForm v-if="reset" :seller="reset" @close="closeAll" @saved="onSaved" />
    <MoveInvoicesForm v-if="moved" :seller="moved" :sellers="sellers ?? []" @close="closeAll" @saved="onSaved" />
    <ConfirmDialog v-if="question" v-bind="question" @close="closeAll" @done="onSaved" />
  </section>
</template>
