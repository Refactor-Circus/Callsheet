<script setup lang="ts">
import CallsheetAddressForm from './CallsheetAddressForm.vue'
import CallsheetNotices from './CallsheetNotices.vue'
import CallsheetVerificationBadge from './CallsheetVerificationBadge.vue'
import { callsheetContactPath, callsheetData, callsheetLoosely, useCallsheet, useCallsheetAction, type CallsheetAddress, type CallsheetNewAddress } from './callsheet'

/**
 * The body of `callsheet.address`: one address (`addresses.show`) with its
 * postal label, verification and any validation issues kept from an import,
 * the country-driven form saving it (`addresses.update`), and:
 *
 * - Verify (`addresses.verify`): runs the configured verifier now; a 409
 *   says no verifier is configured;
 * - Apply suggestion (`addresses.apply-suggestion`), when the verifier
 *   suggested a correction;
 * - Delete (`addresses.destroy`, after a confirmation), back to the contact.
 */
const props = defineProps<{ addressId: string, purposes: string[] }>()

const { t } = useI18n()
const router = useRouter()
const toast = useToast()
const client = useCallsheet()
const action = useCallsheetAction()

const address = shallowRef<CallsheetAddress | null>(null)
const loaded = ref(false)
const failed = ref(false)
const missing = ref(false)
const refused = ref(false)
const notice = ref<string | null>(null)
/** Bumped after each load, so the form starts from the saved address. */
const version = ref(0)

const shown = computed(() => address.value === null ? [] : [address.value])
const path = () => ({ path: { address: props.addressId } })

const verifyMessage = computed(() => action.status.value === 409 ? t('callsheet.address.verifier_off') : action.message.value)

async function load(): Promise<void> {
  if (!client) {
    loaded.value = true
    return
  }

  try {
    address.value = callsheetData<{ data: CallsheetAddress }>(await client.GET('/addresses/{address}', { params: path() })).data
    version.value++
    failed.value = false
  } catch (error) {
    const status = atriumStatus(error)

    refused.value = status === 403
    missing.value = status === 404
    failed.value = status !== 403 && status !== 404
  } finally {
    loaded.value = true
  }
}

async function change(run: () => Promise<unknown>, done: string): Promise<void> {
  notice.value = null

  if (await action.run(run)) {
    notice.value = done
    await load()
  }
}

async function save(body: Record<string, unknown>): Promise<void> {
  if (client) {
    await change(async () => callsheetData(await client.PATCH('/addresses/{address}', { params: path(), body: callsheetLoosely<CallsheetNewAddress>(body) })), t('callsheet.address.saved'))
  }
}

async function verify(): Promise<void> {
  if (client) {
    await change(async () => callsheetData(await client.POST('/addresses/{address}/verify', { params: path() })), t('callsheet.address.verified'))
  }
}

async function applySuggestion(): Promise<void> {
  if (client) {
    await change(async () => callsheetData(await client.POST('/addresses/{address}/apply-suggestion', { params: path() })), t('callsheet.address.suggestion_applied'))
  }
}

async function destroy(): Promise<void> {
  const contactId = address.value?.contact_id

  if (!client || !window.confirm(t('callsheet.address.delete_confirm'))) {
    return
  }

  if (await action.run(async () => callsheetData(await client.DELETE('/addresses/{address}', { params: path() })))) {
    toast.add({ title: t('callsheet.address.deleted'), color: 'success' })
    await router.push(contactId ? callsheetContactPath(contactId) : '/callsheet/addresses')
  }
}

/** The verifier's suggested correction, as "field: value" lines. */
function suggestion(item: CallsheetAddress): string[] {
  const suggested = item.verification.suggestion as Record<string, unknown> | null

  return suggested === null ? [] : Object.entries(suggested).filter(([, value]) => typeof value === 'string' && value !== '').map(([field, value]) => `${field}: ${String(value)}`)
}

void load()
</script>

<template>
  <div class="flex flex-col gap-5" data-testid="callsheet-address">
    <AtriumNoAccess v-if="refused" />

    <USkeleton v-else-if="!loaded" class="h-48" />

    <AtriumState v-else-if="missing" icon="i-lucide-search-x" :title="t('callsheet.address.not_found')" data-testid="callsheet-not-found">
      <UButton size="sm" variant="outline" icon="i-lucide-arrow-left" to="/callsheet/addresses" :label="t('callsheet.addresses.all')" />
    </AtriumState>

    <AtriumState v-else-if="failed || address === null" kind="error" :title="t('callsheet.address.load_failed')" data-testid="callsheet-load-error">
      <UButton size="sm" variant="outline" icon="i-lucide-refresh-cw" :label="t('callsheet.retry')" data-testid="callsheet-retry" @click="load()" />
    </AtriumState>

    <template v-else>
      <template v-for="item in shown" :key="item.id">
        <AtriumPageHeader :title="item.label ?? item.formatted.single_line">
          <template #description>
            <span class="flex flex-wrap items-center gap-2">
              <CallsheetVerificationBadge :status="item.verification.status" />
              <ULink :to="callsheetContactPath(item.contact_id)" class="underline-offset-2 hover:underline" data-testid="callsheet-address-contact">{{ t('callsheet.address.open_contact') }}</ULink>
            </span>
          </template>
          <UButton size="sm" color="neutral" variant="outline" icon="i-lucide-badge-check" :label="t('callsheet.address.verify')" :loading="action.busy.value" data-testid="callsheet-verify" @click="verify" />
          <UButton
            v-if="item.verification.suggestion"
            size="sm"
            color="neutral"
            variant="outline"
            icon="i-lucide-wand-sparkles"
            :label="t('callsheet.address.apply_suggestion')"
            :loading="action.busy.value"
            data-testid="callsheet-apply-suggestion"
            @click="applySuggestion"
          />
          <UButton size="sm" color="error" variant="outline" icon="i-lucide-trash" :label="t('callsheet.address.delete')" :loading="action.busy.value" data-testid="callsheet-delete-address" @click="destroy" />
        </AtriumPageHeader>

        <CallsheetNotices :notice="notice" :message="verifyMessage" :forbidden="action.forbidden.value" />

        <UCard>
          <template #header>
            <h2 class="font-medium">{{ t('callsheet.address.postal_label') }}</h2>
          </template>
          <address class="text-sm not-italic leading-snug" data-testid="callsheet-address-label">
            <span v-for="(line, index) in item.formatted.label" :key="index" class="block">{{ line }}</span>
          </address>
          <div v-if="suggestion(item).length > 0" class="mt-4 text-sm" data-testid="callsheet-suggestion">
            <p class="font-medium">{{ t('callsheet.address.suggested') }}</p>
            <ul class="text-muted">
              <li v-for="line in suggestion(item)" :key="line">{{ line }}</li>
            </ul>
          </div>
        </UCard>

        <UAlert
          v-if="(item.validation_issues ?? []).length > 0"
          color="warning"
          variant="subtle"
          icon="i-lucide-triangle-alert"
          :title="t('callsheet.address.issues_title')"
          data-testid="callsheet-validation-issues"
        >
          <template #description>
            <ul>
              <li v-for="(issue, index) in item.validation_issues" :key="index">{{ [issue.field, issue.code].filter(Boolean).join(': ') }}</li>
            </ul>
          </template>
        </UAlert>

        <UCard>
          <template #header>
            <h2 class="font-medium">{{ t('callsheet.address.edit') }}</h2>
          </template>
          <CallsheetAddressForm :key="version" :address="item" :purposes="purposes" :busy="action.busy.value" :submit-label="t('callsheet.save')" :error="action.error" @submit="save" />
        </UCard>
      </template>
    </template>
  </div>
</template>
