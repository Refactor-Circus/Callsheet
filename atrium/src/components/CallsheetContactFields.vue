<script setup lang="ts">
import { CALLSHEET_CONTACT_FIELDS, type CallsheetContactFieldsState } from './contactFields'

/**
 * A contact's own fields: its kind and the vCard name parts, organization,
 * job title and label. Every field has a visible label; a 422 shows under
 * its field through `error`.
 */
const state = defineModel<CallsheetContactFieldsState>({ required: true })

defineProps<{ error: (field: string) => string | undefined }>()

const { t } = useI18n()

const kindItems = computed(() => [
  { value: 'person', label: t('callsheet.kind.person') },
  { value: 'organization', label: t('callsheet.kind.organization') }
])
</script>

<template>
  <div class="grid gap-3 sm:grid-cols-2" data-testid="callsheet-contact-fields">
    <UFormField :label="t('callsheet.fields.kind')" name="kind" :error="error('kind')">
      <USelect v-model="state.kind" :items="kindItems" class="w-full" data-testid="callsheet-field-kind" />
    </UFormField>
    <UFormField
      v-for="field in CALLSHEET_CONTACT_FIELDS"
      :key="field"
      :label="t(`callsheet.fields.${field}`)"
      :hint="field === 'full_name' ? t('callsheet.fields.full_name_hint') : undefined"
      :name="field"
      :error="error(field)"
    >
      <UInput v-model="state[field]" class="w-full" :autocomplete="field === 'organization' ? 'organization' : 'off'" :data-testid="`callsheet-field-${field}`" />
    </UFormField>
  </div>
</template>
