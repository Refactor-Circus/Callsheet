<script setup lang="ts">
import { callsheetContactPath } from './callsheet'
import { useCallsheetStats } from './useCallsheetStats'

/**
 * The `callsheet.recent-changes` widget: the five contacts changed most
 * recently (`stats.show` `recent_contacts`), each linking to its page. PHP
 * sends it `data: {}`; it shares the stats request with the other widgets.
 */
defineProps<{ data?: Record<string, unknown>, settings?: Record<string, unknown> }>()

const { t, locale } = useI18n()
const { data: stats, status, forbidden } = useCallsheetStats()

const dates = computed(() => new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium', timeStyle: 'short' }))

function updated(at: string | null): string {
  return at === null ? '' : dates.value.format(new Date(at))
}
</script>

<template>
  <div class="flex flex-col gap-3" data-testid="callsheet-recent-changes">
    <p class="text-sm font-medium">{{ t('callsheet.widgets.recent_changes') }}</p>

    <AtriumNoAccess v-if="forbidden" compact />
    <AtriumErrorCard v-else-if="status === 'error'" :message="t('atrium.widget.failed')" />
    <USkeleton v-else-if="stats === null" class="h-10" />

    <UEmpty
      v-else-if="stats.recent_contacts.length === 0"
      icon="i-lucide-contact"
      :title="t('callsheet.widgets.no_contacts')"
      size="xs"
      variant="naked"
      data-testid="callsheet-no-recent"
    />

    <ul v-else class="flex flex-col gap-2">
      <li
        v-for="contact in stats.recent_contacts"
        :key="contact.id"
        class="flex items-center justify-between gap-2 text-sm"
        data-testid="callsheet-recent-contact"
      >
        <ULink :to="callsheetContactPath(contact.id)" class="truncate underline-offset-2 hover:underline">{{ contact.display_name || contact.id }}</ULink>
        <span class="shrink-0 text-muted">{{ updated(contact.updated_at) }}</span>
      </li>
    </ul>
  </div>
</template>
