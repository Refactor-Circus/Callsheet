<script setup lang="ts">
import CallsheetAddressForm from './CallsheetAddressForm.vue'
import CallsheetNotices from './CallsheetNotices.vue'
import { callsheetContactPath, callsheetData, callsheetLoosely, useCallsheet, useCallsheetAction, type CallsheetNewAddress } from './callsheet'

/**
 * The body of `callsheet.address-new`: the country-driven form, adding the
 * address to the contact (`contacts.addresses.store`). A 422 shows on its
 * fields; on success the contact opens again.
 */
const props = defineProps<{ contactId: string, purposes: string[] }>()

const { t } = useI18n()
const router = useRouter()
const toast = useToast()
const client = useCallsheet()
const action = useCallsheetAction()

async function save(body: Record<string, unknown>): Promise<void> {
  if (client && await action.run(async () => callsheetData(await client.POST('/contacts/{contact}/addresses', {
    params: { path: { contact: props.contactId } },
    body: callsheetLoosely<CallsheetNewAddress>(body)
  })))) {
    toast.add({ title: t('callsheet.address.added'), color: 'success' })
    await router.push(callsheetContactPath(props.contactId))
  }
}
</script>

<template>
  <div class="flex flex-col gap-4" data-testid="callsheet-new-address">
    <CallsheetNotices :message="action.message.value" :forbidden="action.forbidden.value" />
    <UCard>
      <CallsheetAddressForm :purposes="purposes" :busy="action.busy.value" :submit-label="t('callsheet.address.add')" :error="action.error" @submit="save">
        <template #actions>
          <UButton :to="callsheetContactPath(contactId)" color="neutral" variant="ghost" :label="t('callsheet.cancel')" />
        </template>
      </CallsheetAddressForm>
    </UCard>
  </div>
</template>
