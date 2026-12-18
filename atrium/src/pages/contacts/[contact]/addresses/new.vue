<script setup lang="ts">
import CallsheetNewAddress from '../../../../components/CallsheetNewAddress.vue'
import { CALLSHEET_ADDRESS_PURPOSES, callsheetContactPath, callsheetStringsOption } from '../../../../components/callsheet'

/**
 * `callsheet.address-new`: the country-driven address form for one contact,
 * inside the screen's extensions (with the contact's id as its record),
 * offering the address purposes the host configured.
 */
const { t } = useI18n()
const route = useRoute()

const contactId = computed(() => String(route.params.contact ?? ''))
const { data: screen } = useAtriumScreen('callsheet.address-new', contactId)
const purposes = computed(() => callsheetStringsOption(screen.value?.data.options as Record<string, unknown> | undefined, 'address_purposes', CALLSHEET_ADDRESS_PURPOSES))

useHead({ title: () => t('callsheet.address.new_heading') })
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('callsheet.address.new_heading')">
        <template #leading>
          <UButton :to="callsheetContactPath(contactId)" color="neutral" variant="ghost" icon="i-lucide-arrow-left" :aria-label="t('callsheet.address.back_to_contact')" />
        </template>
      </UDashboardNavbar>
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="callsheet.address-new" :record="contactId">
        <CallsheetNewAddress :key="contactId" :contact-id="contactId" :purposes="purposes" />
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
