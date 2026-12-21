<script setup lang="ts">
import CallsheetNotices from './CallsheetNotices.vue'
import {
  CALLSHEET_POINT_KINDS,
  callsheetBlankToNull,
  callsheetData,
  useCallsheet,
  useCallsheetAction,
  type CallsheetContactPoint,
  type CallsheetNewContactPoint
} from './callsheet'

/**
 * A contact's phones, emails, URLs and handles. Values show exactly as the
 * API answers them: masked (`m***@example.com`) unless the user may update
 * the contact, and then marked "masked"; the screen never tries to unmask
 * them. Each shows its purposes, whether it is the primary of its kind,
 * whether its value is valid, and who verified it. A point can be added
 * (`contacts.points.store`) or removed (`points.destroy`, after a
 * confirmation); `changed` reloads the contact.
 */
const props = defineProps<{ contactId: string, points: CallsheetContactPoint[], purposes: string[] }>()
const emit = defineEmits<{ changed: [] }>()

const { t, locale } = useI18n()
const client = useCallsheet()
const action = useCallsheetAction()
const notice = ref<string | null>(null)

const blank = () => ({ kind: 'email' as CallsheetNewContactPoint['kind'], value: '', label: '', service: '', purposes: [] as string[], primary: false })
const form = reactive(blank())

const kindItems = computed(() => CALLSHEET_POINT_KINDS.map(kind => ({ value: kind, label: t(`callsheet.point_kind.${kind}`) })))
const purposeItems = computed(() => props.purposes.map(purpose => ({ value: purpose, label: t(`callsheet.purpose.${purpose}`, purpose) })))
const dates = computed(() => new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium' }))

async function add(): Promise<void> {
  notice.value = null

  if (!client) {
    return
  }

  const body: CallsheetNewContactPoint = {
    kind: form.kind,
    value: form.value.trim(),
    label: callsheetBlankToNull(form.label),
    purposes: form.purposes as CallsheetNewContactPoint['purposes'],
    primary: form.primary,
    ...(form.kind === 'handle' ? { service: callsheetBlankToNull(form.service) } : {})
  }

  if (await action.run(async () => callsheetData(await client.POST('/contacts/{contact}/contact-points', { params: { path: { contact: props.contactId } }, body })))) {
    Object.assign(form, blank())
    notice.value = t('callsheet.points.added')
    emit('changed')
  }
}

async function remove(point: CallsheetContactPoint): Promise<void> {
  notice.value = null

  if (!client || !window.confirm(t('callsheet.points.remove_confirm', { value: point.display ?? point.value ?? '' }))) {
    return
  }

  if (await action.run(async () => callsheetData(await client.DELETE('/contact-points/{point}', { params: { path: { point: point.id } } })))) {
    notice.value = t('callsheet.points.removed')
    emit('changed')
  }
}

function verifiedOn(point: CallsheetContactPoint): string {
  return point.verification.verified_at === null ? '' : dates.value.format(new Date(point.verification.verified_at))
}
</script>

<template>
  <UCard data-testid="callsheet-points-panel">
    <template #header>
      <h2 class="font-medium">{{ t('callsheet.points.title') }}</h2>
    </template>

    <div class="flex flex-col gap-4">
      <CallsheetNotices :notice="notice" :message="action.message.value" :forbidden="action.forbidden.value" />

      <UEmpty v-if="points.length === 0" icon="i-lucide-phone" :title="t('callsheet.points.none')" size="xs" variant="naked" data-testid="callsheet-no-points" />

      <ul v-else class="flex flex-col divide-y divide-default">
        <li v-for="point in points" :key="point.id" class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm" data-testid="callsheet-point">
          <div class="flex min-w-0 flex-col gap-1">
            <span class="flex flex-wrap items-center gap-2">
              <span class="text-muted">{{ t(`callsheet.point_kind.${point.kind}`) }}<template v-if="point.service"> · {{ point.service }}</template></span>
              <span class="font-medium break-all" data-testid="callsheet-point-value">{{ point.display ?? point.value }}</span>
              <UBadge v-if="point.masked" color="neutral" variant="outline" icon="i-lucide-eye-off" :label="t('callsheet.points.masked')" data-testid="callsheet-point-masked" />
            </span>
            <span class="flex flex-wrap items-center gap-1">
              <UBadge v-if="point.is_primary" color="primary" variant="subtle" :label="t('callsheet.points.primary')" />
              <UBadge v-if="!point.is_valid" color="warning" variant="subtle" icon="i-lucide-triangle-alert" :label="t('callsheet.points.invalid')" data-testid="callsheet-point-invalid" />
              <UBadge
                v-if="point.verification.verified_at"
                color="success"
                variant="subtle"
                icon="i-lucide-badge-check"
                :label="t('callsheet.points.verified_by', { source: point.verification.source ?? t('callsheet.points.unknown_source'), date: verifiedOn(point) })"
                data-testid="callsheet-point-verified"
              />
              <UBadge v-else color="neutral" variant="subtle" :label="t('callsheet.points.unverified')" />
              <UBadge v-for="purpose in point.purposes" :key="purpose" color="neutral" variant="outline" :label="t(`callsheet.purpose.${purpose}`, purpose)" />
              <span v-if="point.label" class="text-muted">{{ point.label }}</span>
            </span>
          </div>
          <UButton
            size="xs"
            color="neutral"
            variant="ghost"
            icon="i-lucide-trash"
            :label="t('callsheet.points.remove')"
            :aria-label="t('callsheet.points.remove_named', { value: point.display ?? point.value ?? '' })"
            data-testid="callsheet-point-remove"
            @click="remove(point)"
          />
        </li>
      </ul>

      <UForm :state="form" class="grid items-start gap-3 sm:grid-cols-2" data-testid="callsheet-point-form" @submit="add">
        <p class="text-sm text-muted sm:col-span-2">{{ t('callsheet.address_form.required_note') }}</p>
        <UFormField :label="t('callsheet.points.kind')" name="kind" required :error="action.error('kind')">
          <USelect v-model="form.kind" :items="kindItems" class="w-full" data-testid="callsheet-point-kind" />
        </UFormField>
        <UFormField :label="t('callsheet.points.value')" name="value" required :hint="t(`callsheet.points.value_hint.${form.kind}`)" :error="action.error('value')">
          <UInput v-model="form.value" required class="w-full" data-testid="callsheet-point-value-input" />
        </UFormField>
        <UFormField v-if="form.kind === 'handle'" :label="t('callsheet.points.service')" name="service" required :error="action.error('service')">
          <UInput v-model="form.service" required class="w-full" data-testid="callsheet-point-service" />
        </UFormField>
        <UFormField :label="t('callsheet.points.label')" name="label" :error="action.error('label')">
          <UInput v-model="form.label" class="w-full" data-testid="callsheet-point-label" />
        </UFormField>
        <UFormField :label="t('callsheet.points.purposes')" name="purposes" :error="action.error('purposes')">
          <UCheckboxGroup v-model="form.purposes" :items="purposeItems" orientation="horizontal" data-testid="callsheet-point-purposes" />
        </UFormField>
        <UCheckbox v-model="form.primary" :label="t('callsheet.points.make_primary')" class="mt-field-label" data-testid="callsheet-point-primary" />
        <UButton type="submit" icon="i-lucide-plus" :label="t('callsheet.points.add')" :loading="action.busy.value" class="self-start" data-testid="callsheet-point-add" />
      </UForm>
    </div>
  </UCard>
</template>
