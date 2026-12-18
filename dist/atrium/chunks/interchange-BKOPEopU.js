import { t as e } from "./CallsheetNotices-B6Fsc97L.js";
import { _ as t, d as n, u as r, v as i } from "./callsheet-Bk70gorK.js";
import { UAvatar as a, UButton as o, UCard as s, UCheckbox as c, UDashboardNavbar as l, UDashboardPanel as u, UFileUpload as d, UForm as f, UFormField as p, UInput as m, URadioGroup as h } from "@refactor-circus/atrium/ui";
import { AtriumIntegrationScreen as g, AtriumStat as _, useHead as v } from "@refactor-circus/atrium";
import { Fragment as y, computed as b, createBlock as x, createCommentVNode as S, createElementBlock as C, createElementVNode as w, createVNode as T, defineComponent as E, isRef as D, normalizeClass as O, openBlock as k, reactive as A, ref as j, renderList as M, shallowRef as N, toDisplayString as P, unref as F, withCtx as I } from "vue";
import { useI18n as L } from "vue-i18n";
// src/components/CallsheetInterchange.vue?vue&type=script&setup=true&lang.ts
var R = {
	class: "grid gap-5 lg:grid-cols-2",
	"data-testid": "callsheet-interchange"
}, z = { class: "font-medium" }, B = { class: "font-medium" }, V = { class: "text-sm text-muted" }, H = {
	role: "status",
	"aria-live": "polite",
	class: "mt-4",
	"data-testid": "callsheet-import-region"
}, U = {
	key: 0,
	class: "flex flex-col gap-3",
	"data-testid": "callsheet-import-result"
}, W = { class: "font-medium" }, G = { class: "grid grid-cols-2 gap-3 sm:grid-cols-4" }, K = {
	key: 0,
	class: "text-sm",
	"data-testid": "callsheet-import-issues"
}, q = /* @__PURE__ */ E({
	__name: "CallsheetInterchange",
	setup(l) {
		let { t: u } = L(), g = t(), v = i(), x = i(), E = A({
			format: "vcard",
			q: "",
			own: !1
		}), q = j(null), J = N(null), Y = j(null), X = b(() => [{
			value: "vcard",
			label: u("callsheet.interchange.vcard")
		}, {
			value: "jcard",
			label: u("callsheet.interchange.jcard")
		}]);
		function Z(e, t, n) {
			let r = URL.createObjectURL(new Blob([e], { type: n })), i = document.createElement("a");
			i.href = r, i.download = t, i.click(), URL.revokeObjectURL(r);
		}
		async function Q() {
			if (Y.value = null, !g) return;
			let e = E.format === "jcard";
			await v.run(async () => {
				let t = await g.GET("/contacts/export", {
					params: { query: {
						format: E.format,
						...E.q.trim() === "" ? {} : { q: E.q.trim() },
						...E.own ? { owner: "me" } : {}
					} },
					parseAs: "text"
				});
				Z(r(t), e ? "contacts.json" : "contacts.vcf", e ? "application/vcard+json" : "text/vcard");
			}) && (Y.value = u("callsheet.interchange.exported"));
		}
		async function $() {
			if (Y.value = null, J.value = null, !g || q.value === null) return;
			let e = new FormData();
			e.append("file", q.value);
			let t = { imported: null };
			await x.run(async () => {
				t.imported = r(await g.POST("/contacts/import", { body: n(e) })).data;
			}) && (J.value = t.imported, q.value = null);
		}
		return (t, n) => {
			let r = h, i = m, l = p, g = c, b = o, A = f, j = s, N = a, L = d, Z = _;
			return k(), C("div", R, [T(j, { "data-testid": "callsheet-export" }, {
				header: I(() => [w("h2", z, P(F(u)("callsheet.interchange.export")), 1)]),
				default: I(() => [T(A, {
					state: F(E),
					class: "flex flex-col gap-4",
					onSubmit: Q
				}, {
					default: I(() => [
						T(e, {
							notice: F(Y),
							message: F(v).message.value,
							forbidden: F(v).forbidden.value
						}, null, 8, [
							"notice",
							"message",
							"forbidden"
						]),
						T(r, {
							modelValue: F(E).format,
							"onUpdate:modelValue": n[0] ||= (e) => F(E).format = e,
							legend: F(u)("callsheet.interchange.format"),
							items: F(X),
							"data-testid": "callsheet-export-format"
						}, null, 8, [
							"modelValue",
							"legend",
							"items"
						]),
						T(l, {
							label: F(u)("callsheet.interchange.search"),
							name: "q",
							hint: F(u)("callsheet.interchange.search_hint")
						}, {
							default: I(() => [T(i, {
								modelValue: F(E).q,
								"onUpdate:modelValue": n[1] ||= (e) => F(E).q = e,
								type: "search",
								class: "w-full",
								"data-testid": "callsheet-export-q"
							}, null, 8, ["modelValue"])]),
							_: 1
						}, 8, ["label", "hint"]),
						T(g, {
							modelValue: F(E).own,
							"onUpdate:modelValue": n[2] ||= (e) => F(E).own = e,
							label: F(u)("callsheet.interchange.own_only"),
							"data-testid": "callsheet-export-own"
						}, null, 8, ["modelValue", "label"]),
						T(b, {
							type: "submit",
							icon: "i-lucide-download",
							label: F(u)("callsheet.interchange.download"),
							loading: F(v).busy.value,
							class: "self-start",
							"data-testid": "callsheet-export-submit"
						}, null, 8, ["label", "loading"])
					]),
					_: 1
				}, 8, ["state"])]),
				_: 1
			}), T(j, { "data-testid": "callsheet-import" }, {
				header: I(() => [w("h2", B, P(F(u)("callsheet.interchange.import")), 1)]),
				default: I(() => [T(A, {
					state: { file: F(q) },
					class: "flex flex-col gap-4",
					onSubmit: $
				}, {
					default: I(() => [
						T(e, {
							message: F(x).message.value,
							forbidden: F(x).forbidden.value
						}, null, 8, ["message", "forbidden"]),
						w("p", V, P(F(u)("callsheet.address_form.required_note")), 1),
						T(l, {
							label: F(u)("callsheet.interchange.file"),
							name: "file",
							required: "",
							description: F(u)("callsheet.interchange.file_hint"),
							error: F(x).error("file")
						}, {
							default: I(() => [T(L, {
								modelValue: F(q),
								"onUpdate:modelValue": n[3] ||= (e) => D(q) ? q.value = e : null,
								accept: ".vcf,text/vcard,text/x-vcard",
								label: F(u)("callsheet.interchange.drop"),
								class: "w-full",
								"data-testid": "callsheet-import-file"
							}, {
								"file-leading": I(({ ui: e }) => [T(N, {
									icon: "i-lucide-contact",
									class: O(e.fileLeadingAvatar())
								}, null, 8, ["class"])]),
								_: 1
							}, 8, ["modelValue", "label"])]),
							_: 1
						}, 8, [
							"label",
							"description",
							"error"
						]),
						T(b, {
							type: "submit",
							icon: "i-lucide-upload",
							label: F(u)("callsheet.interchange.upload"),
							loading: F(x).busy.value,
							disabled: F(q) === null,
							class: "self-start",
							"data-testid": "callsheet-import-submit"
						}, null, 8, [
							"label",
							"loading",
							"disabled"
						])
					]),
					_: 1
				}, 8, ["state"]), w("div", H, [F(J) ? (k(), C("div", U, [
					w("p", W, P(F(u)("callsheet.interchange.imported")), 1),
					w("div", G, [
						T(Z, {
							label: F(u)("callsheet.interchange.created"),
							value: F(J).created,
							tone: "success",
							"data-testid": "callsheet-import-created"
						}, null, 8, ["label", "value"]),
						T(Z, {
							label: F(u)("callsheet.interchange.updated"),
							value: F(J).updated,
							"data-testid": "callsheet-import-updated"
						}, null, 8, ["label", "value"]),
						T(Z, {
							label: F(u)("callsheet.interchange.skipped"),
							value: F(J).skipped,
							tone: "neutral",
							"data-testid": "callsheet-import-skipped"
						}, null, 8, ["label", "value"]),
						T(Z, {
							label: F(u)("callsheet.interchange.dropped"),
							value: F(J).dropped_properties,
							tone: "warning",
							"data-testid": "callsheet-import-dropped"
						}, null, 8, ["label", "value"])
					]),
					F(J).issues.length > 0 ? (k(), C("ul", K, [(k(!0), C(y, null, M(F(J).issues, (e, t) => (k(), C("li", { key: t }, P(F(u)("callsheet.interchange.issue", {
						card: e.card,
						path: e.path,
						code: e.code
					})), 1))), 128))])) : S("", !0)
				])) : S("", !0)])]),
				_: 1
			})]);
		};
	}
}), J = /* @__PURE__ */ E({
	__name: "interchange",
	setup(e) {
		let { t } = L();
		return v({ title: () => t("callsheet.interchange.title") }), (e, n) => {
			let r = o, i = l, a = g, s = u;
			return k(), x(s, null, {
				header: I(() => [T(i, { title: F(t)("callsheet.interchange.title") }, {
					leading: I(() => [T(r, {
						to: "/callsheet/contacts",
						color: "neutral",
						variant: "ghost",
						icon: "i-lucide-arrow-left",
						"aria-label": F(t)("callsheet.contacts.all")
					}, null, 8, ["aria-label"])]),
					_: 1
				}, 8, ["title"])]),
				body: I(() => [T(a, { "screen-key": "callsheet.interchange" }, {
					default: I(() => [T(q)]),
					_: 1
				})]),
				_: 1
			});
		};
	}
});
export { J as default };
