<script setup lang="ts">
import { callsheetAddressPath } from './callsheet'
import { useCallsheetStats } from './useCallsheetStats'

/**
 * The `callsheet.addresses-needing-attention` widget: how many addresses
 * were kept with validation issues or could not be verified
 * (`stats.show` `addresses_needing_attention`), and the five changed last
 * (`attention_addresses`), each linking to its address with the reason in
 * words. PHP sends it `data: {}`; it shares the stats request.
 */
defineProps<{ data?: Record<string, unknown>, settings?: Record<string, unknown> }>()

const { t } = useI18n()
const { data: stats, status, forbidden } = useCallsheetStats()
</script>

<template>
  <div class="flex flex-col gap-3" data-testid="callsheet-addresses-needing-attention">
    <p class="text-sm font-medium">{{ t('callsheet.widgets.needing_attention') }}</p>

    <AtriumNoAccess v-if="forbidden" compact />
    <AtriumErrorCard v-else-if="status === 'error'" :message="t('atrium.widget.failed')" />
    <USkeleton v-else-if="stats === null" class="h-10" />

    <template v-else>
      <AtriumStat
        :label="t('callsheet.widgets.attention_count')"
        :value="stats.addresses_needing_attention"
        :tone="stats.addresses_needing_attention > 0 ? 'warning' : 'neutral'"
        data-testid="callsheet-attention-count"
      />

      <ul v-if="stats.attention_addresses.length > 0" class="flex flex-col gap-2">
        <li
          v-for="address in stats.attention_addresses"
          :key="address.id"
          class="flex flex-wrap items-center justify-between gap-2 text-sm"
          data-testid="callsheet-attention-address"
        >
          <ULink :to="callsheetAddressPath(address.id)" class="truncate underline-offset-2 hover:underline">{{ address.contact_name || address.contact_id }} ({{ address.country_code }})</ULink>
          <span class="flex gap-1">
            <UBadge
              v-for="reason in address.reasons"
              :key="reason"
              color="warning"
              variant="subtle"
              :label="t(`callsheet.attention.${reason}`)"
            />
          </span>
        </li>
      </ul>
    </template>
  </div>
</template>
