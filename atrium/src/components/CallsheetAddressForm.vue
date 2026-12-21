<script setup lang="ts">
import { addressBody, addressState, fieldLabel, shownFields, subdivisionsFor, type CallsheetAddressState } from './addressForm'
import { callsheetData, useCallsheet, type CallsheetAddress, type CallsheetAddressFormat, type CallsheetCountry } from './callsheet'

/**
 * The country-driven address form. It offers the countries Callsheet allows
 * (`countries.index`); choosing one loads its format (`countries.show`) and
 * renders only the fields that country uses, in its order, labelled as it
 * labels them ("State", "Prefecture", "ZIP code"), with its required fields
 * marked (in words and with `required`). A subdivision field becomes a
 * labelled select of the country's subdivisions (a nested one, of the
 * chosen parent's). The postal code shows the format's example. Submitting
 * emits the body `contacts.addresses.store` / `addresses.update` take; the
 * parent sends it and passes 422 messages back through `error`.
 */
const props = defineProps<{
  address?: CallsheetAddress | null
  purposes: string[]
  busy?: boolean
  submitLabel: string
  error: (field: string) => string | undefined
}>()

const emit = defineEmits<{ submit: [body: Record<string, unknown>] }>()

const { t } = useI18n()
const client = useCallsheet()

const state = reactive<CallsheetAddressState>(addressState(props.address ?? null))
const countries = shallowRef<CallsheetCountry[]>([])
const format = shallowRef<CallsheetAddressFormat | null>(null)
const loadingFormat = ref(false)
const formatFailed = ref(false)

const countryItems = computed(() => countries.value.map(country => ({ value: country.code, label: country.name })))
const fields = computed(() => shownFields(format.value))
const required = computed(() => new Set(format.value?.required_fields ?? []))
const purposeItems = computed(() => [...new Set([...props.purposes, ...state.purposes])].map(purpose => ({ value: purpose, label: t(`callsheet.purpose.${purpose}`, purpose) })))

async function loadCountries(): Promise<void> {
  if (!client) {
    return
  }

  try {
    countries.value = callsheetData<{ data: CallsheetCountry[] }>(await client.GET('/countries')).data
  } catch {
    // The country select then offers nothing; loading the format says why.
  }
}

async function loadFormat(code: string): Promise<void> {
  format.value = null
  formatFailed.value = false

  if (!client || code === '') {
    return
  }

  loadingFormat.value = true

  try {
    format.value = callsheetData<{ data: CallsheetAddressFormat }>(await client.GET('/countries/{code}', { params: { path: { code } } })).data
  } catch {
    formatFailed.value = true
  } finally {
    loadingFormat.value = false
  }
}

function subdivisionItems(field: string) {
  return subdivisionsFor(format.value, state, field).map(subdivision => ({ value: subdivision.code, label: subdivision.name }))
}

function submit(): void {
  emit('submit', addressBody(format.value, state))
}

watch(() => state.country_code, code => void loadFormat(code))

void Promise.all([loadCountries(), loadFormat(state.country_code)])
</script>

<template>
  <UForm :state="state" class="flex flex-col gap-4" data-testid="callsheet-address-form" @submit="submit">
    <p class="text-sm text-muted" data-testid="callsheet-required-note">{{ t('callsheet.address_form.required_note') }}</p>

    <UFormField :label="t('callsheet.address_form.country')" name="country_code" required :error="error('country_code')">
      <USelect
        v-model="state.country_code"
        :items="countryItems"
        :placeholder="t('callsheet.address_form.choose_country')"
        class="w-full sm:w-80"
        data-testid="callsheet-address-country"
      />
    </UFormField>

    <USkeleton v-if="loadingFormat" class="h-32" />
    <UAlert v-else-if="formatFailed" color="error" variant="subtle" icon="i-lucide-circle-alert" :title="t('callsheet.address_form.format_failed')" data-testid="callsheet-format-failed" />

    <div v-else-if="format" class="grid gap-3 sm:grid-cols-2" data-testid="callsheet-address-fields">
      <UFormField
        v-for="field in fields"
        :key="field"
        :label="fieldLabel(format, field, t(`callsheet.address_form.field.${field}`))"
        :name="field"
        :required="required.has(field)"
        :hint="field === 'postal_code' && format.postal_code_example ? t('callsheet.address_form.example', { example: format.postal_code_example }) : undefined"
        :error="error(field)"
        :class="field.startsWith('address_line') ? 'sm:col-span-2' : ''"
        :data-field="field"
        data-testid="callsheet-address-field"
      >
        <USelect
          v-if="subdivisionItems(field).length > 0"
          v-model="state.fields[field]"
          :items="subdivisionItems(field)"
          :placeholder="t('callsheet.address_form.choose')"
          :required="required.has(field)"
          class="w-full"
          :data-testid="`callsheet-address-${field}`"
        />
        <UInput
          v-else
          v-model="state.fields[field]"
          :required="required.has(field)"
          :autocomplete="field.startsWith('address_line') ? `address-line${field.slice(-1)}` : field === 'postal_code' ? 'postal-code' : 'off'"
          class="w-full"
          :data-testid="`callsheet-address-${field}`"
        />
      </UFormField>
    </div>

    <div class="grid gap-3 sm:grid-cols-2">
      <UFormField :label="t('callsheet.address_form.label')" name="label" :error="error('label')">
        <UInput v-model="state.label" class="w-full" data-testid="callsheet-address-label-input" />
      </UFormField>
      <UFormField :label="t('callsheet.address_form.purposes')" name="purposes" :error="error('purposes')">
        <UCheckboxGroup v-model="state.purposes" :items="purposeItems" orientation="horizontal" data-testid="callsheet-address-purposes" />
      </UFormField>
      <UCheckbox v-model="state.is_residential" :label="t('callsheet.address_form.residential')" data-testid="callsheet-address-residential" />
    </div>

    <div class="flex gap-2">
      <UButton type="submit" icon="i-lucide-check" :label="submitLabel" :loading="busy" :disabled="state.country_code === ''" data-testid="callsheet-address-submit" />
      <slot name="actions" />
    </div>
  </UForm>
</template>
