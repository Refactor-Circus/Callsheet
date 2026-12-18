<script setup lang="ts">
import CallsheetNewContact from '../../components/CallsheetNewContact.vue'

/**
 * `callsheet.contact-new`: a form creating a contact in the user's own
 * book, inside the screen's extensions.
 */
const { t } = useI18n()

useHead({ title: () => t('callsheet.new_contact.title') })
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('callsheet.new_contact.title')">
        <template #leading>
          <UButton to="/callsheet/contacts" color="neutral" variant="ghost" icon="i-lucide-arrow-left" :aria-label="t('callsheet.contacts.all')" />
        </template>
      </UDashboardNavbar>
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="callsheet.contact-new">
        <CallsheetNewContact />
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
