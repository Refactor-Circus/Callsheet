import { type Client, type ClientOptions } from 'openapi-fetch';
import type { components, paths } from '../src/schema.js';
export type { components, operations, paths } from '../src/schema.js';
/**
 * Options for `createCallsheetClient`: openapi-fetch's own (`fetch`,
 * `headers`, `credentials`, ...), with `baseUrl` required.
 */
export type CallsheetClientOptions = ClientOptions & {
    baseUrl: string;
};
/** A typed fetch client for Callsheet's JSON API. */
export type CallsheetClient = Client<paths>;
/** Every schema of the API (resources and request bodies), by name. */
export type CallsheetSchemas = components['schemas'];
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
export declare function createCallsheetClient(options: CallsheetClientOptions): CallsheetClient;
