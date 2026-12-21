<script setup lang="ts">
import CallsheetContactFields from './CallsheetContactFields.vue'
import CallsheetNotices from './CallsheetNotices.vue'
import { callsheetContactPath, callsheetData, useCallsheet, useCallsheetAction, type CallsheetContact, type CallsheetDuplicate } from './callsheet'
import { contactFieldsBody, contactFieldsState } from './contactFields'

/**
 * The body of `callsheet.contact-new`: the contact's fields, created in the
 * user's own book through `contacts.store`. A 422 shows on its fields. When
 * the API suggests likely duplicates (`possible_duplicates`), they are listed
 * with links before moving on; otherwise the new contact opens.
 */
const { t } = useI18n()
const router = useRouter()
const client = useCallsheet()
const action = useCallsheetAction()

const state = ref(contactFieldsState())
const created = shallowRef<CallsheetContact | null>(null)
const duplicates = computed<CallsheetDuplicate[]>(() => created.value?.possible_duplicates ?? [])

async function save(): Promise<void> {
  if (!client) {
    return
  }

  const result: { contact: CallsheetContact | null } = { contact: null }

  const saved = await action.run(async () => {
    result.contact = callsheetData<{ data: CallsheetContact }>(await client.POST('/contacts', { body: contactFieldsBody(state.value) })).data
  })

  if (!saved || result.contact === null) {
    return
  }

  if ((result.contact.possible_duplicates ?? []).length > 0) {
    created.value = result.contact
    return
  }

  await router.push(callsheetContactPath(result.contact.id))
}
</script>

<template>
  <div class="flex flex-col gap-4" data-testid="callsheet-new-contact-form">
    <CallsheetNotices :message="action.message.value" :forbidden="action.forbidden.value" />

    <UCard v-if="created" data-testid="callsheet-created">
      <div role="status" class="flex flex-col gap-3">
        <p class="font-medium">{{ t('callsheet.new_contact.created_with_duplicates') }}</p>
        <ul class="flex flex-col gap-2">
          <li v-for="duplicate in duplicates" :key="duplicate.duplicate_id" class="flex items-center justify-between gap-2 text-sm" data-testid="callsheet-possible-duplicate">
            <ULink :to="callsheetContactPath(duplicate.duplicate_id)" class="underline-offset-2 hover:underline">{{ duplicate.display_name }}</ULink>
            <span class="text-muted">{{ t('callsheet.duplicates.score', { score: Math.round(duplicate.score * 100) }) }}</span>
          </li>
        </ul>
        <UButton :to="callsheetContactPath(created.id)" icon="i-lucide-arrow-right" :label="t('callsheet.new_contact.open')" class="self-start" data-testid="callsheet-open-created" />
      </div>
    </UCard>

    <UForm v-else :state="state" class="flex flex-col gap-4" data-testid="callsheet-contact-form" @submit="save">
      <CallsheetContactFields v-model="state" :error="action.error" />
      <div class="flex gap-2">
        <UButton type="submit" icon="i-lucide-check" :label="t('callsheet.new_contact.create')" :loading="action.busy.value" data-testid="callsheet-create-contact" />
        <UButton to="/callsheet/contacts" color="neutral" variant="ghost" :label="t('callsheet.cancel')" />
      </div>
    </UForm>
  </div>
</template>
