<script setup lang="ts">
import CallsheetNotices from './CallsheetNotices.vue'
import CallsheetVerificationBadge from './CallsheetVerificationBadge.vue'
import {
  callsheetAddressPath,
  callsheetData,
  callsheetNeedsAttention,
  callsheetNewAddressPath,
  useCallsheet,
  useCallsheetAction,
  type CallsheetAddress
} from './callsheet'

/**
 * A contact's addresses: each as its postal label (`formatted.label`, as
 * printed on an envelope), with its purposes, its verification status and a
 * "needs attention" badge when it was kept with validation issues or could
 * not be verified. Each address can become the user's default for a
 * configured purpose it carries (`defaults.update`), or stop being it (`defaults.destroy`);
 * `changed` reloads the contact.
 */
const props = defineProps<{ contactId: string, addresses: CallsheetAddress[], purposes: string[] }>()
const emit = defineEmits<{ changed: [] }>()

const { t } = useI18n()
const client = useCallsheet()
const action = useCallsheetAction()
const notice = ref<string | null>(null)

/** The purposes an address can be the default for: the configured ones it carries. */
function defaultPurposes(address: CallsheetAddress): string[] {
  return props.purposes.filter(purpose => address.purposes.includes(purpose))
}

async function makeDefault(address: CallsheetAddress, purpose: string): Promise<void> {
  notice.value = null

  if (client && await action.run(async () => callsheetData(await client.PUT('/defaults/{purpose}', { params: { path: { purpose } }, body: { address_id: address.id } })))) {
    notice.value = t('callsheet.defaults.set', { purpose: t(`callsheet.purpose.${purpose}`, purpose) })
    emit('changed')
  }
}

async function clearDefault(purpose: string): Promise<void> {
  notice.value = null

  if (client && await action.run(async () => callsheetData(await client.DELETE('/defaults/{purpose}', { params: { path: { purpose } } })))) {
    notice.value = t('callsheet.defaults.cleared', { purpose: t(`callsheet.purpose.${purpose}`, purpose) })
    emit('changed')
  }
}
</script>

<template>
  <UCard data-testid="callsheet-addresses-panel">
    <template #header>
      <div class="flex items-center justify-between gap-2">
        <h2 class="font-medium">{{ t('callsheet.contact.addresses') }}</h2>
        <UButton size="sm" icon="i-lucide-plus" :to="callsheetNewAddressPath(contactId)" :label="t('callsheet.contact.add_address')" data-testid="callsheet-add-address" />
      </div>
    </template>

    <div class="flex flex-col gap-4">
      <CallsheetNotices :notice="notice" :message="action.message.value" :forbidden="action.forbidden.value" />
      <p v-if="action.error('address_id') || action.error('purpose')" role="alert" class="text-sm text-error">{{ action.error('address_id') ?? action.error('purpose') }}</p>

      <UEmpty v-if="addresses.length === 0" icon="i-lucide-map-pin" :title="t('callsheet.contact.no_addresses')" size="xs" variant="naked" data-testid="callsheet-no-addresses" />

      <ul v-else class="flex flex-col divide-y divide-default">
        <li v-for="address in addresses" :key="address.id" class="flex flex-col gap-2 py-3 first:pt-0 last:pb-0" data-testid="callsheet-address">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex min-w-0 flex-col gap-1">
              <p v-if="address.label" class="text-sm font-medium">{{ address.label }}</p>
              <address class="text-sm not-italic leading-snug" data-testid="callsheet-address-label">
                <span v-for="(line, index) in address.formatted.label" :key="index" class="block">{{ line }}</span>
              </address>
            </div>
            <UButton size="xs" color="neutral" variant="outline" icon="i-lucide-pencil" :to="callsheetAddressPath(address.id)" :label="t('callsheet.contact.edit_address')" data-testid="callsheet-edit-address" />
          </div>

          <div class="flex flex-wrap items-center gap-1">
            <CallsheetVerificationBadge :status="address.verification.status" />
            <UBadge v-if="callsheetNeedsAttention(address)" color="warning" variant="subtle" icon="i-lucide-triangle-alert" :label="t('callsheet.attention.badge')" data-testid="callsheet-attention-badge" />
            <UBadge v-for="purpose in address.purposes" :key="purpose" color="neutral" variant="outline" :label="t(`callsheet.purpose.${purpose}`, purpose)" />
            <UBadge
              v-for="purpose in address.is_default_for"
              :key="`default-${purpose}`"
              color="primary"
              variant="subtle"
              icon="i-lucide-star"
              :label="t('callsheet.defaults.badge', { purpose: t(`callsheet.purpose.${purpose}`, purpose) })"
              data-testid="callsheet-default-badge"
            />
          </div>

          <div class="flex flex-wrap gap-2" data-testid="callsheet-default-actions">
            <template v-for="purpose in defaultPurposes(address)" :key="purpose">
              <UButton
                v-if="address.is_default_for.includes(purpose)"
                size="xs"
                color="neutral"
                variant="ghost"
                icon="i-lucide-star-off"
                :label="t('callsheet.defaults.clear', { purpose: t(`callsheet.purpose.${purpose}`, purpose) })"
                :loading="action.busy.value"
                :data-purpose="purpose"
                data-testid="callsheet-clear-default"
                @click="clearDefault(purpose)"
              />
              <UButton
                v-else
                size="xs"
                color="neutral"
                variant="ghost"
                icon="i-lucide-star"
                :label="t('callsheet.defaults.make', { purpose: t(`callsheet.purpose.${purpose}`, purpose) })"
                :loading="action.busy.value"
                :data-purpose="purpose"
                data-testid="callsheet-make-default"
                @click="makeDefault(address, purpose)"
              />
            </template>
          </div>
        </li>
      </ul>
    </div>
  </UCard>
</template>
