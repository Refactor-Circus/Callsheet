<script setup lang="ts">
import CallsheetContacts from '../../components/CallsheetContacts.vue'

/**
 * `callsheet.contacts`: the contacts the user may view, from Callsheet's
 * API, inside the extensions other packages registered for the screen
 * (`atrium.screens.show`).
 */
const { t } = useI18n()

useHead({ title: () => t('callsheet.contacts.title') })
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('callsheet.contacts.title')">
        <template #right>
          <UButton to="/callsheet/interchange" color="neutral" variant="outline" icon="i-lucide-arrow-down-up" :label="t('callsheet.interchange.title')" data-testid="callsheet-interchange-link" />
          <UButton to="/callsheet/contacts/new" icon="i-lucide-plus" :label="t('callsheet.contacts.new')" data-testid="callsheet-new-contact" />
        </template>
      </UDashboardNavbar>
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="callsheet.contacts">
        <CallsheetContacts />
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
