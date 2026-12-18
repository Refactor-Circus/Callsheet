import { integrationData, useIntegrationQuery } from '@refactor-circus/atrium'
import type { CallsheetStats } from './callsheet'

/**
 * Callsheet's `stats.show`, which all three of its widgets read: one request
 * per dashboard load, shared while any of them is mounted.
 */
export function useCallsheetStats() {
  return useIntegrationQuery('callsheet', 'callsheet.stats.show', async client => integrationData(await client.GET('/stats')).data as CallsheetStats)
}
