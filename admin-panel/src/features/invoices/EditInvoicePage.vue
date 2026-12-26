<script setup lang="ts">
import { useRouter } from 'vue-router'
import EditInvoiceForm from './EditInvoiceForm.vue'
import { apiGet } from '@/services/apiClient'
import type { Area, InvoiceDetails, Product } from '@/services/records'
import LoadState from '@/shared/components/LoadState.vue'
import PageHeader from '@/shared/components/PageHeader.vue'
import { useLoad } from '@/shared/composables/useLoad'
import { returnTo } from '@/shared/returnTo'

const props = defineProps<{ uuid: string }>()
const router = useRouter()
const { data, errorKey, isLoading, reload } = useLoad(async () => {
  const [invoice, products, areas] = await Promise.all([apiGet<InvoiceDetails>(`admin/invoices/${props.uuid}`), apiGet<Product[]>('admin/products'), apiGet<Area[]>('admin/areas')])
  return { invoice, products, areaNames: new Map(areas.map(({ id, name }) => [id, name])) }
})
</script>

<template>
  <section>
    <LoadState :is-loading="isLoading" :error-key="errorKey" :is-empty="!data" empty="" @retry="reload" />
    <template v-if="data">
      <PageHeader :title="$t('invoices.edit.title')"><bdi class="text-muted">{{ data.invoice.device_number }}</bdi></PageHeader>
      <EditInvoiceForm v-bind="data" @saved="returnTo(router, { name: 'invoiceDetails', params: { uuid } })" />
    </template>
  </section>
</template>
