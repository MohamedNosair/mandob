<script setup lang="ts">
import { computed, nextTick, ref, useId, useTemplateRef } from 'vue'
import { areaToAdd, matchingAreas, type AreaChoice } from '../areaChoices'
import AppIcon from '@/shared/components/AppIcon.vue'
import FormField from '@/shared/components/FormField.vue'

const { areas } = defineProps<{ areas: AreaChoice[] }>()
const chosen = defineModel<AreaChoice | null>({ required: true })

const listId = useId()
const list = useTemplateRef('list')
const text = ref(chosen.value?.name ?? '')
const isOpen = ref(false)
const activeIndex = ref(-1)

// Opening the list again after a choice shows every area, not only the chosen one.
const search = computed(() => (chosen.value ? '' : text.value))
const matches = computed(() => matchingAreas(areas, search.value))
const addition = computed(() => areaToAdd(areas, search.value))
const options = computed(() => (addition.value ? [...matches.value, addition.value] : matches.value))

function onType() {
  chosen.value = null
  isOpen.value = true
  activeIndex.value = -1
}

function choose(area: AreaChoice) {
  chosen.value = area
  text.value = area.name
  isOpen.value = false
  activeIndex.value = -1
}

/** Typed text that was not chosen counts for nothing, so its options stay in sight. */
function onBlur() {
  isOpen.value = chosen.value === null && text.value.trim() !== ''
}

async function moveActive(step: 1 | -1) {
  isOpen.value = true
  const count = options.value.length
  if (count === 0) return
  activeIndex.value = activeIndex.value === -1 && step === -1 ? count - 1 : (activeIndex.value + step + count) % count
  await nextTick()
  list.value?.children[activeIndex.value]?.scrollIntoView({ block: 'nearest' })
}

function onEnter(event: KeyboardEvent) {
  if (!isOpen.value) return
  event.preventDefault()
  const option = options.value[Math.max(activeIndex.value, 0)]
  if (option && (activeIndex.value >= 0 || search.value.trim() !== '')) choose(option)
}
</script>

<template>
  <div>
    <FormField v-slot="field" :label="$t('newInvoice.area')" on-canvas>
      <input
        v-bind="field"
        v-model="text"
        role="combobox"
        aria-autocomplete="list"
        :aria-expanded="isOpen"
        :aria-controls="listId"
        :aria-activedescendant="isOpen && activeIndex >= 0 ? `${listId}-${activeIndex}` : undefined"
        dir="auto"
        maxlength="255"
        autocomplete="off"
        :placeholder="$t('newInvoice.searchArea')"
        class="min-w-0 flex-1 bg-transparent px-4 outline-none"
        @input="onType"
        @focus="isOpen = true"
        @click="isOpen = true"
        @blur="onBlur"
        @keydown.down.prevent="moveActive(1)"
        @keydown.up.prevent="moveActive(-1)"
        @keydown.enter="onEnter"
        @keydown.esc="isOpen = false"
      />
      <AppIcon :name="chosen ? 'check' : 'search'" class="me-4 self-center" :class="chosen ? 'text-ok' : 'text-muted'" />
    </FormField>
    <!-- Pressing an option must not take the focus from the field, or the list would close before the click. -->
    <ul v-show="isOpen && options.length" :id="listId" ref="list" role="listbox" :aria-label="$t('newInvoice.area')" class="mt-2 max-h-64 divide-y divide-line overflow-y-auto rounded-2xl bg-paper" @mousedown.prevent>
      <li
        v-for="(option, index) in options"
        :id="`${listId}-${index}`"
        :key="option.name"
        role="option"
        :aria-selected="option.name === chosen?.name"
        class="flex min-h-14 cursor-pointer items-center gap-3 px-4 py-3 font-semibold active:bg-canvas"
        :class="{ 'bg-canvas': index === activeIndex, 'text-pine': option === addition }"
        @click="choose(option)"
      >
        <template v-if="option === addition"><AppIcon name="newInvoice" />{{ $t('newInvoice.addArea', { name: option.name }) }}</template>
        <span v-else dir="auto" class="typed-name flex-1">{{ option.name }}</span>
      </li>
    </ul>
    <p v-if="chosen && chosen.id === null" class="mt-1.5 text-sm text-muted">{{ $t('newInvoice.newAreaHint') }}</p>
  </div>
</template>
