<script setup lang="ts">
import type { TableColumn } from '@refactor-circus/atrium/ui'
import {
  CALLSHEET_PAGE_SIZE,
  callsheetContactPath,
  callsheetContactTitle,
  callsheetData,
  useCallsheet,
  type CallsheetContact,
  type CallsheetContactsQuery,
  type CallsheetPage
} from './callsheet'

/**
 * The body of `callsheet.contacts`: the contacts the user may view
 * (`contacts.index`, the self card first, then by name), searched by `q` and
 * filtered by kind, a page at a time. The search and kind live in the page's
 * query (`?q=grace&kind=person`), so a link can open a filtered list.
 */
const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const client = useCallsheet()

function queryString(key: string): string {
  const value = route.query[key]

  return typeof value === 'string' ? value : ''
}

const filters = reactive({ q: queryString('q'), kind: queryString('kind') })
/** The filters the list shows: what is typed applies only on submit. */
const applied = ref({ ...filters })
const page = ref(1)

const contacts = shallowRef<CallsheetContact[]>([])
const total = ref(0)
/** The first load has answered. */
const loaded = ref(false)
const failed = ref(false)
const forbidden = ref(false)

const kindItems = computed(() => [
  { value: 'person', label: t('callsheet.kind.person') },
  { value: 'organization', label: t('callsheet.kind.organization') }
])

const columns = computed<TableColumn<CallsheetContact>[]>(() => [
  { id: 'name', header: t('callsheet.contacts.name') },
  { id: 'kind', header: t('callsheet.contacts.kind') },
  { id: 'organization', header: t('callsheet.contacts.organization') },
  { id: 'sharing', header: t('callsheet.contacts.sharing') }
])

/** `contacts.index`'s query: the applied filters that are set, and the page. */
function query(): CallsheetContactsQuery {
  const sent: CallsheetContactsQuery = { per_page: CALLSHEET_PAGE_SIZE }

  if (applied.value.q.trim() !== '') {
    sent.q = applied.value.q.trim()
  }

  if (applied.value.kind === 'person' || applied.value.kind === 'organization') {
    sent.kind = applied.value.kind
  }

  if (page.value > 1) {
    sent.page = page.value
  }

  return sent
}

async function load(): Promise<void> {
  if (!client) {
    // The route middleware shows the integration as unavailable instead.
    loaded.value = true
    return
  }

  try {
    const answer = callsheetData<CallsheetPage<CallsheetContact>>(await client.GET('/contacts', { params: { query: query() } }))

    contacts.value = answer.data
    total.value = answer.meta.total
    failed.value = false
    forbidden.value = false
  } catch (error) {
    const status = atriumStatus(error)

    forbidden.value = status === 403
    failed.value = status !== 403
    contacts.value = []
  } finally {
    loaded.value = true
  }
}

async function applyFilters(): Promise<void> {
  applied.value = { ...filters }
  page.value = 1

  const kept = Object.fromEntries(Object.entries(route.query).filter(([key]) => key !== 'q' && key !== 'kind'))
  const set = Object.fromEntries((['q', 'kind'] as const).filter(key => applied.value[key] !== '').map(key => [key, applied.value[key]]))

  await router.replace({ query: { ...kept, ...set } })
  await load()
}

async function resetFilters(): Promise<void> {
  Object.assign(filters, { q: '', kind: '' })
  await applyFilters()
}

async function goTo(target: number): Promise<void> {
  page.value = target
  await load()
}

void load()
</script>

<template>
  <div class="flex flex-col gap-4" data-testid="callsheet-contacts">
    <AtriumNoAccess v-if="forbidden" />

    <template v-else>
      <UForm :state="filters" role="search" :aria-label="t('callsheet.contacts.search_label')" class="grid items-start gap-3 sm:grid-cols-3" data-testid="callsheet-filters" @submit="applyFilters">
        <UFormField :label="t('callsheet.contacts.search')" name="q">
          <UInput v-model="filters.q" type="search" class="w-full" data-testid="callsheet-filter-q" />
        </UFormField>
        <UFormField :label="t('callsheet.contacts.kind')" name="kind">
          <AtriumSelect v-model="filters.kind" :items="kindItems" :blank="t('callsheet.contacts.all_kinds')" class="w-full" data-testid="callsheet-filter-kind" />
        </UFormField>
        <div class="mt-field-label flex gap-2">
          <UButton type="submit" variant="outline" icon="i-lucide-search" :label="t('callsheet.contacts.filter')" data-testid="callsheet-filter" />
          <UButton color="neutral" variant="ghost" icon="i-lucide-x" :label="t('callsheet.contacts.reset')" data-testid="callsheet-reset" @click="resetFilters" />
        </div>
      </UForm>

      <USkeleton v-if="!loaded" class="h-32" />

      <AtriumState v-else-if="failed" kind="error" :title="t('callsheet.contacts.load_failed')" data-testid="callsheet-load-error">
        <UButton size="sm" variant="outline" icon="i-lucide-refresh-cw" :label="t('callsheet.retry')" data-testid="callsheet-retry" @click="load()" />
      </AtriumState>

      <template v-else>
        <UTable :data="contacts" :columns="columns" :caption="t('callsheet.contacts.title')" class="rounded-md border border-default" data-testid="callsheet-contacts-table">
          <template #empty>
            <UEmpty icon="i-lucide-contact" :title="t('callsheet.contacts.none')" variant="naked" data-testid="callsheet-no-contacts" />
          </template>
          <template #name-cell="{ row }">
            <ULink :to="callsheetContactPath(row.original.id)" class="font-medium underline-offset-2 hover:underline" data-testid="callsheet-contact-link">
              {{ callsheetContactTitle(row.original) }}
            </ULink>
          </template>
          <template #kind-cell="{ row }">
            {{ t(`callsheet.kind.${row.original.kind}`) }}
          </template>
          <template #organization-cell="{ row }">
            <span :class="row.original.organization ? '' : 'text-muted'">{{ row.original.organization ?? '—' }}</span>
          </template>
          <template #sharing-cell="{ row }">
            <span class="flex flex-wrap gap-1">
              <UBadge v-if="row.original.is_self" color="primary" variant="subtle" :label="t('callsheet.contacts.self')" data-testid="callsheet-self-badge" />
              <UBadge v-if="row.original.is_shared" color="info" variant="subtle" :label="t('callsheet.contacts.shared')" data-testid="callsheet-shared-badge" />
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
      </template>
    </template>
  </div>
</template>
