<script setup lang="ts">
import CallsheetAddress from '../../components/CallsheetAddress.vue'
import { CALLSHEET_ADDRESS_PURPOSES, callsheetStringsOption } from '../../components/callsheet'

/**
 * `callsheet.address`: one address, its verification and the
 * country-driven form, inside the screen's extensions (with the address's
 * id as its record), offering the address purposes the host configured.
 */
const { t } = useI18n()
const route = useRoute()

const addressId = computed(() => String(route.params.address ?? ''))
const { data: screen } = useAtriumScreen('callsheet.address', addressId)
const purposes = computed(() => callsheetStringsOption(screen.value?.data.options as Record<string, unknown> | undefined, 'address_purposes', CALLSHEET_ADDRESS_PURPOSES))

useHead({ title: () => t('callsheet.address.heading') })
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('callsheet.address.heading')">
        <template #leading>
          <UButton to="/callsheet/addresses" color="neutral" variant="ghost" icon="i-lucide-arrow-left" :aria-label="t('callsheet.addresses.all')" />
        </template>
      </UDashboardNavbar>
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="callsheet.address" :record="addressId">
        <CallsheetAddress :key="addressId" :address-id="addressId" :purposes="purposes" />
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
