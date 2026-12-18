<script setup lang="ts">
import type { TableColumn } from '@refactor-circus/atrium/ui'
import CallsheetVerificationBadge from './CallsheetVerificationBadge.vue'
import {
  CALLSHEET_PAGE_SIZE,
  callsheetAddressPath,
  callsheetContactPath,
  callsheetData,
  callsheetNeedsAttention,
  useCallsheet,
  type CallsheetAddress,
  type CallsheetAddressesQuery,
  type CallsheetPage,
  type CallsheetResolvedAddress
} from './callsheet'

/**
 * The body of `callsheet.addresses`: every address the user may view
 * (`addresses.index`), filtered by purpose and searched by `q`, a page at a
 * time, each with its country, purposes, verification and "needs
 * attention" badge. The addresses a host keeps on file elsewhere
 * (`meta.on_file`, no id) are listed apart and labelled read-only. The
 * purpose and search live in the page's query.
 */
const props = defineProps<{ purposes: string[] }>()

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const client = useCallsheet()

function queryString(key: string): string {
  const value = route.query[key]

  return typeof value === 'string' ? value : ''
}

const filters = reactive({ q: queryString('q'), purpose: queryString('purpose') })
const applied = ref({ ...filters })
const page = ref(1)

const addresses = shallowRef<CallsheetAddress[]>([])
const total = ref(0)
const onFile = shallowRef<CallsheetResolvedAddress[]>([])
const loaded = ref(false)
const failed = ref(false)
const forbidden = ref(false)

const purposeItems = computed(() => props.purposes.map(purpose => ({ value: purpose, label: t(`callsheet.purpose.${purpose}`, purpose) })))

const columns = computed<TableColumn<CallsheetAddress>[]>(() => [
  { id: 'address', header: t('callsheet.addresses.address') },
  { id: 'country', header: t('callsheet.addresses.country') },
  { id: 'contact', header: t('callsheet.addresses.contact') },
  { id: 'purposes', header: t('callsheet.addresses.purposes') },
  { id: 'status', header: t('callsheet.addresses.status') }
])

function query(): CallsheetAddressesQuery {
  const sent: CallsheetAddressesQuery = { per_page: CALLSHEET_PAGE_SIZE }

  if (applied.value.q.trim() !== '') {
    sent.q = applied.value.q.trim()
  }

  if (applied.value.purpose !== '') {
    // The schema lists the purposes Callsheet ships with; a host may configure others.
    sent.purpose = applied.value.purpose as CallsheetAddressesQuery['purpose']
  }

  if (page.value > 1) {
    sent.page = page.value
  }

  return sent
}

async function load(): Promise<void> {
  if (!client) {
    loaded.value = true
    return
  }

  try {
    const answer = callsheetData<CallsheetPage<CallsheetAddress> & { meta: { on_file?: CallsheetResolvedAddress[] } }>(await client.GET('/addresses', { params: { query: query() } }))

    addresses.value = answer.data
    total.value = answer.meta.total
    onFile.value = answer.meta.on_file ?? []
    failed.value = false
    forbidden.value = false
  } catch (error) {
    const status = atriumStatus(error)

    forbidden.value = status === 403
    failed.value = status !== 403
    addresses.value = []
  } finally {
    loaded.value = true
  }
}

async function applyFilters(): Promise<void> {
  applied.value = { ...filters }
  page.value = 1

  const kept = Object.fromEntries(Object.entries(route.query).filter(([key]) => key !== 'q' && key !== 'purpose'))
  const set = Object.fromEntries((['q', 'purpose'] as const).filter(key => applied.value[key] !== '').map(key => [key, applied.value[key]]))

  await router.replace({ query: { ...kept, ...set } })
  await load()
}

async function resetFilters(): Promise<void> {
  Object.assign(filters, { q: '', purpose: '' })
  await applyFilters()
}

async function goTo(target: number): Promise<void> {
  page.value = target
  await load()
}

void load()
</script>

<template>
  <div class="flex flex-col gap-4" data-testid="callsheet-addresses">
    <AtriumNoAccess v-if="forbidden" />

    <template v-else>
      <UForm :state="filters" role="search" :aria-label="t('callsheet.addresses.search_label')" class="grid items-start gap-3 sm:grid-cols-3" data-testid="callsheet-filters" @submit="applyFilters">
        <UFormField :label="t('callsheet.addresses.search')" name="q">
          <UInput v-model="filters.q" type="search" class="w-full" data-testid="callsheet-filter-q" />
        </UFormField>
        <UFormField :label="t('callsheet.addresses.purpose')" name="purpose">
          <AtriumSelect v-model="filters.purpose" :items="purposeItems" :blank="t('callsheet.addresses.all_purposes')" class="w-full" data-testid="callsheet-filter-purpose" />
        </UFormField>
        <div class="mt-field-label flex gap-2">
          <UButton type="submit" variant="outline" icon="i-lucide-search" :label="t('callsheet.contacts.filter')" data-testid="callsheet-filter" />
          <UButton color="neutral" variant="ghost" icon="i-lucide-x" :label="t('callsheet.contacts.reset')" data-testid="callsheet-reset" @click="resetFilters" />
        </div>
      </UForm>

      <USkeleton v-if="!loaded" class="h-32" />

      <AtriumState v-else-if="failed" kind="error" :title="t('callsheet.addresses.load_failed')" data-testid="callsheet-load-error">
        <UButton size="sm" variant="outline" icon="i-lucide-refresh-cw" :label="t('callsheet.retry')" data-testid="callsheet-retry" @click="load()" />
      </AtriumState>

      <template v-else>
        <UTable :data="addresses" :columns="columns" :caption="t('callsheet.addresses.title')" class="rounded-md border border-default" data-testid="callsheet-addresses-table">
          <template #empty>
            <UEmpty icon="i-lucide-map-pin" :title="t('callsheet.addresses.none')" variant="naked" data-testid="callsheet-no-addresses" />
          </template>
          <template #address-cell="{ row }">
            <ULink :to="callsheetAddressPath(row.original.id)" class="underline-offset-2 hover:underline" data-testid="callsheet-address-link">
              {{ row.original.formatted.single_line }}
            </ULink>
          </template>
          <template #country-cell="{ row }">
            {{ row.original.country_code }}
          </template>
          <template #contact-cell="{ row }">
            <ULink :to="callsheetContactPath(row.original.contact_id)" class="underline-offset-2 hover:underline">{{ t('callsheet.addresses.open_contact') }}</ULink>
          </template>
          <template #purposes-cell="{ row }">
            <span class="flex flex-wrap gap-1">
              <UBadge v-for="purpose in row.original.purposes" :key="purpose" color="neutral" variant="outline" :label="t(`callsheet.purpose.${purpose}`, purpose)" />
            </span>
          </template>
          <template #status-cell="{ row }">
            <span class="flex flex-wrap gap-1">
              <CallsheetVerificationBadge :status="row.original.verification.status" />
              <UBadge v-if="callsheetNeedsAttention(row.original)" color="warning" variant="subtle" icon="i-lucide-triangle-alert" :label="t('callsheet.attention.badge')" data-testid="callsheet-attention-badge" />
            </span>
          </template>
        </UTable>

        <UPagination
          v-if="total > CALLSHEET_PAGE_SIZE"
          :page="page"
          :total="total"
          :items-per-page="CALLSHEET_PAGE_SIZE"
          class="self-end"
          data-testid="callsheet-pagination"
          @update:page="goTo"
        />

        <UCard v-if="onFile.length > 0" data-testid="callsheet-on-file">
          <template #header>
            <div class="flex items-center gap-2">
              <h2 class="font-medium">{{ t('callsheet.addresses.on_file') }}</h2>
              <UBadge color="neutral" variant="outline" icon="i-lucide-lock" :label="t('callsheet.addresses.read_only')" />
            </div>
          </template>
          <ul class="flex flex-col gap-2 text-sm">
            <li v-for="(resolved, index) in onFile" :key="`${resolved.source}:${resolved.source_address_id ?? index}`" class="flex flex-wrap items-center justify-between gap-2" data-testid="callsheet-on-file-address">
              <span class="flex min-w-0 flex-col">
                <span>{{ resolved.formatted.single_line }}</span>
                <span class="text-muted">{{ [resolved.contact_name, resolved.source].filter(Boolean).join(' · ') }}</span>
              </span>
              <UBadge color="neutral" variant="outline" :label="t(`callsheet.purpose.${resolved.purpose}`, resolved.purpose)" />
            </li>
          </ul>
        </UCard>
      </template>
    </template>
  </div>
</template>
