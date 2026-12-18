/// <reference types="vite/client" />
import type { paths } from '../../client/src/schema'

// Types `useAtriumIntegration('callsheet')`, `useIntegrationQuery('callsheet', …)` and
// `mockPackageApi('callsheet', …)` by Callsheet's API.
declare module '@refactor-circus/atrium' {
  interface AtriumIntegrationPaths {
    callsheet: paths
  }
}
