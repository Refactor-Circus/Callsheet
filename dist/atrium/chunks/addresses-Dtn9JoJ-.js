import { t as e } from "./CallsheetVerificationBadge-Bi3l1frN.js";
import { _ as t, a as n, f as r, m as i, n as a, s as o, u as s } from "./callsheet-Bk70gorK.js";
import { UBadge as c, UButton as ee, UCard as te, UDashboardNavbar as l, UDashboardPanel as u, UEmpty as ne, UForm as d, UFormField as re, UInput as ie, ULink as f, UPagination as ae, USkeleton as oe, UTable as se } from "@refactor-circus/atrium/ui";
import { AtriumIntegrationScreen as p, AtriumNoAccess as m, AtriumSelect as ce, AtriumState as le, atriumStatus as h, useAtriumScreen as g, useHead as _ } from "@refactor-circus/atrium";
import { Fragment as v, computed as y, createBlock as b, createCommentVNode as x, createElementBlock as S, createElementVNode as C, createTextVNode as w, createVNode as T, defineComponent as E, openBlock as D, reactive as O, ref as k, renderList as A, shallowRef as j, toDisplayString as M, unref as N, withCtx as P } from "vue";
import { useI18n as F } from "vue-i18n";
import { useRoute as I, useRouter as L } from "vue-router";
// src/components/CallsheetAddresses.vue?vue&type=script&setup=true&lang.ts
var R = {
	class: "flex flex-col gap-4",
	"data-testid": "callsheet-addresses"
}, z = { class: "mt-field-label flex gap-2" }, B = { class: "flex flex-wrap gap-1" }, V = { class: "flex flex-wrap gap-1" }, H = { class: "flex items-center gap-2" }, U = { class: "font-medium" }, ue = { class: "flex flex-col gap-2 text-sm" }, de = { class: "flex min-w-0 flex-col" }, fe = { class: "text-muted" }, W = /* @__PURE__ */ E({
	__name: "CallsheetAddresses",
	props: { purposes: {} },
	setup(i) {
		let a = i, { t: l } = F(), u = I(), p = L(), g = t();
		function _(e) {
			let t = u.query[e];
			return typeof t == "string" ? t : "";
		}
		let E = O({
			q: _("q"),
			purpose: _("purpose")
		}), W = k({ ...E }), G = k(1), K = j([]), q = k(0), J = j([]), Y = k(!1), X = k(!1), Z = k(!1), pe = y(() => a.purposes.map((e) => ({
			value: e,
			label: l(`callsheet.purpose.${e}`, e)
		}))), me = y(() => [
			{
				id: "address",
				header: l("callsheet.addresses.address")
			},
			{
				id: "country",
				header: l("callsheet.addresses.country")
			},
			{
				id: "contact",
				header: l("callsheet.addresses.contact")
			},
			{
				id: "purposes",
				header: l("callsheet.addresses.purposes")
			},
			{
				id: "status",
				header: l("callsheet.addresses.status")
			}
		]);
		function he() {
			let e = { per_page: 25 };
			return W.value.q.trim() !== "" && (e.q = W.value.q.trim()), W.value.purpose !== "" && (e.purpose = W.value.purpose), G.value > 1 && (e.page = G.value), e;
		}
		async function Q() {
			if (!g) Y.value = !0;
			else try {
				let e = s(await g.GET("/addresses", { params: { query: he() } }));
				K.value = e.data, q.value = e.meta.total, J.value = e.meta.on_file ?? [], X.value = !1, Z.value = !1;
			} catch (e) {
				let t = h(e);
				Z.value = t === 403, X.value = t !== 403, K.value = [];
			} finally {
				Y.value = !0;
			}
		}
		async function $() {
			W.value = { ...E }, G.value = 1;
			let e = Object.fromEntries(Object.entries(u.query).filter(([e]) => e !== "q" && e !== "purpose")), t = Object.fromEntries(["q", "purpose"].filter((e) => W.value[e] !== "").map((e) => [e, W.value[e]]));
			await p.replace({ query: {
				...e,
				...t
			} }), await Q();
		}
		async function ge() {
			Object.assign(E, {
				q: "",
				purpose: ""
			}), await $();
		}
		async function _e(e) {
			G.value = e, await Q();
		}
		return Q(), (t, i) => {
			let a = m, s = ie, u = re, p = ce, h = ee, g = d, _ = oe, y = le, O = ne, k = f, j = c, F = se, I = ae, L = te;
			return D(), S("div", R, [N(Z) ? (D(), b(a, { key: 0 })) : (D(), S(v, { key: 1 }, [T(g, {
				state: N(E),
				role: "search",
				"aria-label": N(l)("callsheet.addresses.search_label"),
				class: "grid items-start gap-3 sm:grid-cols-3",
				"data-testid": "callsheet-filters",
				onSubmit: $
			}, {
				default: P(() => [
					T(u, {
						label: N(l)("callsheet.addresses.search"),
						name: "q"
					}, {
						default: P(() => [T(s, {
							modelValue: N(E).q,
							"onUpdate:modelValue": i[0] ||= (e) => N(E).q = e,
							type: "search",
							class: "w-full",
							"data-testid": "callsheet-filter-q"
						}, null, 8, ["modelValue"])]),
						_: 1
					}, 8, ["label"]),
					T(u, {
						label: N(l)("callsheet.addresses.purpose"),
						name: "purpose"
					}, {
						default: P(() => [T(p, {
							modelValue: N(E).purpose,
							"onUpdate:modelValue": i[1] ||= (e) => N(E).purpose = e,
							items: N(pe),
							blank: N(l)("callsheet.addresses.all_purposes"),
							class: "w-full",
							"data-testid": "callsheet-filter-purpose"
						}, null, 8, [
							"modelValue",
							"items",
							"blank"
						])]),
						_: 1
					}, 8, ["label"]),
					C("div", z, [T(h, {
						type: "submit",
						variant: "outline",
						icon: "i-lucide-search",
						label: N(l)("callsheet.contacts.filter"),
						"data-testid": "callsheet-filter"
					}, null, 8, ["label"]), T(h, {
						color: "neutral",
						variant: "ghost",
						icon: "i-lucide-x",
						label: N(l)("callsheet.contacts.reset"),
						"data-testid": "callsheet-reset",
						onClick: ge
					}, null, 8, ["label"])])
				]),
				_: 1
			}, 8, ["state", "aria-label"]), N(Y) ? N(X) ? (D(), b(y, {
				key: 1,
				kind: "error",
				title: N(l)("callsheet.addresses.load_failed"),
				"data-testid": "callsheet-load-error"
			}, {
				default: P(() => [T(h, {
					size: "sm",
					variant: "outline",
					icon: "i-lucide-refresh-cw",
					label: N(l)("callsheet.retry"),
					"data-testid": "callsheet-retry",
					onClick: i[2] ||= (e) => Q()
				}, null, 8, ["label"])]),
				_: 1
			}, 8, ["title"])) : (D(), S(v, { key: 2 }, [
				T(F, {
					data: N(K),
					columns: N(me),
					caption: N(l)("callsheet.addresses.title"),
					class: "rounded-md border border-default",
					"data-testid": "callsheet-addresses-table"
				}, {
					empty: P(() => [T(O, {
						icon: "i-lucide-map-pin",
						title: N(l)("callsheet.addresses.none"),
						variant: "naked",
						"data-testid": "callsheet-no-addresses"
					}, null, 8, ["title"])]),
					"address-cell": P(({ row: e }) => [T(k, {
						to: N(n)(e.original.id),
						class: "underline-offset-2 hover:underline",
						"data-testid": "callsheet-address-link"
					}, {
						default: P(() => [w(M(e.original.formatted.single_line), 1)]),
						_: 2
					}, 1032, ["to"])]),
					"country-cell": P(({ row: e }) => [w(M(e.original.country_code), 1)]),
					"contact-cell": P(({ row: e }) => [T(k, {
						to: N(o)(e.original.contact_id),
						class: "underline-offset-2 hover:underline"
					}, {
						default: P(() => [w(M(N(l)("callsheet.addresses.open_contact")), 1)]),
						_: 1
					}, 8, ["to"])]),
					"purposes-cell": P(({ row: e }) => [C("span", B, [(D(!0), S(v, null, A(e.original.purposes, (e) => (D(), b(j, {
						key: e,
						color: "neutral",
						variant: "outline",
						label: N(l)(`callsheet.purpose.${e}`, e)
					}, null, 8, ["label"]))), 128))])]),
					"status-cell": P(({ row: t }) => [C("span", V, [T(e, { status: t.original.verification.status }, null, 8, ["status"]), N(r)(t.original) ? (D(), b(j, {
						key: 0,
						color: "warning",
						variant: "subtle",
						icon: "i-lucide-triangle-alert",
						label: N(l)("callsheet.attention.badge"),
						"data-testid": "callsheet-attention-badge"
					}, null, 8, ["label"])) : x("", !0)])]),
					_: 1
				}, 8, [
					"data",
					"columns",
					"caption"
				]),
				N(q) > N(25) ? (D(), b(I, {
					key: 0,
					page: N(G),
					total: N(q),
					"items-per-page": N(25),
					class: "self-end",
					"data-testid": "callsheet-pagination",
					"onUpdate:page": _e
				}, null, 8, [
					"page",
					"total",
					"items-per-page"
				])) : x("", !0),
				N(J).length > 0 ? (D(), b(L, {
					key: 1,
					"data-testid": "callsheet-on-file"
				}, {
					header: P(() => [C("div", H, [C("h2", U, M(N(l)("callsheet.addresses.on_file")), 1), T(j, {
						color: "neutral",
						variant: "outline",
						icon: "i-lucide-lock",
						label: N(l)("callsheet.addresses.read_only")
					}, null, 8, ["label"])])]),
					default: P(() => [C("ul", ue, [(D(!0), S(v, null, A(N(J), (e, t) => (D(), S("li", {
						key: `${e.source}:${e.source_address_id ?? t}`,
						class: "flex flex-wrap items-center justify-between gap-2",
						"data-testid": "callsheet-on-file-address"
					}, [C("span", de, [C("span", null, M(e.formatted.single_line), 1), C("span", fe, M([e.contact_name, e.source].filter(Boolean).join(" · ")), 1)]), T(j, {
						color: "neutral",
						variant: "outline",
						label: N(l)(`callsheet.purpose.${e.purpose}`, e.purpose)
					}, null, 8, ["label"])]))), 128))])]),
					_: 1
				})) : x("", !0)
			], 64)) : (D(), b(_, {
				key: 0,
				class: "h-32"
			}))], 64))]);
		};
	}
}), G = /* @__PURE__ */ E({
	__name: "index",
	setup(e) {
		let { t } = F(), { data: n } = g("callsheet.addresses"), r = y(() => i(n.value?.data.options, "address_purposes", a));
		return _({ title: () => t("callsheet.addresses.title") }), (e, n) => {
			let i = l, a = p, o = u;
			return D(), b(o, null, {
				header: P(() => [T(i, { title: N(t)("callsheet.addresses.title") }, null, 8, ["title"])]),
				body: P(() => [T(a, { "screen-key": "callsheet.addresses" }, {
					default: P(() => [T(W, { purposes: N(r) }, null, 8, ["purposes"])]),
					_: 1
				})]),
				_: 1
			});
		};
	}
});
export { G as default };
