import createClient from 'openapi-fetch';
/**
 * Create a client for Callsheet's JSON API.
 *
 * `baseUrl` is the host's `callsheet.routes.prefix` URL, for example
 * `https://app.test/callsheet`: the document's paths are relative to it.
 *
 * ```ts
 * const callsheet = createCallsheetClient({ baseUrl: '/callsheet', credentials: 'include' });
 * const { data } = await callsheet.GET('/contacts', { params: { query: { q: 'grace' } } });
 * ```
 */
export function createCallsheetClient(options) {
    return createClient(options);
}
