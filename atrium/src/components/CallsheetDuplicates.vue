<script setup lang="ts">
import CallsheetNotices from './CallsheetNotices.vue'
import { callsheetContactPath, callsheetData, useCallsheet, useCallsheetAction, type CallsheetDuplicate } from './callsheet'

/**
 * The contacts that look like this one (`contacts.duplicates?contact_id=`),
 * each with its score and the reasons (same name, email, phone, address or
 * organization). "Merge into this contact" moves the other's addresses,
 * contact points and defaults here and deletes it (`contacts.merge`, this
 * contact surviving), after a confirmation; `merged` reloads the contact.
 */
const props = defineProps<{ contactId: string }>()
const emit = defineEmits<{ merged: [] }>()

const { t } = useI18n()
const client = useCallsheet()
const action = useCallsheetAction()
const notice = ref<string | null>(null)

const duplicates = shallowRef<CallsheetDuplicate[]>([])
const loaded = ref(false)
const failed = ref(false)

/** The other contact of a candidate pair: asked by `contact_id`, the contact is always the pair's first. */
function other(candidate: CallsheetDuplicate): string {
  return candidate.duplicate_id
}

async function load(): Promise<void> {
  if (!client) {
    loaded.value = true
    return
  }

  try {
    duplicates.value = callsheetData<{ data: CallsheetDuplicate[] }>(await client.GET('/contacts/duplicates', { params: { query: { contact_id: props.contactId } } })).data
    failed.value = false
  } catch {
    failed.value = true
  } finally {
    loaded.value = true
  }
}

async function merge(candidate: CallsheetDuplicate): Promise<void> {
  notice.value = null

  if (!client || !window.confirm(t('callsheet.duplicates.merge_confirm', { name: candidate.display_name }))) {
    return
  }

  if (await action.run(async () => callsheetData(await client.POST('/contacts/merge', { body: { survivor_id: props.contactId, merged_ids: [other(candidate)] } })))) {
    notice.value = t('callsheet.duplicates.merged', { name: candidate.display_name })
    emit('merged')
    await load()
  }
}

void load()
</script>

<template>
  <UCard data-testid="callsheet-duplicates-panel">
    <template #header>
      <h2 class="font-medium">{{ t('callsheet.duplicates.title') }}</h2>
    </template>

    <div class="flex flex-col gap-3">
      <CallsheetNotices :notice="notice" :message="action.message.value ?? action.error('merged_ids') ?? null" :forbidden="action.forbidden.value" />

      <USkeleton v-if="!loaded" class="h-10" />
      <p v-else-if="failed" class="text-sm text-muted" data-testid="callsheet-duplicates-failed">{{ t('callsheet.duplicates.load_failed') }}</p>
      <p v-else-if="duplicates.length === 0" class="text-sm text-muted" data-testid="callsheet-no-duplicates">{{ t('callsheet.duplicates.none') }}</p>

      <ul v-else class="flex flex-col gap-2">
        <li v-for="candidate in duplicates" :key="other(candidate)" class="flex flex-wrap items-center justify-between gap-2 text-sm" data-testid="callsheet-duplicate">
          <span class="flex min-w-0 flex-col gap-1">
            <ULink :to="callsheetContactPath(other(candidate))" class="font-medium underline-offset-2 hover:underline">{{ candidate.display_name }}</ULink>
            <span class="flex flex-wrap items-center gap-1">
              <span class="text-muted">{{ t('callsheet.duplicates.score', { score: Math.round(candidate.score * 100) }) }}</span>
              <UBadge v-for="reason in candidate.reasons" :key="reason" color="neutral" variant="outline" :label="t(`callsheet.duplicates.reason.${reason}`, reason)" />
            </span>
          </span>
          <UButton
            size="xs"
            color="warning"
            variant="outline"
            icon="i-lucide-merge"
            :label="t('callsheet.duplicates.merge')"
            :aria-label="t('callsheet.duplicates.merge_named', { name: candidate.display_name })"
            :loading="action.busy.value"
            data-testid="callsheet-merge"
            @click="merge(candidate)"
          />
        </li>
      </ul>
    </div>
  </UCard>
</template>
