import { a as e, l as t, s as n } from "./chunks/callsheet-Bk70gorK.js";
import { UBadge as r, UEmpty as i, ULink as a, USkeleton as o } from "@refactor-circus/atrium/ui";
import { AtriumErrorCard as s, AtriumNoAccess as c, AtriumStat as l, defineAtriumModule as u, integrationData as d, mergeAtriumMessages as f, useAtriumIntegration as p, useIntegrationQuery as m } from "@refactor-circus/atrium";
import { Fragment as h, computed as g, createBlock as _, createCommentVNode as v, createElementBlock as y, createElementVNode as b, createTextVNode as x, createVNode as S, defineComponent as C, openBlock as w, renderList as T, toDisplayString as E, unref as D, withCtx as O } from "vue";
import { useI18n as k } from "vue-i18n";
// src/components/useCallsheetStats.ts
function A() {
	return m("callsheet", "callsheet.stats.show", async (e) => d(await e.GET("/stats")).data);
}
// src/components/CallsheetAddressesNeedingAttention.vue?vue&type=script&setup=true&lang.ts
var j = {
	class: "flex flex-col gap-3",
	"data-testid": "callsheet-addresses-needing-attention"
}, M = { class: "text-sm font-medium" }, N = {
	key: 0,
	class: "flex flex-col gap-2"
}, P = { class: "flex gap-1" }, F = /* @__PURE__ */ C({
	__name: "CallsheetAddressesNeedingAttention",
	props: {
		data: {},
		settings: {}
	},
	setup(t) {
		let { t: n } = k(), { data: i, status: u, forbidden: d } = A();
		return (t, f) => {
			let p = c, m = s, g = o, C = l, k = a, A = r;
			return w(), y("div", j, [b("p", M, E(D(n)("callsheet.widgets.needing_attention")), 1), D(d) ? (w(), _(p, {
				key: 0,
				compact: ""
			})) : D(u) === "error" ? (w(), _(m, {
				key: 1,
				message: D(n)("atrium.widget.failed")
			}, null, 8, ["message"])) : D(i) === null ? (w(), _(g, {
				key: 2,
				class: "h-10"
			})) : (w(), y(h, { key: 3 }, [S(C, {
				label: D(n)("callsheet.widgets.attention_count"),
				value: D(i).addresses_needing_attention,
				tone: D(i).addresses_needing_attention > 0 ? "warning" : "neutral",
				"data-testid": "callsheet-attention-count"
			}, null, 8, [
				"label",
				"value",
				"tone"
			]), D(i).attention_addresses.length > 0 ? (w(), y("ul", N, [(w(!0), y(h, null, T(D(i).attention_addresses, (t) => (w(), y("li", {
				key: t.id,
				class: "flex flex-wrap items-center justify-between gap-2 text-sm",
				"data-testid": "callsheet-attention-address"
			}, [S(k, {
				to: D(e)(t.id),
				class: "truncate underline-offset-2 hover:underline"
			}, {
				default: O(() => [x(E(t.contact_name || t.contact_id) + " (" + E(t.country_code) + ")", 1)]),
				_: 2
			}, 1032, ["to"]), b("span", P, [(w(!0), y(h, null, T(t.reasons, (e) => (w(), _(A, {
				key: e,
				color: "warning",
				variant: "subtle",
				label: D(n)(`callsheet.attention.${e}`)
			}, null, 8, ["label"]))), 128))])]))), 128))])) : v("", !0)], 64))]);
		};
	}
}), I = {
	class: "flex flex-col gap-3",
	"data-testid": "callsheet-contacts-by-scope"
}, L = { class: "text-sm font-medium" }, R = {
	key: 4,
	class: "flex flex-col gap-2"
}, z = { class: "truncate" }, B = { class: "shrink-0 font-semibold tabular-nums" }, V = /* @__PURE__ */ C({
	__name: "CallsheetContactsByScope",
	props: {
		data: {},
		settings: {}
	},
	setup(e) {
		let { t } = k(), { data: n, status: r, forbidden: a } = A();
		function l(e, n) {
			return e === null ? t("callsheet.widgets.not_shared") : `${e.split("\\").pop() || e} #${n ?? ""}`;
		}
		return (e, u) => {
			let d = c, f = s, p = o, m = i;
			return w(), y("div", I, [b("p", L, E(D(t)("callsheet.widgets.contacts_by_scope")), 1), D(a) ? (w(), _(d, {
				key: 0,
				compact: ""
			})) : D(r) === "error" ? (w(), _(f, {
				key: 1,
				message: D(t)("atrium.widget.failed")
			}, null, 8, ["message"])) : D(n) === null ? (w(), _(p, {
				key: 2,
				class: "h-10"
			})) : D(n).contacts_by_scope.length === 0 ? (w(), _(m, {
				key: 3,
				icon: "i-lucide-users",
				title: D(t)("callsheet.widgets.no_contacts"),
				size: "xs",
				variant: "naked",
				"data-testid": "callsheet-no-scopes"
			}, null, 8, ["title"])) : (w(), y("ul", R, [(w(!0), y(h, null, T(D(n).contacts_by_scope, (e) => (w(), y("li", {
				key: `${e.scope_type ?? ""}:${e.scope_id ?? ""}`,
				class: "flex items-center justify-between gap-2 text-sm",
				"data-testid": "callsheet-scope-count"
			}, [b("span", z, E(l(e.scope_type, e.scope_id)), 1), b("span", B, E(D(t)("callsheet.widgets.contact_count", e.count)), 1)]))), 128))]))]);
		};
	}
}), H = {
	class: "flex flex-col gap-3",
	"data-testid": "callsheet-recent-changes"
}, U = { class: "text-sm font-medium" }, W = {
	key: 4,
	class: "flex flex-col gap-2"
}, G = { class: "shrink-0 text-muted" }, K = /* @__PURE__ */ C({
	__name: "CallsheetRecentChanges",
	props: {
		data: {},
		settings: {}
	},
	setup(e) {
		let { t, locale: r } = k(), { data: l, status: u, forbidden: d } = A(), f = g(() => new Intl.DateTimeFormat(r.value, {
			dateStyle: "medium",
			timeStyle: "short"
		}));
		function p(e) {
			return e === null ? "" : f.value.format(new Date(e));
		}
		return (e, r) => {
			let f = c, m = s, g = o, v = i, C = a;
			return w(), y("div", H, [b("p", U, E(D(t)("callsheet.widgets.recent_changes")), 1), D(d) ? (w(), _(f, {
				key: 0,
				compact: ""
			})) : D(u) === "error" ? (w(), _(m, {
				key: 1,
				message: D(t)("atrium.widget.failed")
			}, null, 8, ["message"])) : D(l) === null ? (w(), _(g, {
				key: 2,
				class: "h-10"
			})) : D(l).recent_contacts.length === 0 ? (w(), _(v, {
				key: 3,
				icon: "i-lucide-contact",
				title: D(t)("callsheet.widgets.no_contacts"),
				size: "xs",
				variant: "naked",
				"data-testid": "callsheet-no-recent"
			}, null, 8, ["title"])) : (w(), y("ul", W, [(w(!0), y(h, null, T(D(l).recent_contacts, (e) => (w(), y("li", {
				key: e.id,
				class: "flex items-center justify-between gap-2 text-sm",
				"data-testid": "callsheet-recent-contact"
			}, [S(C, {
				to: D(n)(e.id),
				class: "truncate underline-offset-2 hover:underline"
			}, {
				default: O(() => [x(E(e.display_name || e.id), 1)]),
				_: 2
			}, 1032, ["to"]), b("span", G, E(p(e.updated_at)), 1)]))), 128))]))]);
		};
	}
});
// src/components/search.ts
async function q(e, { limit: r }) {
	let { client: i } = p("callsheet");
	return i ? d(await i.GET("/contacts", { params: { query: {
		q: e,
		per_page: r
	} } })).data.slice(0, r).map((e) => ({
		title: t(e),
		subtitle: e.organization?.trim() || e.kind,
		icon: e.kind === "organization" ? "i-lucide-building-2" : "i-lucide-user",
		group: null,
		link: {
			path: n(e.id),
			external: !1
		}
	})) : [];
}
var J = { callsheet: {
	retry: "Retry",
	save: "Save",
	cancel: "Cancel",
	forbidden: "You may not make this change.",
	kind: {
		person: "Person",
		organization: "Organization"
	},
	purpose: {
		shipping: "Shipping",
		billing: "Billing",
		home: "Home",
		work: "Work",
		mobile: "Mobile",
		fax: "Fax",
		sms: "SMS",
		main: "Main"
	},
	verification: {
		none: "Not verified",
		verified: "Verified",
		corrected: "Corrected",
		partial: "Partly verified",
		unverifiable: "Could not verify",
		error: "Verification failed"
	},
	attention: {
		badge: "Needs attention",
		validation_issues: "Validation issues",
		unverifiable: "Could not verify"
	},
	point_kind: {
		phone: "Phone",
		email: "Email",
		url: "Website",
		handle: "Handle"
	},
	fields: {
		kind: "Kind",
		full_name: "Full name",
		full_name_hint: "Built from the name parts when left blank",
		honorific_prefix: "Prefix",
		given_name: "Given name",
		additional_name: "Middle name",
		family_name: "Family name",
		honorific_suffix: "Suffix",
		nickname: "Nickname",
		organization: "Organization",
		organization_unit: "Department",
		job_title: "Job title",
		label: "Label"
	},
	contacts: {
		title: "Contacts",
		all: "All contacts",
		new: "New contact",
		search_label: "Search contacts",
		search: "Search",
		kind: "Kind",
		all_kinds: "All kinds",
		filter: "Filter",
		reset: "Reset",
		name: "Name",
		organization: "Organization",
		sharing: "Book",
		self: "You",
		shared: "Shared",
		none: "No contacts match.",
		load_failed: "The contacts could not be loaded."
	},
	new_contact: {
		title: "New contact",
		create: "Create contact",
		created_with_duplicates: "Contact created. These contacts look like it:",
		open: "Open the new contact"
	},
	contact: {
		heading: "Contact",
		edit: "Edit contact",
		delete: "Delete",
		delete_confirm: "Delete this contact, its addresses and contact points?",
		deleted: "Contact deleted.",
		updated: "Contact saved.",
		not_found: "This contact does not exist, or was deleted.",
		load_failed: "The contact could not be loaded.",
		shared_with: "Shared with",
		not_shared: "Not shared",
		updated_at: "Updated",
		id: "ID",
		addresses: "Addresses",
		add_address: "Add address",
		edit_address: "Open",
		no_addresses: "No addresses yet."
	},
	defaults: {
		badge: "Default for {purpose}",
		make: "Make default for {purpose}",
		clear: "Stop using as default for {purpose}",
		set: "Default {purpose} address set.",
		cleared: "Default {purpose} address cleared."
	},
	points: {
		title: "Phones, emails and links",
		none: "No contact points yet.",
		masked: "Masked",
		primary: "Primary",
		invalid: "Not a valid value",
		unverified: "Not verified",
		verified_by: "Verified by {source} on {date}",
		unknown_source: "unknown",
		remove: "Remove",
		remove_named: "Remove {value}",
		remove_confirm: "Remove {value}?",
		removed: "Contact point removed.",
		added: "Contact point added.",
		add: "Add",
		kind: "Kind",
		value: "Value",
		value_hint: {
			phone: "With the country code, e.g. +1 212 555 0100",
			email: "e.g. name{'@'}example.com",
			url: "e.g. https://example.com",
			handle: "e.g. {'@'}name"
		},
		service: "Service",
		label: "Label",
		purposes: "Purposes",
		make_primary: "Primary of its kind"
	},
	duplicates: {
		title: "Possible duplicates",
		none: "No contacts look like this one.",
		load_failed: "Possible duplicates could not be loaded.",
		score: "{score}% alike",
		merge: "Merge into this contact",
		merge_named: "Merge {name} into this contact",
		merge_confirm: "Merge {name} into this contact? Its addresses, contact points and defaults move here and it is deleted.",
		merged: "{name} merged into this contact.",
		reason: {
			name: "Same name",
			email: "Same email",
			phone: "Same phone",
			address: "Same address",
			organization: "Same organization"
		}
	},
	address_form: {
		required_note: "Fields marked * are required.",
		country: "Country",
		choose_country: "Choose a country",
		choose: "Choose…",
		format_failed: "This country's address format could not be loaded.",
		example: "e.g. {example}",
		label: "Label",
		purposes: "Purposes",
		residential: "Residential address",
		field: {
			address_line1: "Address line 1",
			address_line2: "Address line 2",
			address_line3: "Address line 3",
			organization: "Organization",
			recipient: "Recipient",
			dependent_locality: "District",
			locality: "City",
			administrative_area: "Region",
			postal_code: "Postal code",
			sorting_code: "Sorting code"
		}
	},
	address: {
		heading: "Address",
		new_heading: "New address",
		back_to_contact: "Back to the contact",
		add: "Add address",
		added: "Address added.",
		saved: "Address saved.",
		edit: "Edit address",
		delete: "Delete",
		delete_confirm: "Delete this address?",
		deleted: "Address deleted.",
		verify: "Verify",
		verified: "Verification finished.",
		verifier_off: "No address verifier is configured.",
		apply_suggestion: "Apply suggestion",
		suggestion_applied: "Suggested correction applied.",
		suggested: "Suggested correction",
		postal_label: "Postal label",
		issues_title: "This address was kept with validation issues",
		open_contact: "Open the contact",
		not_found: "This address does not exist, or was deleted.",
		load_failed: "The address could not be loaded."
	},
	addresses: {
		title: "Addresses",
		all: "All addresses",
		search_label: "Search addresses",
		search: "Search",
		purpose: "Purpose",
		all_purposes: "All purposes",
		address: "Address",
		contact: "Contact",
		open_contact: "Open contact",
		purposes: "Purposes",
		status: "Status",
		none: "No addresses match.",
		on_file: "On file elsewhere",
		load_failed: "The addresses could not be loaded.",
		country: "Country",
		read_only: "Read-only"
	},
	interchange: {
		title: "Import and export",
		export: "Export contacts",
		format: "Format",
		vcard: "vCard 4.0 (.vcf)",
		jcard: "jCard (JSON)",
		own_only: "Only my own contacts",
		download: "Download",
		exported: "Contacts exported.",
		import: "Import contacts",
		file: "vCard file",
		file_hint: "A .vcf file of up to 5 MB.",
		drop: "Choose or drop a .vcf file",
		upload: "Import",
		imported: "Import finished.",
		created: "Created",
		updated: "Updated",
		skipped: "Skipped",
		dropped: "Dropped properties",
		issue: "Card {card}, {path}: {code}",
		search: "Only contacts matching",
		search_hint: "Leave blank to export every contact you may view"
	},
	widgets: {
		contacts_by_scope: "Contacts by scope",
		recent_changes: "Recently changed contacts",
		needing_attention: "Addresses needing attention",
		attention_count: "Need attention",
		contact_count: "no contacts | 1 contact | {n} contacts",
		no_contacts: "No contacts yet.",
		not_shared: "Not shared"
	},
	search: { label: "Contacts" }
} }, Y = [
	{
		path: "/callsheet/addresses/:address",
		name: "callsheet-addresses-address",
		component: () => import("./chunks/_address_-CskvYTW2.js")
	},
	{
		path: "/callsheet/addresses",
		name: "callsheet-addresses",
		component: () => import("./chunks/addresses-Dtn9JoJ-.js")
	},
	{
		path: "/callsheet/contacts/new",
		name: "callsheet-contacts-new",
		component: () => import("./chunks/new-C57_M4Ys.js")
	},
	{
		path: "/callsheet/contacts/:contact/addresses/new",
		name: "callsheet-contacts-contact-addresses-new",
		component: () => import("./chunks/new-DNYH4D__.js")
	},
	{
		path: "/callsheet/contacts/:contact",
		name: "callsheet-contacts-contact",
		component: () => import("./chunks/_contact_-CM7j3VOR.js")
	},
	{
		path: "/callsheet/contacts",
		name: "callsheet-contacts",
		component: () => import("./chunks/contacts-QamiIb37.js")
	},
	{
		path: "/callsheet/interchange",
		name: "callsheet-interchange",
		component: () => import("./chunks/interchange-D7kYShFI.js")
	}
], X = {
	"callsheet.contacts": "callsheet-contacts",
	"callsheet.contact-new": "callsheet-contacts-new",
	"callsheet.contact": "callsheet-contacts-contact",
	"callsheet.address-new": "callsheet-contacts-contact-addresses-new",
	"callsheet.address": "callsheet-addresses-address",
	"callsheet.addresses": "callsheet-addresses",
	"callsheet.interchange": "callsheet-interchange"
}, Z = u({
	key: "callsheet",
	routes: Y,
	screens: X,
	widgets: {
		"callsheet.contacts-by-scope": V,
		"callsheet.recent-changes": K,
		"callsheet.addresses-needing-attention": F
	},
	searchSources: { callsheet: q },
	messages: { en: f(J) }
});
export { Z as default, X as screens };
