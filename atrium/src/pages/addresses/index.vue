<script setup lang="ts">
import CallsheetAddresses from '../../components/CallsheetAddresses.vue'
import { CALLSHEET_ADDRESS_PURPOSES, callsheetStringsOption } from '../../components/callsheet'

/**
 * `callsheet.addresses`: every address the user may view, inside the
 * screen's extensions, filtered by the address purposes the host configured.
 */
const { t } = useI18n()

const { data: screen } = useAtriumScreen('callsheet.addresses')
const purposes = computed(() => callsheetStringsOption(screen.value?.data.options as Record<string, unknown> | undefined, 'address_purposes', CALLSHEET_ADDRESS_PURPOSES))

useHead({ title: () => t('callsheet.addresses.title') })
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('callsheet.addresses.title')" />
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="callsheet.addresses">
        <CallsheetAddresses :purposes="purposes" />
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
