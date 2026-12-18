import { o as e } from "./callsheet-Bk70gorK.js";
import { UFormField as t, UInput as n, USelect as r } from "@refactor-circus/atrium/ui";
import { Fragment as i, computed as a, createBlock as o, createElementBlock as s, createVNode as c, defineComponent as l, mergeModels as u, openBlock as d, renderList as f, unref as p, useModel as m, withCtx as h } from "vue";
import { useI18n as g } from "vue-i18n";
// src/components/contactFields.ts
var _ = [
	"full_name",
	"honorific_prefix",
	"given_name",
	"additional_name",
	"family_name",
	"honorific_suffix",
	"nickname",
	"organization",
	"organization_unit",
	"job_title",
	"label"
];
function v(e = null) {
	let t = { kind: e?.kind ?? "person" };
	for (let n of _) t[n] = e?.[n] ?? "";
	return t;
}
function y(t) {
	let n = { kind: t.kind };
	for (let r of _) n[r] = e(t[r]);
	return n;
}
// src/components/CallsheetContactFields.vue?vue&type=script&setup=true&lang.ts
var b = {
	class: "grid gap-3 sm:grid-cols-2",
	"data-testid": "callsheet-contact-fields"
}, x = /* @__PURE__ */ l({
	__name: "CallsheetContactFields",
	props: /*@__PURE__*/ u({ error: { type: Function } }, {
		modelValue: { required: !0 },
		modelModifiers: {}
	}),
	emits: ["update:modelValue"],
	setup(e) {
		let l = m(e, "modelValue"), { t: u } = g(), v = a(() => [{
			value: "person",
			label: u("callsheet.kind.person")
		}, {
			value: "organization",
			label: u("callsheet.kind.organization")
		}]);
		return (a, m) => {
			let g = r, y = t, x = n;
			return d(), s("div", b, [c(y, {
				label: p(u)("callsheet.fields.kind"),
				name: "kind",
				error: e.error("kind")
			}, {
				default: h(() => [c(g, {
					modelValue: l.value.kind,
					"onUpdate:modelValue": m[0] ||= (e) => l.value.kind = e,
					items: p(v),
					class: "w-full",
					"data-testid": "callsheet-field-kind"
				}, null, 8, ["modelValue", "items"])]),
				_: 1
			}, 8, ["label", "error"]), (d(!0), s(i, null, f(p(_), (t) => (d(), o(y, {
				key: t,
				label: p(u)(`callsheet.fields.${t}`),
				hint: t === "full_name" ? p(u)("callsheet.fields.full_name_hint") : void 0,
				name: t,
				error: e.error(t)
			}, {
				default: h(() => [c(x, {
					modelValue: l.value[t],
					"onUpdate:modelValue": (e) => l.value[t] = e,
					class: "w-full",
					autocomplete: t === "organization" ? "organization" : "off",
					"data-testid": `callsheet-field-${t}`
				}, null, 8, [
					"modelValue",
					"onUpdate:modelValue",
					"autocomplete",
					"data-testid"
				])]),
				_: 2
			}, 1032, [
				"label",
				"hint",
				"name",
				"error"
			]))), 128))]);
		};
	}
});
export { y as n, v as r, x as t };
