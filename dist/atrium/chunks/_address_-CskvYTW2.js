import { t as e } from "./CallsheetAddressForm-Jz0J-qIo.js";
import { t } from "./CallsheetNotices-B6Fsc97L.js";
import { t as n } from "./CallsheetVerificationBadge-Bi3l1frN.js";
import { _ as r, d as i, m as a, n as o, s, u as c, v as l } from "./callsheet-Bk70gorK.js";
import { UAlert as ee, UButton as u, UCard as d, UDashboardNavbar as f, UDashboardPanel as p, ULink as te, USkeleton as ne, useToast as m } from "@refactor-circus/atrium/ui";
import { AtriumIntegrationScreen as h, AtriumNoAccess as g, AtriumPageHeader as re, AtriumState as _, atriumStatus as v, useAtriumScreen as y, useHead as b } from "@refactor-circus/atrium";
import { Fragment as x, computed as S, createBlock as C, createCommentVNode as w, createElementBlock as T, createElementVNode as E, createTextVNode as D, createVNode as O, defineComponent as k, openBlock as A, ref as j, renderList as M, shallowRef as N, toDisplayString as P, unref as F, withCtx as I } from "vue";
import { useI18n as L } from "vue-i18n";
import { useRoute as R, useRouter as z } from "vue-router";
// src/components/CallsheetAddress.vue?vue&type=script&setup=true&lang.ts
var B = {
	class: "flex flex-col gap-5",
	"data-testid": "callsheet-address"
}, V = { class: "flex flex-wrap items-center gap-2" }, H = { class: "font-medium" }, U = {
	class: "text-sm not-italic leading-snug",
	"data-testid": "callsheet-address-label"
}, W = {
	key: 0,
	class: "mt-4 text-sm",
	"data-testid": "callsheet-suggestion"
}, ie = { class: "font-medium" }, ae = { class: "text-muted" }, oe = { class: "font-medium" }, G = /* @__PURE__ */ k({
	__name: "CallsheetAddress",
	props: {
		addressId: {},
		purposes: {}
	},
	setup(a) {
		let o = a, { t: f } = L(), p = z(), h = m(), y = r(), b = l(), k = N(null), R = j(!1), G = j(!1), K = j(!1), q = j(!1), J = j(null), Y = j(0), se = S(() => k.value === null ? [] : [k.value]), X = () => ({ path: { address: o.addressId } }), ce = S(() => b.status.value === 409 ? f("callsheet.address.verifier_off") : b.message.value);
		async function Z() {
			if (!y) R.value = !0;
			else try {
				k.value = c(await y.GET("/addresses/{address}", { params: X() })).data, Y.value++, G.value = !1;
			} catch (e) {
				let t = v(e);
				q.value = t === 403, K.value = t === 404, G.value = t !== 403 && t !== 404;
			} finally {
				R.value = !0;
			}
		}
		async function Q(e, t) {
			J.value = null, await b.run(e) && (J.value = t, await Z());
		}
		async function le(e) {
			y && await Q(async () => c(await y.PATCH("/addresses/{address}", {
				params: X(),
				body: i(e)
			})), f("callsheet.address.saved"));
		}
		async function ue() {
			y && await Q(async () => c(await y.POST("/addresses/{address}/verify", { params: X() })), f("callsheet.address.verified"));
		}
		async function de() {
			y && await Q(async () => c(await y.POST("/addresses/{address}/apply-suggestion", { params: X() })), f("callsheet.address.suggestion_applied"));
		}
		async function fe() {
			let e = k.value?.contact_id;
			y && window.confirm(f("callsheet.address.delete_confirm")) && await b.run(async () => c(await y.DELETE("/addresses/{address}", { params: X() }))) && (h.add({
				title: f("callsheet.address.deleted"),
				color: "success"
			}), await p.push(e ? s(e) : "/callsheet/addresses"));
		}
		function $(e) {
			let t = e.verification.suggestion;
			return t === null ? [] : Object.entries(t).filter(([, e]) => typeof e == "string" && e !== "").map(([e, t]) => `${e}: ${String(t)}`);
		}
		return Z(), (r, i) => {
			let o = g, c = ne, l = u, p = _, m = te, h = re, v = d, y = ee;
			return A(), T("div", B, [F(q) ? (A(), C(o, { key: 0 })) : F(R) ? F(K) ? (A(), C(p, {
				key: 2,
				icon: "i-lucide-search-x",
				title: F(f)("callsheet.address.not_found"),
				"data-testid": "callsheet-not-found"
			}, {
				default: I(() => [O(l, {
					size: "sm",
					variant: "outline",
					icon: "i-lucide-arrow-left",
					to: "/callsheet/addresses",
					label: F(f)("callsheet.addresses.all")
				}, null, 8, ["label"])]),
				_: 1
			}, 8, ["title"])) : F(G) || F(k) === null ? (A(), C(p, {
				key: 3,
				kind: "error",
				title: F(f)("callsheet.address.load_failed"),
				"data-testid": "callsheet-load-error"
			}, {
				default: I(() => [O(l, {
					size: "sm",
					variant: "outline",
					icon: "i-lucide-refresh-cw",
					label: F(f)("callsheet.retry"),
					"data-testid": "callsheet-retry",
					onClick: i[0] ||= (e) => Z()
				}, null, 8, ["label"])]),
				_: 1
			}, 8, ["title"])) : (A(!0), T(x, { key: 4 }, M(F(se), (r) => (A(), T(x, { key: r.id }, [
				O(h, { title: r.label ?? r.formatted.single_line }, {
					description: I(() => [E("span", V, [O(n, { status: r.verification.status }, null, 8, ["status"]), O(m, {
						to: F(s)(r.contact_id),
						class: "underline-offset-2 hover:underline",
						"data-testid": "callsheet-address-contact"
					}, {
						default: I(() => [D(P(F(f)("callsheet.address.open_contact")), 1)]),
						_: 1
					}, 8, ["to"])])]),
					default: I(() => [
						O(l, {
							size: "sm",
							color: "neutral",
							variant: "outline",
							icon: "i-lucide-badge-check",
							label: F(f)("callsheet.address.verify"),
							loading: F(b).busy.value,
							"data-testid": "callsheet-verify",
							onClick: ue
						}, null, 8, ["label", "loading"]),
						r.verification.suggestion ? (A(), C(l, {
							key: 0,
							size: "sm",
							color: "neutral",
							variant: "outline",
							icon: "i-lucide-wand-sparkles",
							label: F(f)("callsheet.address.apply_suggestion"),
							loading: F(b).busy.value,
							"data-testid": "callsheet-apply-suggestion",
							onClick: de
						}, null, 8, ["label", "loading"])) : w("", !0),
						O(l, {
							size: "sm",
							color: "error",
							variant: "outline",
							icon: "i-lucide-trash",
							label: F(f)("callsheet.address.delete"),
							loading: F(b).busy.value,
							"data-testid": "callsheet-delete-address",
							onClick: fe
						}, null, 8, ["label", "loading"])
					]),
					_: 2
				}, 1032, ["title"]),
				O(t, {
					notice: F(J),
					message: F(ce),
					forbidden: F(b).forbidden.value
				}, null, 8, [
					"notice",
					"message",
					"forbidden"
				]),
				O(v, null, {
					header: I(() => [E("h2", H, P(F(f)("callsheet.address.postal_label")), 1)]),
					default: I(() => [E("address", U, [(A(!0), T(x, null, M(r.formatted.label, (e, t) => (A(), T("span", {
						key: t,
						class: "block"
					}, P(e), 1))), 128))]), $(r).length > 0 ? (A(), T("div", W, [E("p", ie, P(F(f)("callsheet.address.suggested")), 1), E("ul", ae, [(A(!0), T(x, null, M($(r), (e) => (A(), T("li", { key: e }, P(e), 1))), 128))])])) : w("", !0)]),
					_: 2
				}, 1024),
				(r.validation_issues ?? []).length > 0 ? (A(), C(y, {
					key: 0,
					color: "warning",
					variant: "subtle",
					icon: "i-lucide-triangle-alert",
					title: F(f)("callsheet.address.issues_title"),
					"data-testid": "callsheet-validation-issues"
				}, {
					description: I(() => [E("ul", null, [(A(!0), T(x, null, M(r.validation_issues, (e, t) => (A(), T("li", { key: t }, P([e.field, e.code].filter(Boolean).join(": ")), 1))), 128))])]),
					_: 2
				}, 1032, ["title"])) : w("", !0),
				O(v, null, {
					header: I(() => [E("h2", oe, P(F(f)("callsheet.address.edit")), 1)]),
					default: I(() => [(A(), C(e, {
						key: F(Y),
						address: r,
						purposes: a.purposes,
						busy: F(b).busy.value,
						"submit-label": F(f)("callsheet.save"),
						error: F(b).error,
						onSubmit: le
					}, null, 8, [
						"address",
						"purposes",
						"busy",
						"submit-label",
						"error"
					]))]),
					_: 2
				}, 1024)
			], 64))), 128)) : (A(), C(c, {
				key: 1,
				class: "h-48"
			}))]);
		};
	}
}), K = /* @__PURE__ */ k({
	__name: "[address]",
	setup(e) {
		let { t } = L(), n = R(), r = S(() => String(n.params.address ?? "")), { data: i } = y("callsheet.address", r), s = S(() => a(i.value?.data.options, "address_purposes", o));
		return b({ title: () => t("callsheet.address.heading") }), (e, n) => {
			let i = u, a = f, o = h, c = p;
			return A(), C(c, null, {
				header: I(() => [O(a, { title: F(t)("callsheet.address.heading") }, {
					leading: I(() => [O(i, {
						to: "/callsheet/addresses",
						color: "neutral",
						variant: "ghost",
						icon: "i-lucide-arrow-left",
						"aria-label": F(t)("callsheet.addresses.all")
					}, null, 8, ["aria-label"])]),
					_: 1
				}, 8, ["title"])]),
				body: I(() => [O(o, {
					"screen-key": "callsheet.address",
					record: F(r)
				}, {
					default: I(() => [(A(), C(G, {
						key: F(r),
						"address-id": F(r),
						purposes: F(s)
					}, null, 8, ["address-id", "purposes"]))]),
					_: 1
				}, 8, ["record"])]),
				_: 1
			});
		};
	}
});
export { K as default };
