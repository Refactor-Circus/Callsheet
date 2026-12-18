import { t as e } from "./CallsheetNotices-B6Fsc97L.js";
import { _ as t, d as n, u as r, v as i } from "./callsheet-Bk70gorK.js";
import { UButton as a, UCard as o, UCheckbox as s, UDashboardNavbar as c, UDashboardPanel as l, UFileUpload as u, UForm as d, UFormField as f, UInput as p, URadioGroup as m } from "@refactor-circus/atrium/ui";
import { AtriumIntegrationScreen as h, AtriumStat as g, useHead as _ } from "@refactor-circus/atrium";
import { Fragment as v, computed as y, createBlock as b, createCommentVNode as x, createElementBlock as S, createElementVNode as C, createVNode as w, defineComponent as T, isRef as E, openBlock as D, reactive as O, ref as k, renderList as A, shallowRef as j, toDisplayString as M, unref as N, withCtx as P } from "vue";
import { useI18n as F } from "vue-i18n";
// src/components/CallsheetInterchange.vue?vue&type=script&setup=true&lang.ts
var I = {
	class: "grid gap-5 lg:grid-cols-2",
	"data-testid": "callsheet-interchange"
}, L = { class: "font-medium" }, R = { class: "font-medium" }, z = { class: "text-sm text-muted" }, B = {
	role: "status",
	"aria-live": "polite",
	class: "mt-4",
	"data-testid": "callsheet-import-region"
}, V = {
	key: 0,
	class: "flex flex-col gap-3",
	"data-testid": "callsheet-import-result"
}, H = { class: "font-medium" }, U = { class: "grid grid-cols-2 gap-3 sm:grid-cols-4" }, W = {
	key: 0,
	class: "text-sm",
	"data-testid": "callsheet-import-issues"
}, G = /* @__PURE__ */ T({
	__name: "CallsheetInterchange",
	setup(c) {
		let { t: l } = F(), h = t(), _ = i(), b = i(), T = O({
			format: "vcard",
			q: "",
			own: !1
		}), G = k(null), K = j(null), q = k(null), J = y(() => [{
			value: "vcard",
			label: l("callsheet.interchange.vcard")
		}, {
			value: "jcard",
			label: l("callsheet.interchange.jcard")
		}]);
		function Y(e, t, n) {
			let r = URL.createObjectURL(new Blob([e], { type: n })), i = document.createElement("a");
			i.href = r, i.download = t, i.click(), URL.revokeObjectURL(r);
		}
		async function X() {
			if (q.value = null, !h) return;
			let e = T.format === "jcard";
			await _.run(async () => {
				let t = await h.GET("/contacts/export", {
					params: { query: {
						format: T.format,
						...T.q.trim() === "" ? {} : { q: T.q.trim() },
						...T.own ? { owner: "me" } : {}
					} },
					parseAs: "text"
				});
				Y(r(t), e ? "contacts.json" : "contacts.vcf", e ? "application/vcard+json" : "text/vcard");
			}) && (q.value = l("callsheet.interchange.exported"));
		}
		async function Z() {
			if (q.value = null, K.value = null, !h || G.value === null) return;
			let e = new FormData();
			e.append("file", G.value);
			let t = { imported: null };
			await b.run(async () => {
				t.imported = r(await h.POST("/contacts/import", { body: n(e) })).data;
			}) && (K.value = t.imported, G.value = null);
		}
		return (t, n) => {
			let r = m, i = p, c = f, h = s, y = a, O = d, k = o, j = u, F = g;
			return D(), S("div", I, [w(k, { "data-testid": "callsheet-export" }, {
				header: P(() => [C("h2", L, M(N(l)("callsheet.interchange.export")), 1)]),
				default: P(() => [w(O, {
					state: N(T),
					class: "flex flex-col gap-4",
					onSubmit: X
				}, {
					default: P(() => [
						w(e, {
							notice: N(q),
							message: N(_).message.value,
							forbidden: N(_).forbidden.value
						}, null, 8, [
							"notice",
							"message",
							"forbidden"
						]),
						w(r, {
							modelValue: N(T).format,
							"onUpdate:modelValue": n[0] ||= (e) => N(T).format = e,
							legend: N(l)("callsheet.interchange.format"),
							items: N(J),
							"data-testid": "callsheet-export-format"
						}, null, 8, [
							"modelValue",
							"legend",
							"items"
						]),
						w(c, {
							label: N(l)("callsheet.interchange.search"),
							name: "q",
							hint: N(l)("callsheet.interchange.search_hint")
						}, {
							default: P(() => [w(i, {
								modelValue: N(T).q,
								"onUpdate:modelValue": n[1] ||= (e) => N(T).q = e,
								type: "search",
								class: "w-full",
								"data-testid": "callsheet-export-q"
							}, null, 8, ["modelValue"])]),
							_: 1
						}, 8, ["label", "hint"]),
						w(h, {
							modelValue: N(T).own,
							"onUpdate:modelValue": n[2] ||= (e) => N(T).own = e,
							label: N(l)("callsheet.interchange.own_only"),
							"data-testid": "callsheet-export-own"
						}, null, 8, ["modelValue", "label"]),
						w(y, {
							type: "submit",
							icon: "i-lucide-download",
							label: N(l)("callsheet.interchange.download"),
							loading: N(_).busy.value,
							class: "self-start",
							"data-testid": "callsheet-export-submit"
						}, null, 8, ["label", "loading"])
					]),
					_: 1
				}, 8, ["state"])]),
				_: 1
			}), w(k, { "data-testid": "callsheet-import" }, {
				header: P(() => [C("h2", R, M(N(l)("callsheet.interchange.import")), 1)]),
				default: P(() => [w(O, {
					state: { file: N(G) },
					class: "flex flex-col gap-4",
					onSubmit: Z
				}, {
					default: P(() => [
						w(e, {
							message: N(b).message.value,
							forbidden: N(b).forbidden.value
						}, null, 8, ["message", "forbidden"]),
						C("p", z, M(N(l)("callsheet.address_form.required_note")), 1),
						w(c, {
							label: N(l)("callsheet.interchange.file"),
							name: "file",
							required: "",
							description: N(l)("callsheet.interchange.file_hint"),
							error: N(b).error("file")
						}, {
							default: P(() => [w(j, {
								modelValue: N(G),
								"onUpdate:modelValue": n[3] ||= (e) => E(G) ? G.value = e : null,
								accept: ".vcf,text/vcard,text/x-vcard",
								label: N(l)("callsheet.interchange.drop"),
								class: "w-full",
								"data-testid": "callsheet-import-file"
							}, null, 8, ["modelValue", "label"])]),
							_: 1
						}, 8, [
							"label",
							"description",
							"error"
						]),
						w(y, {
							type: "submit",
							icon: "i-lucide-upload",
							label: N(l)("callsheet.interchange.upload"),
							loading: N(b).busy.value,
							disabled: N(G) === null,
							class: "self-start",
							"data-testid": "callsheet-import-submit"
						}, null, 8, [
							"label",
							"loading",
							"disabled"
						])
					]),
					_: 1
				}, 8, ["state"]), C("div", B, [N(K) ? (D(), S("div", V, [
					C("p", H, M(N(l)("callsheet.interchange.imported")), 1),
					C("div", U, [
						w(F, {
							label: N(l)("callsheet.interchange.created"),
							value: N(K).created,
							tone: "success",
							"data-testid": "callsheet-import-created"
						}, null, 8, ["label", "value"]),
						w(F, {
							label: N(l)("callsheet.interchange.updated"),
							value: N(K).updated,
							"data-testid": "callsheet-import-updated"
						}, null, 8, ["label", "value"]),
						w(F, {
							label: N(l)("callsheet.interchange.skipped"),
							value: N(K).skipped,
							tone: "neutral",
							"data-testid": "callsheet-import-skipped"
						}, null, 8, ["label", "value"]),
						w(F, {
							label: N(l)("callsheet.interchange.dropped"),
							value: N(K).dropped_properties,
							tone: "warning",
							"data-testid": "callsheet-import-dropped"
						}, null, 8, ["label", "value"])
					]),
					N(K).issues.length > 0 ? (D(), S("ul", W, [(D(!0), S(v, null, A(N(K).issues, (e, t) => (D(), S("li", { key: t }, M(N(l)("callsheet.interchange.issue", {
						card: e.card,
						path: e.path,
						code: e.code
					})), 1))), 128))])) : x("", !0)
				])) : x("", !0)])]),
				_: 1
			})]);
		};
	}
}), K = /* @__PURE__ */ T({
	__name: "interchange",
	setup(e) {
		let { t } = F();
		return _({ title: () => t("callsheet.interchange.title") }), (e, n) => {
			let r = a, i = c, o = h, s = l;
			return D(), b(s, null, {
				header: P(() => [w(i, { title: N(t)("callsheet.interchange.title") }, {
					leading: P(() => [w(r, {
						to: "/callsheet/contacts",
						color: "neutral",
						variant: "ghost",
						icon: "i-lucide-arrow-left",
						"aria-label": N(t)("callsheet.contacts.all")
					}, null, 8, ["aria-label"])]),
					_: 1
				}, 8, ["title"])]),
				body: P(() => [w(o, { "screen-key": "callsheet.interchange" }, {
					default: P(() => [w(G)]),
					_: 1
				})]),
				_: 1
			});
		};
	}
});
export { K as default };
