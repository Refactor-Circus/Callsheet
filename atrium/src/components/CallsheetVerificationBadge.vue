<script setup lang="ts">
import { callsheetVerificationColor, callsheetVerificationKey } from './callsheet'

/**
 * An address's verification status as a badge: the status in words
 * ("Verified", "Not verified"), coloured by meaning, so colour is never the
 * only signal (WCAG 1.4.1).
 */
const props = defineProps<{ status: string | null }>()

const { t } = useI18n()
</script>

<template>
  <UBadge
    :color="callsheetVerificationColor(props.status)"
    variant="subtle"
    :label="t(callsheetVerificationKey(props.status))"
    :data-status="props.status ?? 'none'"
    data-testid="callsheet-verification"
  />
</template>
