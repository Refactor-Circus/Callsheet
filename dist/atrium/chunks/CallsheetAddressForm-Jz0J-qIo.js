import { _ as e, o as t, t as n, u as r } from "./callsheet-Bk70gorK.js";
import { UAlert as i, UButton as a, UCheckbox as o, UCheckboxGroup as s, UForm as c, UFormField as l, UInput as u, USelect as ee, USkeleton as d } from "@refactor-circus/atrium/ui";
import { Fragment as f, computed as p, createBlock as m, createCommentVNode as h, createElementBlock as g, createElementVNode as _, createVNode as v, defineComponent as y, normalizeClass as b, openBlock as x, reactive as S, ref as C, renderList as te, renderSlot as w, shallowRef as T, toDisplayString as E, unref as D, watch as O, withCtx as k } from "vue";
import { useI18n as A } from "vue-i18n";
// src/components/addressForm.ts
function j(e = null, t = "") {
	let r = {};
	for (let t of n) r[t] = e?.[t] ?? "";
	return {
		country_code: e?.country_code ?? t,
		fields: r,
		purposes: [...e?.purposes ?? []],
		label: e?.label ?? "",
		is_residential: e?.is_residential ?? !1
	};
}
function M(e) {
	let t = new Set(n);
	return (e?.used_fields ?? []).filter((e) => t.has(e));
}
function N(e, t, n) {
	let r = e?.labels ?? {}, i = typeof r[t] == "string" && r[t] !== "" ? r[t] : n;
	return i.charAt(0).toUpperCase() + i.slice(1);
}
function P(e, t, n) {
	let r = e?.subdivision_fields ?? [], i = r.indexOf(n);
	if (e === null || i === -1) return [];
	let a = e.subdivisions;
	for (let e of r.slice(0, i)) a = a.find((n) => n.code === t.fields[e])?.children ?? [];
	return a;
}
function F(e, r) {
	let i = {
		country_code: r.country_code,
		purposes: r.purposes,
		label: t(r.label),
		is_residential: r.is_residential
	};
	for (let a of n) i[a] = e !== null && !e.used_fields.includes(a) ? null : t(r.fields[a]);
	return i;
}
// src/components/CallsheetAddressForm.vue?vue&type=script&setup=true&lang.ts
var I = {
	class: "text-sm text-muted",
	"data-testid": "callsheet-required-note"
}, L = {
	key: 2,
	class: "grid gap-3 sm:grid-cols-2",
	"data-testid": "callsheet-address-fields"
}, R = { class: "grid gap-3 sm:grid-cols-2" }, z = { class: "flex gap-2" }, B = /* @__PURE__ */ y({
	__name: "CallsheetAddressForm",
	props: {
		address: {},
		purposes: {},
		busy: { type: Boolean },
		submitLabel: {},
		error: { type: Function }
	},
	emits: ["submit"],
	setup(t, { emit: n }) {
		let y = t, B = n, { t: V } = A(), H = e(), U = S(j(y.address ?? null)), W = T([]), G = T(null), K = C(!1), q = C(!1), J = p(() => W.value.map((e) => ({
			value: e.code,
			label: e.name
		}))), Y = p(() => M(G.value)), X = p(() => new Set(G.value?.required_fields ?? [])), Z = p(() => [.../* @__PURE__ */ new Set([...y.purposes, ...U.purposes])].map((e) => ({
			value: e,
			label: V(`callsheet.purpose.${e}`, e)
		})));
		async function ne() {
			if (H) try {
				W.value = r(await H.GET("/countries")).data;
			} catch {}
		}
		async function Q(e) {
			if (G.value = null, q.value = !1, H && e !== "") {
				K.value = !0;
				try {
					G.value = r(await H.GET("/countries/{code}", { params: { path: { code: e } } })).data;
				} catch {
					q.value = !0;
				} finally {
					K.value = !1;
				}
			}
		}
		function $(e) {
			return P(G.value, U, e).map((e) => ({
				value: e.code,
				label: e.name
			}));
		}
		function re() {
			B("submit", F(G.value, U));
		}
		return O(() => U.country_code, (e) => void Q(e)), Promise.all([ne(), Q(U.country_code)]), (e, n) => {
			let r = ee, p = l, y = d, S = i, C = u, T = s, O = o, A = a, j = c;
			return x(), m(j, {
				state: D(U),
				class: "flex flex-col gap-4",
				"data-testid": "callsheet-address-form",
				onSubmit: re
			}, {
				default: k(() => [
					_("p", I, E(D(V)("callsheet.address_form.required_note")), 1),
					v(p, {
						label: D(V)("callsheet.address_form.country"),
						name: "country_code",
						required: "",
						error: t.error("country_code")
					}, {
						default: k(() => [v(r, {
							modelValue: D(U).country_code,
							"onUpdate:modelValue": n[0] ||= (e) => D(U).country_code = e,
							items: D(J),
							placeholder: D(V)("callsheet.address_form.choose_country"),
							class: "w-full sm:w-80",
							"data-testid": "callsheet-address-country"
						}, null, 8, [
							"modelValue",
							"items",
							"placeholder"
						])]),
						_: 1
					}, 8, ["label", "error"]),
					D(K) ? (x(), m(y, {
						key: 0,
						class: "h-32"
					})) : D(q) ? (x(), m(S, {
						key: 1,
						color: "error",
						variant: "subtle",
						icon: "i-lucide-circle-alert",
						title: D(V)("callsheet.address_form.format_failed"),
						"data-testid": "callsheet-format-failed"
					}, null, 8, ["title"])) : D(G) ? (x(), g("div", L, [(x(!0), g(f, null, te(D(Y), (e) => (x(), m(p, {
						key: e,
						label: D(N)(D(G), e, D(V)(`callsheet.address_form.field.${e}`)),
						name: e,
						required: D(X).has(e),
						hint: e === "postal_code" && D(G).postal_code_example ? D(V)("callsheet.address_form.example", { example: D(G).postal_code_example }) : void 0,
						error: t.error(e),
						class: b(e.startsWith("address_line") ? "sm:col-span-2" : ""),
						"data-field": e,
						"data-testid": "callsheet-address-field"
					}, {
						default: k(() => [$(e).length > 0 ? (x(), m(r, {
							key: 0,
							modelValue: D(U).fields[e],
							"onUpdate:modelValue": (t) => D(U).fields[e] = t,
							items: $(e),
							placeholder: D(V)("callsheet.address_form.choose"),
							required: D(X).has(e),
							class: "w-full",
							"data-testid": `callsheet-address-${e}`
						}, null, 8, [
							"modelValue",
							"onUpdate:modelValue",
							"items",
							"placeholder",
							"required",
							"data-testid"
						])) : (x(), m(C, {
							key: 1,
							modelValue: D(U).fields[e],
							"onUpdate:modelValue": (t) => D(U).fields[e] = t,
							required: D(X).has(e),
							autocomplete: e.startsWith("address_line") ? `address-line${e.slice(-1)}` : e === "postal_code" ? "postal-code" : "off",
							class: "w-full",
							"data-testid": `callsheet-address-${e}`
						}, null, 8, [
							"modelValue",
							"onUpdate:modelValue",
							"required",
							"autocomplete",
							"data-testid"
						]))]),
						_: 2
					}, 1032, [
						"label",
						"name",
						"required",
						"hint",
						"error",
						"class",
						"data-field"
					]))), 128))])) : h("", !0),
					_("div", R, [
						v(p, {
							label: D(V)("callsheet.address_form.label"),
							name: "label",
							error: t.error("label")
						}, {
							default: k(() => [v(C, {
								modelValue: D(U).label,
								"onUpdate:modelValue": n[1] ||= (e) => D(U).label = e,
								class: "w-full",
								"data-testid": "callsheet-address-label-input"
							}, null, 8, ["modelValue"])]),
							_: 1
						}, 8, ["label", "error"]),
						v(p, {
							label: D(V)("callsheet.address_form.purposes"),
							name: "purposes",
							error: t.error("purposes")
						}, {
							default: k(() => [v(T, {
								modelValue: D(U).purposes,
								"onUpdate:modelValue": n[2] ||= (e) => D(U).purposes = e,
								items: D(Z),
								orientation: "horizontal",
								"data-testid": "callsheet-address-purposes"
							}, null, 8, ["modelValue", "items"])]),
							_: 1
						}, 8, ["label", "error"]),
						v(O, {
							modelValue: D(U).is_residential,
							"onUpdate:modelValue": n[3] ||= (e) => D(U).is_residential = e,
							label: D(V)("callsheet.address_form.residential"),
							"data-testid": "callsheet-address-residential"
						}, null, 8, ["modelValue", "label"])
					]),
					_("div", z, [v(A, {
						type: "submit",
						icon: "i-lucide-check",
						label: t.submitLabel,
						loading: t.busy,
						disabled: D(U).country_code === "",
						"data-testid": "callsheet-address-submit"
					}, null, 8, [
						"label",
						"loading",
						"disabled"
					]), w(e.$slots, "actions")])
				]),
				_: 3
			}, 8, ["state"]);
		};
	}
});
export { B as t };
