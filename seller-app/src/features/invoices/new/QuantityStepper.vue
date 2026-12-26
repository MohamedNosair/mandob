<script setup lang="ts">
import { ref, watch } from 'vue'
import AppIcon from '@/shared/components/AppIcon.vue'
import { formatScaled, MILLI_PER_UNIT, parseScaled } from '@/shared/numbers'

const { max } = defineProps<{ label: string; max: number }>()
const quantity = defineModel<number>({ required: true })

const text = ref('')
watch(quantity, (value) => (text.value = formatScaled(value, MILLI_PER_UNIT)), { immediate: true })

const set = (value: number) => (quantity.value = Math.min(max, Math.max(0, value)))

function commit() {
  set(parseScaled(text.value, MILLI_PER_UNIT) ?? quantity.value)
  text.value = formatScaled(quantity.value, MILLI_PER_UNIT)
}
</script>

<template>
  <div class="flex items-center rounded-2xl bg-canvas" role="group" :aria-label="label">
    <button type="button" class="grid size-touch place-items-center rounded-2xl text-pine disabled:text-muted/40" :disabled="quantity === 0" :aria-label="$t('newInvoice.less')" @click="set(quantity - MILLI_PER_UNIT)">
      <AppIcon name="minus" />
    </button>
    <input v-model="text" inputmode="decimal" :aria-label="$t('newInvoice.quantity')" class="h-12 w-12 bg-transparent text-center text-lg font-semibold tabular-nums outline-none" @focus="($event.target as HTMLInputElement).select()" @change="commit" />
    <button type="button" class="grid size-touch place-items-center rounded-2xl bg-pine text-white disabled:bg-line disabled:text-muted" :disabled="quantity >= max" :aria-label="$t('newInvoice.more')" @click="set(quantity + MILLI_PER_UNIT)">
      <AppIcon name="newInvoice" />
    </button>
  </div>
</template>
