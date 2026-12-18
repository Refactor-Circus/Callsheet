import { n as e, r as t, t as n } from "./CallsheetContactFields-IMUiJT2J.js";
import { t as r } from "./CallsheetNotices-B6Fsc97L.js";
import { _ as i, s as a, u as o, v as s } from "./callsheet-Bk70gorK.js";
import { UButton as c, UCard as l, UDashboardNavbar as u, UDashboardPanel as d, UForm as f, ULink as p } from "@refactor-circus/atrium/ui";
import { AtriumIntegrationScreen as m, useHead as h } from "@refactor-circus/atrium";
import { Fragment as g, computed as _, createBlock as v, createElementBlock as y, createElementVNode as b, createTextVNode as x, createVNode as S, defineComponent as C, isRef as w, openBlock as T, ref as E, renderList as D, shallowRef as O, toDisplayString as k, unref as A, withCtx as j } from "vue";
import { useI18n as M } from "vue-i18n";
import { useRouter as N } from "vue-router";
// src/components/CallsheetNewContact.vue?vue&type=script&setup=true&lang.ts
var P = {
	class: "flex flex-col gap-4",
	"data-testid": "callsheet-new-contact-form"
}, F = {
	role: "status",
	class: "flex flex-col gap-3"
}, I = { class: "font-medium" }, L = { class: "flex flex-col gap-2" }, R = { class: "text-muted" }, z = { class: "flex gap-2" }, B = /* @__PURE__ */ C({
	__name: "CallsheetNewContact",
	setup(u) {
		let { t: d } = M(), m = N(), h = i(), C = s(), B = E(t()), V = O(null), H = _(() => V.value?.possible_duplicates ?? []);
		async function U() {
			if (!h) return;
			let t = { contact: null };
			await C.run(async () => {
				t.contact = o(await h.POST("/contacts", { body: e(B.value) })).data;
			}) && t.contact !== null && ((t.contact.possible_duplicates ?? []).length > 0 ? V.value = t.contact : await m.push(a(t.contact.id)));
		}
		return (e, t) => {
			let i = p, o = c, s = l, u = f;
			return T(), y("div", P, [S(r, {
				message: A(C).message.value,
				forbidden: A(C).forbidden.value
			}, null, 8, ["message", "forbidden"]), A(V) ? (T(), v(s, {
				key: 0,
				"data-testid": "callsheet-created"
			}, {
				default: j(() => [b("div", F, [
					b("p", I, k(A(d)("callsheet.new_contact.created_with_duplicates")), 1),
					b("ul", L, [(T(!0), y(g, null, D(A(H), (e) => (T(), y("li", {
						key: e.duplicate_id,
						class: "flex items-center justify-between gap-2 text-sm",
						"data-testid": "callsheet-possible-duplicate"
					}, [S(i, {
						to: A(a)(e.duplicate_id),
						class: "underline-offset-2 hover:underline"
					}, {
						default: j(() => [x(k(e.display_name), 1)]),
						_: 2
					}, 1032, ["to"]), b("span", R, k(A(d)("callsheet.duplicates.score", { score: Math.round(e.score * 100) })), 1)]))), 128))]),
					S(o, {
						to: A(a)(A(V).id),
						icon: "i-lucide-arrow-right",
						label: A(d)("callsheet.new_contact.open"),
						class: "self-start",
						"data-testid": "callsheet-open-created"
					}, null, 8, ["to", "label"])
				])]),
				_: 1
			})) : (T(), v(u, {
				key: 1,
				state: A(B),
				class: "flex flex-col gap-4",
				"data-testid": "callsheet-contact-form",
				onSubmit: U
			}, {
				default: j(() => [S(n, {
					modelValue: A(B),
					"onUpdate:modelValue": t[0] ||= (e) => w(B) ? B.value = e : null,
					error: A(C).error
				}, null, 8, ["modelValue", "error"]), b("div", z, [S(o, {
					type: "submit",
					icon: "i-lucide-check",
					label: A(d)("callsheet.new_contact.create"),
					loading: A(C).busy.value,
					"data-testid": "callsheet-create-contact"
				}, null, 8, ["label", "loading"]), S(o, {
					to: "/callsheet/contacts",
					color: "neutral",
					variant: "ghost",
					label: A(d)("callsheet.cancel")
				}, null, 8, ["label"])])]),
				_: 1
			}, 8, ["state"]))]);
		};
	}
}), V = /* @__PURE__ */ C({
	__name: "new",
	setup(e) {
		let { t } = M();
		return h({ title: () => t("callsheet.new_contact.title") }), (e, n) => {
			let r = c, i = u, a = m, o = d;
			return T(), v(o, null, {
				header: j(() => [S(i, { title: A(t)("callsheet.new_contact.title") }, {
					leading: j(() => [S(r, {
						to: "/callsheet/contacts",
						color: "neutral",
						variant: "ghost",
						icon: "i-lucide-arrow-left",
						"aria-label": A(t)("callsheet.contacts.all")
					}, null, 8, ["aria-label"])]),
					_: 1
				}, 8, ["title"])]),
				body: j(() => [S(a, { "screen-key": "callsheet.contact-new" }, {
					default: j(() => [S(B)]),
					_: 1
				})]),
				_: 1
			});
		};
	}
});
export { V as default };
