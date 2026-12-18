<script setup lang="ts">
import { useCallsheetStats } from './useCallsheetStats'

/**
 * The `callsheet.contacts-by-scope` widget: how many contacts each shared
 * book holds (`stats.show` `contacts_by_scope`), with the contacts not
 * shared with any scope as "Not shared". PHP sends it `data: {}`; it shares
 * the stats request with the other two widgets.
 */
defineProps<{ data?: Record<string, unknown>, settings?: Record<string, unknown> }>()

const { t } = useI18n()
const { data: stats, status, forbidden } = useCallsheetStats()

function scopeName(type: string | null, id: string | null): string {
  if (type === null) {
    return t('callsheet.widgets.not_shared')
  }

  return `${type.split('\\').pop() || type} #${id ?? ''}`
}
</script>

<template>
  <div class="flex flex-col gap-3" data-testid="callsheet-contacts-by-scope">
    <p class="text-sm font-medium">{{ t('callsheet.widgets.contacts_by_scope') }}</p>

    <AtriumNoAccess v-if="forbidden" compact />
    <AtriumErrorCard v-else-if="status === 'error'" :message="t('atrium.widget.failed')" />
    <USkeleton v-else-if="stats === null" class="h-10" />

    <UEmpty
      v-else-if="stats.contacts_by_scope.length === 0"
      icon="i-lucide-users"
      :title="t('callsheet.widgets.no_contacts')"
      size="xs"
      variant="naked"
      data-testid="callsheet-no-scopes"
    />

    <ul v-else class="flex flex-col gap-2">
      <li
        v-for="row in stats.contacts_by_scope"
        :key="`${row.scope_type ?? ''}:${row.scope_id ?? ''}`"
        class="flex items-center justify-between gap-2 text-sm"
        data-testid="callsheet-scope-count"
      >
        <span class="truncate">{{ scopeName(row.scope_type, row.scope_id) }}</span>
        <span class="shrink-0 font-semibold tabular-nums">{{ t('callsheet.widgets.contact_count', row.count) }}</span>
      </li>
    </ul>
  </div>
</template>
