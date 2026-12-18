import { _ as e, l as t, s as n, u as r } from "./callsheet-Bk70gorK.js";
import { UBadge as i, UButton as a, UDashboardNavbar as o, UDashboardPanel as s, UEmpty as c, UForm as l, UFormField as u, UInput as d, ULink as f, UPagination as p, USkeleton as m, UTable as h } from "@refactor-circus/atrium/ui";
import { AtriumIntegrationScreen as g, AtriumNoAccess as _, AtriumSelect as ee, AtriumState as te, atriumStatus as v, useHead as y } from "@refactor-circus/atrium";
import { Fragment as b, computed as x, createBlock as S, createCommentVNode as C, createElementBlock as w, createElementVNode as T, createTextVNode as E, createVNode as D, defineComponent as O, normalizeClass as k, openBlock as A, reactive as j, ref as M, shallowRef as N, toDisplayString as P, unref as F, withCtx as I } from "vue";
import { useI18n as L } from "vue-i18n";
import { useRoute as R, useRouter as z } from "vue-router";
// src/components/CallsheetContacts.vue?vue&type=script&setup=true&lang.ts
var ne = {
	class: "flex flex-col gap-4",
	"data-testid": "callsheet-contacts"
}, B = { class: "mt-field-label flex gap-2" }, V = { class: "flex flex-wrap gap-1" }, H = /* @__PURE__ */ O({
	__name: "CallsheetContacts",
	setup(o) {
		let { t: s } = L(), g = R(), y = z(), O = e();
		function H(e) {
			let t = g.query[e];
			return typeof t == "string" ? t : "";
		}
		let U = j({
			q: H("q"),
			kind: H("kind")
		}), W = M({ ...U }), G = M(1), K = N([]), q = M(0), J = M(!1), Y = M(!1), X = M(!1), Z = x(() => [{
			value: "person",
			label: s("callsheet.kind.person")
		}, {
			value: "organization",
			label: s("callsheet.kind.organization")
		}]), re = x(() => [
			{
				id: "name",
				header: s("callsheet.contacts.name")
			},
			{
				id: "kind",
				header: s("callsheet.contacts.kind")
			},
			{
				id: "organization",
				header: s("callsheet.contacts.organization")
			},
			{
				id: "sharing",
				header: s("callsheet.contacts.sharing")
			}
		]);
		function ie() {
			let e = { per_page: 25 };
			return W.value.q.trim() !== "" && (e.q = W.value.q.trim()), (W.value.kind === "person" || W.value.kind === "organization") && (e.kind = W.value.kind), G.value > 1 && (e.page = G.value), e;
		}
		async function Q() {
			if (!O) J.value = !0;
			else try {
				let e = r(await O.GET("/contacts", { params: { query: ie() } }));
				K.value = e.data, q.value = e.meta.total, Y.value = !1, X.value = !1;
			} catch (e) {
				let t = v(e);
				X.value = t === 403, Y.value = t !== 403, K.value = [];
			} finally {
				J.value = !0;
			}
		}
		async function $() {
			W.value = { ...U }, G.value = 1;
			let e = Object.fromEntries(Object.entries(g.query).filter(([e]) => e !== "q" && e !== "kind")), t = Object.fromEntries(["q", "kind"].filter((e) => W.value[e] !== "").map((e) => [e, W.value[e]]));
			await y.replace({ query: {
				...e,
				...t
			} }), await Q();
		}
		async function ae() {
			Object.assign(U, {
				q: "",
				kind: ""
			}), await $();
		}
		async function oe(e) {
			G.value = e, await Q();
		}
		return Q(), (e, r) => {
			let o = _, g = d, v = u, y = ee, x = a, O = l, j = m, M = te, N = c, L = f, R = i, z = h, H = p;
			return A(), w("div", ne, [F(X) ? (A(), S(o, { key: 0 })) : (A(), w(b, { key: 1 }, [D(O, {
				state: F(U),
				role: "search",
				"aria-label": F(s)("callsheet.contacts.search_label"),
				class: "grid items-start gap-3 sm:grid-cols-3",
				"data-testid": "callsheet-filters",
				onSubmit: $
			}, {
				default: I(() => [
					D(v, {
						label: F(s)("callsheet.contacts.search"),
						name: "q"
					}, {
						default: I(() => [D(g, {
							modelValue: F(U).q,
							"onUpdate:modelValue": r[0] ||= (e) => F(U).q = e,
							type: "search",
							class: "w-full",
							"data-testid": "callsheet-filter-q"
						}, null, 8, ["modelValue"])]),
						_: 1
					}, 8, ["label"]),
					D(v, {
						label: F(s)("callsheet.contacts.kind"),
						name: "kind"
					}, {
						default: I(() => [D(y, {
							modelValue: F(U).kind,
							"onUpdate:modelValue": r[1] ||= (e) => F(U).kind = e,
							items: F(Z),
							blank: F(s)("callsheet.contacts.all_kinds"),
							class: "w-full",
							"data-testid": "callsheet-filter-kind"
						}, null, 8, [
							"modelValue",
							"items",
							"blank"
						])]),
						_: 1
					}, 8, ["label"]),
					T("div", B, [D(x, {
						type: "submit",
						variant: "outline",
						icon: "i-lucide-search",
						label: F(s)("callsheet.contacts.filter"),
						"data-testid": "callsheet-filter"
					}, null, 8, ["label"]), D(x, {
						color: "neutral",
						variant: "ghost",
						icon: "i-lucide-x",
						label: F(s)("callsheet.contacts.reset"),
						"data-testid": "callsheet-reset",
						onClick: ae
					}, null, 8, ["label"])])
				]),
				_: 1
			}, 8, ["state", "aria-label"]), F(J) ? F(Y) ? (A(), S(M, {
				key: 1,
				kind: "error",
				title: F(s)("callsheet.contacts.load_failed"),
				"data-testid": "callsheet-load-error"
			}, {
				default: I(() => [D(x, {
					size: "sm",
					variant: "outline",
					icon: "i-lucide-refresh-cw",
					label: F(s)("callsheet.retry"),
					"data-testid": "callsheet-retry",
					onClick: r[2] ||= (e) => Q()
				}, null, 8, ["label"])]),
				_: 1
			}, 8, ["title"])) : (A(), w(b, { key: 2 }, [D(z, {
				data: F(K),
				columns: F(re),
				caption: F(s)("callsheet.contacts.title"),
				class: "rounded-md border border-default",
				"data-testid": "callsheet-contacts-table"
			}, {
				empty: I(() => [D(N, {
					icon: "i-lucide-contact",
					title: F(s)("callsheet.contacts.none"),
					variant: "naked",
					"data-testid": "callsheet-no-contacts"
				}, null, 8, ["title"])]),
				"name-cell": I(({ row: e }) => [D(L, {
					to: F(n)(e.original.id),
					class: "font-medium underline-offset-2 hover:underline",
					"data-testid": "callsheet-contact-link"
				}, {
					default: I(() => [E(P(F(t)(e.original)), 1)]),
					_: 2
				}, 1032, ["to"])]),
				"kind-cell": I(({ row: e }) => [E(P(F(s)(`callsheet.kind.${e.original.kind}`)), 1)]),
				"organization-cell": I(({ row: e }) => [T("span", { class: k(e.original.organization ? "" : "text-muted") }, P(e.original.organization ?? "—"), 3)]),
				"sharing-cell": I(({ row: e }) => [T("span", V, [e.original.is_self ? (A(), S(R, {
					key: 0,
					color: "primary",
					variant: "subtle",
					label: F(s)("callsheet.contacts.self"),
					"data-testid": "callsheet-self-badge"
				}, null, 8, ["label"])) : C("", !0), e.original.is_shared ? (A(), S(R, {
					key: 1,
					color: "info",
					variant: "subtle",
					label: F(s)("callsheet.contacts.shared"),
					"data-testid": "callsheet-shared-badge"
				}, null, 8, ["label"])) : C("", !0)])]),
				_: 1
			}, 8, [
				"data",
				"columns",
				"caption"
			]), F(q) > F(25) ? (A(), S(H, {
				key: 0,
				page: F(G),
				total: F(q),
				"items-per-page": F(25),
				class: "self-end",
				"data-testid": "callsheet-pagination",
				"onUpdate:page": oe
			}, null, 8, [
				"page",
				"total",
				"items-per-page"
			])) : C("", !0)], 64)) : (A(), S(j, {
				key: 0,
				class: "h-32"
			}))], 64))]);
		};
	}
}), U = /* @__PURE__ */ O({
	__name: "index",
	setup(e) {
		let { t } = L();
		return y({ title: () => t("callsheet.contacts.title") }), (e, n) => {
			let r = a, i = o, c = g, l = s;
			return A(), S(l, null, {
				header: I(() => [D(i, { title: F(t)("callsheet.contacts.title") }, {
					right: I(() => [D(r, {
						to: "/callsheet/interchange",
						color: "neutral",
						variant: "outline",
						icon: "i-lucide-arrow-down-up",
						label: F(t)("callsheet.interchange.title"),
						"data-testid": "callsheet-interchange-link"
					}, null, 8, ["label"]), D(r, {
						to: "/callsheet/contacts/new",
						icon: "i-lucide-plus",
						label: F(t)("callsheet.contacts.new"),
						"data-testid": "callsheet-new-contact"
					}, null, 8, ["label"])]),
					_: 1
				}, 8, ["title"])]),
				body: I(() => [D(c, { "screen-key": "callsheet.contacts" }, {
					default: I(() => [D(H)]),
					_: 1
				})]),
				_: 1
			});
		};
	}
});
export { U as default };
