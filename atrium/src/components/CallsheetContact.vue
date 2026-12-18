<script setup lang="ts">
import type { AtriumDetailsItem } from '@refactor-circus/atrium'
import CallsheetContactAddresses from './CallsheetContactAddresses.vue'
import CallsheetContactFields from './CallsheetContactFields.vue'
import CallsheetContactPoints from './CallsheetContactPoints.vue'
import CallsheetDuplicates from './CallsheetDuplicates.vue'
import CallsheetNotices from './CallsheetNotices.vue'
import {
  CALLSHEET_ADDRESS_PURPOSES,
  CALLSHEET_POINT_PURPOSES,
  callsheetContactSubtitle,
  callsheetContactTitle,
  callsheetData,
  callsheetStringsOption,
  useCallsheet,
  useCallsheetAction,
  type CallsheetContact
} from './callsheet'
import { contactFieldsBody, contactFieldsState } from './contactFields'

/**
 * The body of `callsheet.contact`: one contact (`contacts.show`, with its
 * addresses and contact points, each address marked with the purposes it is
 * the user's default for), its details with an edit form (`contacts.update`)
 * and delete (`contacts.destroy`, after a confirmation), then the addresses,
 * contact points and duplicates panels. The purposes offered come from the
 * screen's options (`callsheet.purposes.*` in the host's config).
 */
const props = defineProps<{ contactId: string, options?: Record<string, unknown> | null }>()

const { t, locale } = useI18n()
const router = useRouter()
const toast = useToast()
const client = useCallsheet()
const action = useCallsheetAction()

const contact = shallowRef<CallsheetContact | null>(null)
const loaded = ref(false)
const failed = ref(false)
const missing = ref(false)
const refused = ref(false)
const editing = ref(false)
const notice = ref<string | null>(null)
const state = ref(contactFieldsState())

const addressPurposes = computed(() => callsheetStringsOption(props.options, 'address_purposes', CALLSHEET_ADDRESS_PURPOSES))
const pointPurposes = computed(() => callsheetStringsOption(props.options, 'contact_point_purposes', CALLSHEET_POINT_PURPOSES))
/** The loaded contact as a list of one, so it stays non-null in every slot. */
const shown = computed(() => contact.value === null ? [] : [contact.value])
const dates = computed(() => new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium', timeStyle: 'short' }))

async function load(): Promise<void> {
  if (!client) {
    // The route middleware shows the integration as unavailable instead.
    loaded.value = true
    return
  }

  try {
    contact.value = callsheetData<{ data: CallsheetContact }>(await client.GET('/contacts/{contact}', { params: { path: { contact: props.contactId } } })).data
    failed.value = false
    missing.value = false
  } catch (error) {
    const status = atriumStatus(error)

    refused.value = status === 403
    missing.value = status === 404
    failed.value = status !== 403 && status !== 404
  } finally {
    loaded.value = true
  }
}

function edit(): void {
  state.value = contactFieldsState(contact.value)
  action.reset()
  notice.value = null
  editing.value = true
}

function cancelEdit(): void {
  editing.value = false
}

async function save(): Promise<void> {
  notice.value = null

  if (client && await action.run(async () => callsheetData(await client.PATCH('/contacts/{contact}', { params: { path: { contact: props.contactId } }, body: contactFieldsBody(state.value) })))) {
    editing.value = false
    notice.value = t('callsheet.contact.updated')
    await load()
  }
}

async function destroy(): Promise<void> {
  if (!client || !window.confirm(t('callsheet.contact.delete_confirm'))) {
    return
  }

  if (await action.run(async () => callsheetData(await client.DELETE('/contacts/{contact}', { params: { path: { contact: props.contactId } } })))) {
    toast.add({ title: t('callsheet.contact.deleted'), color: 'success' })
    await router.push('/callsheet/contacts')
  }
}

function dated(at: string | null): string {
  return at === null ? '—' : dates.value.format(new Date(at))
}

function scopeOf(item: CallsheetContact): string {
  return item.scope_type === null ? t('callsheet.contact.not_shared') : `${item.scope_type.split('\\').pop() || item.scope_type} #${item.scope_id ?? ''}`
}

function detailItems(item: CallsheetContact): AtriumDetailsItem[] {
  return [
    { key: 'kind', label: t('callsheet.fields.kind'), value: t(`callsheet.kind.${item.kind}`) },
    { key: 'nickname', label: t('callsheet.fields.nickname'), value: item.nickname ?? '—' },
    { key: 'organization', label: t('callsheet.fields.organization'), value: [item.organization, item.organization_unit].filter(Boolean).join(' · ') || '—' },
    { key: 'job_title', label: t('callsheet.fields.job_title'), value: item.job_title ?? '—' },
    { key: 'label', label: t('callsheet.fields.label'), value: item.label ?? '—' },
    { key: 'scope', label: t('callsheet.contact.shared_with'), value: scopeOf(item) },
    { key: 'updated', label: t('callsheet.contact.updated_at'), value: dated(item.updated_at) },
    { key: 'id', label: t('callsheet.contact.id'), value: item.id, mono: true }
  ]
}

void load()
</script>

<template>
  <div class="flex flex-col gap-5" data-testid="callsheet-contact">
    <AtriumNoAccess v-if="refused" />

    <USkeleton v-else-if="!loaded" class="h-48" />

    <AtriumState v-else-if="missing" icon="i-lucide-search-x" :title="t('callsheet.contact.not_found')" data-testid="callsheet-not-found">
      <UButton size="sm" variant="outline" icon="i-lucide-arrow-left" to="/callsheet/contacts" :label="t('callsheet.contacts.all')" />
    </AtriumState>

    <AtriumState v-else-if="failed || contact === null" kind="error" :title="t('callsheet.contact.load_failed')" data-testid="callsheet-load-error">
      <UButton size="sm" variant="outline" icon="i-lucide-refresh-cw" :label="t('callsheet.retry')" data-testid="callsheet-retry" @click="load()" />
    </AtriumState>

    <template v-else>
      <template v-for="item in shown" :key="item.id">
        <AtriumPageHeader :title="callsheetContactTitle(item)">
          <template #title>
            <span class="truncate" data-testid="callsheet-contact-title">{{ callsheetContactTitle(item) }}</span>
          </template>
          <template #description>
            <span class="flex flex-wrap items-center gap-2">
              <span v-if="callsheetContactSubtitle(item)">{{ callsheetContactSubtitle(item) }}</span>
              <UBadge v-if="item.is_self" color="primary" variant="subtle" :label="t('callsheet.contacts.self')" />
              <UBadge v-if="item.is_shared" color="info" variant="subtle" :label="t('callsheet.contacts.shared')" />
            </span>
          </template>
          <UButton v-if="!editing" size="sm" color="neutral" variant="outline" icon="i-lucide-pencil" :label="t('callsheet.contact.edit')" data-testid="callsheet-edit-contact" @click="edit" />
          <UButton
            size="sm"
            color="error"
            variant="outline"
            icon="i-lucide-trash"
            :label="t('callsheet.contact.delete')"
            :loading="action.busy.value"
            data-testid="callsheet-delete-contact"
            @click="destroy"
          />
        </AtriumPageHeader>

        <CallsheetNotices :notice="notice" :message="action.message.value" :forbidden="action.forbidden.value" />

        <UCard v-if="editing" data-testid="callsheet-edit-card">
          <template #header>
            <h2 class="font-medium">{{ t('callsheet.contact.edit') }}</h2>
          </template>
          <UForm :state="state" class="flex flex-col gap-4" data-testid="callsheet-contact-form" @submit="save">
            <CallsheetContactFields v-model="state" :error="action.error" />
            <div class="flex gap-2">
              <UButton type="submit" icon="i-lucide-check" :label="t('callsheet.save')" :loading="action.busy.value" data-testid="callsheet-save-contact" />
              <UButton color="neutral" variant="ghost" :label="t('callsheet.cancel')" data-testid="callsheet-cancel-edit" @click="cancelEdit" />
            </div>
          </UForm>
        </UCard>

        <UCard v-else>
          <AtriumDetails :items="detailItems(item)" data-testid="callsheet-details" />
        </UCard>

        <CallsheetContactAddresses :contact-id="item.id" :addresses="item.addresses ?? []" :purposes="addressPurposes" @changed="load" />
        <CallsheetContactPoints :contact-id="item.id" :points="item.contact_points ?? []" :purposes="pointPurposes" @changed="load" />
        <CallsheetDuplicates :contact-id="item.id" @merged="load" />
      </template>
    </template>
  </div>
</template>
