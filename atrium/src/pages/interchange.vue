<script setup lang="ts">
import CallsheetInterchange from '../components/CallsheetInterchange.vue'

/**
 * `callsheet.interchange`: vCard export and import, inside the screen's
 * extensions.
 */
const { t } = useI18n()

useHead({ title: () => t('callsheet.interchange.title') })
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('callsheet.interchange.title')">
        <template #leading>
          <UButton to="/callsheet/contacts" color="neutral" variant="ghost" icon="i-lucide-arrow-left" :aria-label="t('callsheet.contacts.all')" />
        </template>
      </UDashboardNavbar>
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="callsheet.interchange">
        <CallsheetInterchange />
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
