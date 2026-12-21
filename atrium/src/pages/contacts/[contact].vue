<script setup lang="ts">
import CallsheetContact from '../../components/CallsheetContact.vue'

/**
 * `callsheet.contact`: one contact, from Callsheet's API, inside the
 * extensions other packages registered for the screen (`atrium.screens.show`,
 * with the contact's id as its record), whose options carry the purposes the
 * host configured.
 */
const { t } = useI18n()
const route = useRoute()

const contactId = computed(() => String(route.params.contact ?? ''))
const { data: screen } = useAtriumScreen('callsheet.contact', contactId)
const options = computed(() => (screen.value?.data.options ?? null) as Record<string, unknown> | null)

useHead({ title: () => t('callsheet.contact.heading') })
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('callsheet.contact.heading')">
        <template #leading>
          <UButton to="/callsheet/contacts" color="neutral" variant="ghost" icon="i-lucide-arrow-left" :aria-label="t('callsheet.contacts.all')" />
        </template>
      </UDashboardNavbar>
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="callsheet.contact" :record="contactId">
        <CallsheetContact :key="contactId" :contact-id="contactId" :options="options" />
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
