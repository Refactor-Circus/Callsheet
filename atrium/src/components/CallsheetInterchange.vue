<script setup lang="ts">
import CallsheetNotices from './CallsheetNotices.vue'
import { callsheetData, callsheetLoosely, useCallsheet, useCallsheetAction, type CallsheetImported, type CallsheetImportBody } from './callsheet'

/**
 * The body of `callsheet.interchange`: vCard export and import.
 *
 * Export downloads the contacts the user may view (all, those matching a
 * search, or only their own book) as vCard 4.0 (`text/vcard`) or jCard (`application/vcard+json`)
 * through `contacts.export`, saved as a file from a Blob. Import uploads a
 * `.vcf` file (`contacts.import`, multipart) and reports how many cards were
 * created, updated and skipped, the properties it dropped and each issue.
 */
const { t } = useI18n()
const client = useCallsheet()
const exporting = useCallsheetAction()
const importing = useCallsheetAction()

const exportForm = reactive({ format: 'vcard' as 'vcard' | 'jcard', q: '', own: false })
const file = ref<File | null>(null)
const result = shallowRef<CallsheetImported | null>(null)
const notice = ref<string | null>(null)

const formatItems = computed(() => [
  { value: 'vcard', label: t('callsheet.interchange.vcard') },
  { value: 'jcard', label: t('callsheet.interchange.jcard') }
])

/** Saves `content` as `name` through a temporary object URL. */
function download(content: string, name: string, type: string): void {
  const url = URL.createObjectURL(new Blob([content], { type }))
  const link = document.createElement('a')

  link.href = url
  link.download = name
  link.click()
  URL.revokeObjectURL(url)
}

async function exportContacts(): Promise<void> {
  notice.value = null

  if (!client) {
    return
  }

  const json = exportForm.format === 'jcard'

  if (await exporting.run(async () => {
    const answer = await client.GET('/contacts/export', {
      params: { query: { format: exportForm.format, ...(exportForm.q.trim() !== '' ? { q: exportForm.q.trim() } : {}), ...(exportForm.own ? { owner: 'me' as const } : {}) } },
      parseAs: 'text'
    })

    download(callsheetData<string>(answer), json ? 'contacts.json' : 'contacts.vcf', json ? 'application/vcard+json' : 'text/vcard')
  })) {
    notice.value = t('callsheet.interchange.exported')
  }
}

async function importContacts(): Promise<void> {
  notice.value = null
  result.value = null

  if (!client || file.value === null) {
    return
  }

  const body = new FormData()
  body.append('file', file.value)

  const answer: { imported: CallsheetImported | null } = { imported: null }

  if (await importing.run(async () => {
    answer.imported = callsheetData<{ data: CallsheetImported }>(await client.POST('/contacts/import', { body: callsheetLoosely<CallsheetImportBody>(body) })).data
  })) {
    result.value = answer.imported
    file.value = null
  }
}
</script>

<template>
  <div class="grid gap-5 lg:grid-cols-2" data-testid="callsheet-interchange">
    <UCard data-testid="callsheet-export">
      <template #header>
        <h2 class="font-medium">{{ t('callsheet.interchange.export') }}</h2>
      </template>
      <UForm :state="exportForm" class="flex flex-col gap-4" @submit="exportContacts">
        <CallsheetNotices :notice="notice" :message="exporting.message.value" :forbidden="exporting.forbidden.value" />
        <URadioGroup v-model="exportForm.format" :legend="t('callsheet.interchange.format')" :items="formatItems" data-testid="callsheet-export-format" />
        <UFormField :label="t('callsheet.interchange.search')" name="q" :hint="t('callsheet.interchange.search_hint')">
          <UInput v-model="exportForm.q" type="search" class="w-full" data-testid="callsheet-export-q" />
        </UFormField>
        <UCheckbox v-model="exportForm.own" :label="t('callsheet.interchange.own_only')" data-testid="callsheet-export-own" />
        <UButton type="submit" icon="i-lucide-download" :label="t('callsheet.interchange.download')" :loading="exporting.busy.value" class="self-start" data-testid="callsheet-export-submit" />
      </UForm>
    </UCard>

    <UCard data-testid="callsheet-import">
      <template #header>
        <h2 class="font-medium">{{ t('callsheet.interchange.import') }}</h2>
      </template>
      <UForm :state="{ file }" class="flex flex-col gap-4" @submit="importContacts">
        <CallsheetNotices :message="importing.message.value" :forbidden="importing.forbidden.value" />
        <p class="text-sm text-muted">{{ t('callsheet.address_form.required_note') }}</p>
        <UFormField :label="t('callsheet.interchange.file')" name="file" required :description="t('callsheet.interchange.file_hint')" :error="importing.error('file')">
          <UFileUpload
            v-model="file"
            accept=".vcf,text/vcard,text/x-vcard"
            :label="t('callsheet.interchange.drop')"
            class="w-full"
            data-testid="callsheet-import-file"
          >
            <!-- A vCard has no picture: the default leading <img> would show a
                 broken preview of the text file, with no text alternative. -->
            <template #file-leading="{ ui }">
              <UAvatar icon="i-lucide-contact" :class="ui.fileLeadingAvatar()" />
            </template>
          </UFileUpload>
        </UFormField>
        <UButton type="submit" icon="i-lucide-upload" :label="t('callsheet.interchange.upload')" :loading="importing.busy.value" :disabled="file === null" class="self-start" data-testid="callsheet-import-submit" />
      </UForm>

      <div role="status" aria-live="polite" class="mt-4" data-testid="callsheet-import-region">
        <div v-if="result" class="flex flex-col gap-3" data-testid="callsheet-import-result">
          <p class="font-medium">{{ t('callsheet.interchange.imported') }}</p>
          <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <AtriumStat :label="t('callsheet.interchange.created')" :value="result.created" tone="success" data-testid="callsheet-import-created" />
            <AtriumStat :label="t('callsheet.interchange.updated')" :value="result.updated" data-testid="callsheet-import-updated" />
            <AtriumStat :label="t('callsheet.interchange.skipped')" :value="result.skipped" tone="neutral" data-testid="callsheet-import-skipped" />
            <AtriumStat :label="t('callsheet.interchange.dropped')" :value="result.dropped_properties" tone="warning" data-testid="callsheet-import-dropped" />
          </div>
          <ul v-if="result.issues.length > 0" class="text-sm" data-testid="callsheet-import-issues">
            <li v-for="(issue, index) in result.issues" :key="index">{{ t('callsheet.interchange.issue', { card: issue.card, path: issue.path, code: issue.code }) }}</li>
          </ul>
        </div>
      </div>
    </UCard>
  </div>
</template>
