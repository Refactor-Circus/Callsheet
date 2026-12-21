import { t as e } from "./CallsheetNotices-B6Fsc97L.js";
import { t } from "./CallsheetVerificationBadge-Bi3l1frN.js";
import { _ as n, a as r, c as i, f as a, i as o, l as s, m as c, n as l, o as u, p as d, r as f, s as p, u as m, v as h } from "./callsheet-Bk70gorK.js";
import { n as g, r as _, t as v } from "./CallsheetContactFields-IMUiJT2J.js";
import { UBadge as y, UButton as b, UCard as x, UCheckbox as S, UCheckboxGroup as C, UDashboardNavbar as w, UDashboardPanel as T, UEmpty as E, UForm as D, UFormField as O, UInput as k, ULink as A, USelect as j, USkeleton as M, useToast as ee } from "@refactor-circus/atrium/ui";
import { AtriumDetails as te, AtriumIntegrationScreen as N, AtriumNoAccess as ne, AtriumPageHeader as re, AtriumState as ie, atriumStatus as ae, useAtriumScreen as P, useHead as F } from "@refactor-circus/atrium";
import { Fragment as I, computed as L, createBlock as R, createCommentVNode as z, createElementBlock as B, createElementVNode as V, createTextVNode as H, createVNode as U, defineComponent as W, isRef as oe, openBlock as G, reactive as K, ref as q, renderList as J, shallowRef as Y, toDisplayString as X, unref as Z, withCtx as Q } from "vue";
import { useI18n as $ } from "vue-i18n";
import { useRoute as se, useRouter as ce } from "vue-router";
// src/components/CallsheetContactAddresses.vue?vue&type=script&setup=true&lang.ts
var le = { class: "flex items-center justify-between gap-2" }, ue = { class: "font-medium" }, de = { class: "flex flex-col gap-4" }, fe = {
	key: 0,
	role: "alert",
	class: "text-sm text-error"
}, pe = {
	key: 2,
	class: "flex flex-col divide-y divide-default"
}, me = { class: "flex flex-wrap items-start justify-between gap-3" }, he = { class: "flex min-w-0 flex-col gap-1" }, ge = {
	key: 0,
	class: "text-sm font-medium"
}, _e = {
	class: "text-sm not-italic leading-snug",
	"data-testid": "callsheet-address-label"
}, ve = { class: "flex flex-wrap items-center gap-1" }, ye = {
	class: "flex flex-wrap gap-2",
	"data-testid": "callsheet-default-actions"
}, be = /* @__PURE__ */ W({
	__name: "CallsheetContactAddresses",
	props: {
		contactId: {},
		addresses: {},
		purposes: {}
	},
	emits: ["changed"],
	setup(i, { emit: o }) {
		let s = i, c = o, { t: l } = $(), u = n(), f = h(), p = q(null);
		function g(e) {
			return s.purposes.filter((t) => e.purposes.includes(t));
		}
		async function _(e, t) {
			p.value = null, u && await f.run(async () => m(await u.PUT("/defaults/{purpose}", {
				params: { path: { purpose: t } },
				body: { address_id: e.id }
			}))) && (p.value = l("callsheet.defaults.set", { purpose: l(`callsheet.purpose.${t}`, t) }), c("changed"));
		}
		async function v(e) {
			p.value = null, u && await f.run(async () => m(await u.DELETE("/defaults/{purpose}", { params: { path: { purpose: e } } }))) && (p.value = l("callsheet.defaults.cleared", { purpose: l(`callsheet.purpose.${e}`, e) }), c("changed"));
		}
		return (n, o) => {
			let s = b, c = E, u = y, m = x;
			return G(), R(m, { "data-testid": "callsheet-addresses-panel" }, {
				header: Q(() => [V("div", le, [V("h2", ue, X(Z(l)("callsheet.contact.addresses")), 1), U(s, {
					size: "sm",
					icon: "i-lucide-plus",
					to: Z(d)(i.contactId),
					label: Z(l)("callsheet.contact.add_address"),
					"data-testid": "callsheet-add-address"
				}, null, 8, ["to", "label"])])]),
				default: Q(() => [V("div", de, [
					U(e, {
						notice: Z(p),
						message: Z(f).message.value,
						forbidden: Z(f).forbidden.value
					}, null, 8, [
						"notice",
						"message",
						"forbidden"
					]),
					Z(f).error("address_id") || Z(f).error("purpose") ? (G(), B("p", fe, X(Z(f).error("address_id") ?? Z(f).error("purpose")), 1)) : z("", !0),
					i.addresses.length === 0 ? (G(), R(c, {
						key: 1,
						icon: "i-lucide-map-pin",
						title: Z(l)("callsheet.contact.no_addresses"),
						size: "xs",
						variant: "naked",
						"data-testid": "callsheet-no-addresses"
					}, null, 8, ["title"])) : (G(), B("ul", pe, [(G(!0), B(I, null, J(i.addresses, (e) => (G(), B("li", {
						key: e.id,
						class: "flex flex-col gap-2 py-3 first:pt-0 last:pb-0",
						"data-testid": "callsheet-address"
					}, [
						V("div", me, [V("div", he, [e.label ? (G(), B("p", ge, X(e.label), 1)) : z("", !0), V("address", _e, [(G(!0), B(I, null, J(e.formatted.label, (e, t) => (G(), B("span", {
							key: t,
							class: "block"
						}, X(e), 1))), 128))])]), U(s, {
							size: "xs",
							color: "neutral",
							variant: "outline",
							icon: "i-lucide-pencil",
							to: Z(r)(e.id),
							label: Z(l)("callsheet.contact.edit_address"),
							"data-testid": "callsheet-edit-address"
						}, null, 8, ["to", "label"])]),
						V("div", ve, [
							U(t, { status: e.verification.status }, null, 8, ["status"]),
							Z(a)(e) ? (G(), R(u, {
								key: 0,
								color: "warning",
								variant: "subtle",
								icon: "i-lucide-triangle-alert",
								label: Z(l)("callsheet.attention.badge"),
								"data-testid": "callsheet-attention-badge"
							}, null, 8, ["label"])) : z("", !0),
							(G(!0), B(I, null, J(e.purposes, (e) => (G(), R(u, {
								key: e,
								color: "neutral",
								variant: "outline",
								label: Z(l)(`callsheet.purpose.${e}`, e)
							}, null, 8, ["label"]))), 128)),
							(G(!0), B(I, null, J(e.is_default_for, (e) => (G(), R(u, {
								key: `default-${e}`,
								color: "primary",
								variant: "subtle",
								icon: "i-lucide-star",
								label: Z(l)("callsheet.defaults.badge", { purpose: Z(l)(`callsheet.purpose.${e}`, e) }),
								"data-testid": "callsheet-default-badge"
							}, null, 8, ["label"]))), 128))
						]),
						V("div", ye, [(G(!0), B(I, null, J(g(e), (t) => (G(), B(I, { key: t }, [e.is_default_for.includes(t) ? (G(), R(s, {
							key: 0,
							size: "xs",
							color: "neutral",
							variant: "ghost",
							icon: "i-lucide-star-off",
							label: Z(l)("callsheet.defaults.clear", { purpose: Z(l)(`callsheet.purpose.${t}`, t) }),
							loading: Z(f).busy.value,
							"data-purpose": t,
							"data-testid": "callsheet-clear-default",
							onClick: (e) => v(t)
						}, null, 8, [
							"label",
							"loading",
							"data-purpose",
							"onClick"
						])) : (G(), R(s, {
							key: 1,
							size: "xs",
							color: "neutral",
							variant: "ghost",
							icon: "i-lucide-star",
							label: Z(l)("callsheet.defaults.make", { purpose: Z(l)(`callsheet.purpose.${t}`, t) }),
							loading: Z(f).busy.value,
							"data-purpose": t,
							"data-testid": "callsheet-make-default",
							onClick: (n) => _(e, t)
						}, null, 8, [
							"label",
							"loading",
							"data-purpose",
							"onClick"
						]))], 64))), 128))])
					]))), 128))]))
				])]),
				_: 1
			});
		};
	}
}), xe = { class: "font-medium" }, Se = { class: "flex flex-col gap-4" }, Ce = {
	key: 1,
	class: "flex flex-col divide-y divide-default"
}, we = { class: "flex min-w-0 flex-col gap-1" }, Te = { class: "flex flex-wrap items-center gap-2" }, Ee = { class: "text-muted" }, De = {
	class: "font-medium break-all",
	"data-testid": "callsheet-point-value"
}, Oe = { class: "flex flex-wrap items-center gap-1" }, ke = {
	key: 4,
	class: "text-muted"
}, Ae = { class: "text-sm text-muted sm:col-span-2" }, je = /* @__PURE__ */ W({
	__name: "CallsheetContactPoints",
	props: {
		contactId: {},
		points: {},
		purposes: {}
	},
	emits: ["changed"],
	setup(t, { emit: r }) {
		let i = t, a = r, { t: o, locale: s } = $(), c = n(), l = h(), d = q(null), p = () => ({
			kind: "email",
			value: "",
			label: "",
			service: "",
			purposes: [],
			primary: !1
		}), g = K(p()), _ = L(() => f.map((e) => ({
			value: e,
			label: o(`callsheet.point_kind.${e}`)
		}))), v = L(() => i.purposes.map((e) => ({
			value: e,
			label: o(`callsheet.purpose.${e}`, e)
		}))), w = L(() => new Intl.DateTimeFormat(s.value, { dateStyle: "medium" }));
		async function T() {
			if (d.value = null, !c) return;
			let e = {
				kind: g.kind,
				value: g.value.trim(),
				label: u(g.label),
				purposes: g.purposes,
				primary: g.primary,
				...g.kind === "handle" ? { service: u(g.service) } : {}
			};
			await l.run(async () => m(await c.POST("/contacts/{contact}/contact-points", {
				params: { path: { contact: i.contactId } },
				body: e
			}))) && (Object.assign(g, p()), d.value = o("callsheet.points.added"), a("changed"));
		}
		async function A(e) {
			d.value = null, c && window.confirm(o("callsheet.points.remove_confirm", { value: e.display ?? e.value ?? "" })) && await l.run(async () => m(await c.DELETE("/contact-points/{point}", { params: { path: { point: e.id } } }))) && (d.value = o("callsheet.points.removed"), a("changed"));
		}
		function M(e) {
			return e.verification.verified_at === null ? "" : w.value.format(new Date(e.verification.verified_at));
		}
		return (n, r) => {
			let i = E, a = y, s = b, c = j, u = O, f = k, p = C, m = S, h = D, w = x;
			return G(), R(w, { "data-testid": "callsheet-points-panel" }, {
				header: Q(() => [V("h2", xe, X(Z(o)("callsheet.points.title")), 1)]),
				default: Q(() => [V("div", Se, [
					U(e, {
						notice: Z(d),
						message: Z(l).message.value,
						forbidden: Z(l).forbidden.value
					}, null, 8, [
						"notice",
						"message",
						"forbidden"
					]),
					t.points.length === 0 ? (G(), R(i, {
						key: 0,
						icon: "i-lucide-phone",
						title: Z(o)("callsheet.points.none"),
						size: "xs",
						variant: "naked",
						"data-testid": "callsheet-no-points"
					}, null, 8, ["title"])) : (G(), B("ul", Ce, [(G(!0), B(I, null, J(t.points, (e) => (G(), B("li", {
						key: e.id,
						class: "flex flex-wrap items-center justify-between gap-2 py-2 text-sm",
						"data-testid": "callsheet-point"
					}, [V("div", we, [V("span", Te, [
						V("span", Ee, [H(X(Z(o)(`callsheet.point_kind.${e.kind}`)), 1), e.service ? (G(), B(I, { key: 0 }, [H(" · " + X(e.service), 1)], 64)) : z("", !0)]),
						V("span", De, X(e.display ?? e.value), 1),
						e.masked ? (G(), R(a, {
							key: 0,
							color: "neutral",
							variant: "outline",
							icon: "i-lucide-eye-off",
							label: Z(o)("callsheet.points.masked"),
							"data-testid": "callsheet-point-masked"
						}, null, 8, ["label"])) : z("", !0)
					]), V("span", Oe, [
						e.is_primary ? (G(), R(a, {
							key: 0,
							color: "primary",
							variant: "subtle",
							label: Z(o)("callsheet.points.primary")
						}, null, 8, ["label"])) : z("", !0),
						e.is_valid ? z("", !0) : (G(), R(a, {
							key: 1,
							color: "warning",
							variant: "subtle",
							icon: "i-lucide-triangle-alert",
							label: Z(o)("callsheet.points.invalid"),
							"data-testid": "callsheet-point-invalid"
						}, null, 8, ["label"])),
						e.verification.verified_at ? (G(), R(a, {
							key: 2,
							color: "success",
							variant: "subtle",
							icon: "i-lucide-badge-check",
							label: Z(o)("callsheet.points.verified_by", {
								source: e.verification.source ?? Z(o)("callsheet.points.unknown_source"),
								date: M(e)
							}),
							"data-testid": "callsheet-point-verified"
						}, null, 8, ["label"])) : (G(), R(a, {
							key: 3,
							color: "neutral",
							variant: "subtle",
							label: Z(o)("callsheet.points.unverified")
						}, null, 8, ["label"])),
						(G(!0), B(I, null, J(e.purposes, (e) => (G(), R(a, {
							key: e,
							color: "neutral",
							variant: "outline",
							label: Z(o)(`callsheet.purpose.${e}`, e)
						}, null, 8, ["label"]))), 128)),
						e.label ? (G(), B("span", ke, X(e.label), 1)) : z("", !0)
					])]), U(s, {
						size: "xs",
						color: "neutral",
						variant: "ghost",
						icon: "i-lucide-trash",
						label: Z(o)("callsheet.points.remove"),
						"aria-label": Z(o)("callsheet.points.remove_named", { value: e.display ?? e.value ?? "" }),
						"data-testid": "callsheet-point-remove",
						onClick: (t) => A(e)
					}, null, 8, [
						"label",
						"aria-label",
						"onClick"
					])]))), 128))])),
					U(h, {
						state: Z(g),
						class: "grid items-start gap-3 sm:grid-cols-2",
						"data-testid": "callsheet-point-form",
						onSubmit: T
					}, {
						default: Q(() => [
							V("p", Ae, X(Z(o)("callsheet.address_form.required_note")), 1),
							U(u, {
								label: Z(o)("callsheet.points.kind"),
								name: "kind",
								required: "",
								error: Z(l).error("kind")
							}, {
								default: Q(() => [U(c, {
									modelValue: Z(g).kind,
									"onUpdate:modelValue": r[0] ||= (e) => Z(g).kind = e,
									items: Z(_),
									class: "w-full",
									"data-testid": "callsheet-point-kind"
								}, null, 8, ["modelValue", "items"])]),
								_: 1
							}, 8, ["label", "error"]),
							U(u, {
								label: Z(o)("callsheet.points.value"),
								name: "value",
								required: "",
								hint: Z(o)(`callsheet.points.value_hint.${Z(g).kind}`),
								error: Z(l).error("value")
							}, {
								default: Q(() => [U(f, {
									modelValue: Z(g).value,
									"onUpdate:modelValue": r[1] ||= (e) => Z(g).value = e,
									required: "",
									class: "w-full",
									"data-testid": "callsheet-point-value-input"
								}, null, 8, ["modelValue"])]),
								_: 1
							}, 8, [
								"label",
								"hint",
								"error"
							]),
							Z(g).kind === "handle" ? (G(), R(u, {
								key: 0,
								label: Z(o)("callsheet.points.service"),
								name: "service",
								required: "",
								error: Z(l).error("service")
							}, {
								default: Q(() => [U(f, {
									modelValue: Z(g).service,
									"onUpdate:modelValue": r[2] ||= (e) => Z(g).service = e,
									required: "",
									class: "w-full",
									"data-testid": "callsheet-point-service"
								}, null, 8, ["modelValue"])]),
								_: 1
							}, 8, ["label", "error"])) : z("", !0),
							U(u, {
								label: Z(o)("callsheet.points.label"),
								name: "label",
								error: Z(l).error("label")
							}, {
								default: Q(() => [U(f, {
									modelValue: Z(g).label,
									"onUpdate:modelValue": r[3] ||= (e) => Z(g).label = e,
									class: "w-full",
									"data-testid": "callsheet-point-label"
								}, null, 8, ["modelValue"])]),
								_: 1
							}, 8, ["label", "error"]),
							U(u, {
								label: Z(o)("callsheet.points.purposes"),
								name: "purposes",
								error: Z(l).error("purposes")
							}, {
								default: Q(() => [U(p, {
									modelValue: Z(g).purposes,
									"onUpdate:modelValue": r[4] ||= (e) => Z(g).purposes = e,
									items: Z(v),
									orientation: "horizontal",
									"data-testid": "callsheet-point-purposes"
								}, null, 8, ["modelValue", "items"])]),
								_: 1
							}, 8, ["label", "error"]),
							U(m, {
								modelValue: Z(g).primary,
								"onUpdate:modelValue": r[5] ||= (e) => Z(g).primary = e,
								label: Z(o)("callsheet.points.make_primary"),
								class: "mt-field-label",
								"data-testid": "callsheet-point-primary"
							}, null, 8, ["modelValue", "label"]),
							U(s, {
								type: "submit",
								icon: "i-lucide-plus",
								label: Z(o)("callsheet.points.add"),
								loading: Z(l).busy.value,
								class: "self-start",
								"data-testid": "callsheet-point-add"
							}, null, 8, ["label", "loading"])
						]),
						_: 1
					}, 8, ["state"])
				])]),
				_: 1
			});
		};
	}
}), Me = { class: "font-medium" }, Ne = { class: "flex flex-col gap-3" }, Pe = {
	key: 1,
	class: "text-sm text-muted",
	"data-testid": "callsheet-duplicates-failed"
}, Fe = {
	key: 2,
	class: "text-sm text-muted",
	"data-testid": "callsheet-no-duplicates"
}, Ie = {
	key: 3,
	class: "flex flex-col gap-2"
}, Le = { class: "flex min-w-0 flex-col gap-1" }, Re = { class: "flex flex-wrap items-center gap-1" }, ze = { class: "text-muted" }, Be = /* @__PURE__ */ W({
	__name: "CallsheetDuplicates",
	props: { contactId: {} },
	emits: ["merged"],
	setup(t, { emit: r }) {
		let i = t, a = r, { t: o } = $(), s = n(), c = h(), l = q(null), u = Y([]), d = q(!1), f = q(!1);
		function g(e) {
			return e.duplicate_id;
		}
		async function _() {
			if (!s) d.value = !0;
			else try {
				u.value = m(await s.GET("/contacts/duplicates", { params: { query: { contact_id: i.contactId } } })).data, f.value = !1;
			} catch {
				f.value = !0;
			} finally {
				d.value = !0;
			}
		}
		async function v(e) {
			l.value = null, s && window.confirm(o("callsheet.duplicates.merge_confirm", { name: e.display_name })) && await c.run(async () => m(await s.POST("/contacts/merge", { body: {
				survivor_id: i.contactId,
				merged_ids: [g(e)]
			} }))) && (l.value = o("callsheet.duplicates.merged", { name: e.display_name }), a("merged"), await _());
		}
		return _(), (t, n) => {
			let r = M, i = A, a = y, s = b, m = x;
			return G(), R(m, { "data-testid": "callsheet-duplicates-panel" }, {
				header: Q(() => [V("h2", Me, X(Z(o)("callsheet.duplicates.title")), 1)]),
				default: Q(() => [V("div", Ne, [U(e, {
					notice: Z(l),
					message: Z(c).message.value ?? Z(c).error("merged_ids") ?? null,
					forbidden: Z(c).forbidden.value
				}, null, 8, [
					"notice",
					"message",
					"forbidden"
				]), Z(d) ? Z(f) ? (G(), B("p", Pe, X(Z(o)("callsheet.duplicates.load_failed")), 1)) : Z(u).length === 0 ? (G(), B("p", Fe, X(Z(o)("callsheet.duplicates.none")), 1)) : (G(), B("ul", Ie, [(G(!0), B(I, null, J(Z(u), (e) => (G(), B("li", {
					key: g(e),
					class: "flex flex-wrap items-center justify-between gap-2 text-sm",
					"data-testid": "callsheet-duplicate"
				}, [V("span", Le, [U(i, {
					to: Z(p)(g(e)),
					class: "font-medium underline-offset-2 hover:underline"
				}, {
					default: Q(() => [H(X(e.display_name), 1)]),
					_: 2
				}, 1032, ["to"]), V("span", Re, [V("span", ze, X(Z(o)("callsheet.duplicates.score", { score: Math.round(e.score * 100) })), 1), (G(!0), B(I, null, J(e.reasons, (e) => (G(), R(a, {
					key: e,
					color: "neutral",
					variant: "outline",
					label: Z(o)(`callsheet.duplicates.reason.${e}`, e)
				}, null, 8, ["label"]))), 128))])]), U(s, {
					size: "xs",
					color: "warning",
					variant: "outline",
					icon: "i-lucide-merge",
					label: Z(o)("callsheet.duplicates.merge"),
					"aria-label": Z(o)("callsheet.duplicates.merge_named", { name: e.display_name }),
					loading: Z(c).busy.value,
					"data-testid": "callsheet-merge",
					onClick: (t) => v(e)
				}, null, 8, [
					"label",
					"aria-label",
					"loading",
					"onClick"
				])]))), 128))])) : (G(), R(r, {
					key: 0,
					class: "h-10"
				}))])]),
				_: 1
			});
		};
	}
}), Ve = {
	class: "flex flex-col gap-5",
	"data-testid": "callsheet-contact"
}, He = {
	class: "truncate",
	"data-testid": "callsheet-contact-title"
}, Ue = { class: "flex flex-wrap items-center gap-2" }, We = { key: 0 }, Ge = { class: "font-medium" }, Ke = { class: "flex gap-2" }, qe = /* @__PURE__ */ W({
	__name: "CallsheetContact",
	props: {
		contactId: {},
		options: {}
	},
	setup(t) {
		let r = t, { t: a, locale: u } = $(), d = ce(), f = ee(), p = n(), S = h(), C = Y(null), w = q(!1), T = q(!1), E = q(!1), O = q(!1), k = q(!1), A = q(null), j = q(_()), N = L(() => c(r.options, "address_purposes", l)), P = L(() => c(r.options, "contact_point_purposes", o)), F = L(() => C.value === null ? [] : [C.value]), H = L(() => new Intl.DateTimeFormat(u.value, {
			dateStyle: "medium",
			timeStyle: "short"
		}));
		async function W() {
			if (!p) w.value = !0;
			else try {
				C.value = m(await p.GET("/contacts/{contact}", { params: { path: { contact: r.contactId } } })).data, T.value = !1, E.value = !1;
			} catch (e) {
				let t = ae(e);
				O.value = t === 403, E.value = t === 404, T.value = t !== 403 && t !== 404;
			} finally {
				w.value = !0;
			}
		}
		function K() {
			j.value = _(C.value), S.reset(), A.value = null, k.value = !0;
		}
		function se() {
			k.value = !1;
		}
		async function le() {
			A.value = null, p && await S.run(async () => m(await p.PATCH("/contacts/{contact}", {
				params: { path: { contact: r.contactId } },
				body: g(j.value)
			}))) && (k.value = !1, A.value = a("callsheet.contact.updated"), await W());
		}
		async function ue() {
			p && window.confirm(a("callsheet.contact.delete_confirm")) && await S.run(async () => m(await p.DELETE("/contacts/{contact}", { params: { path: { contact: r.contactId } } }))) && (f.add({
				title: a("callsheet.contact.deleted"),
				color: "success"
			}), await d.push("/callsheet/contacts"));
		}
		function de(e) {
			return e === null ? "—" : H.value.format(new Date(e));
		}
		function fe(e) {
			return e.scope_type === null ? a("callsheet.contact.not_shared") : `${e.scope_type.split("\\").pop() || e.scope_type} #${e.scope_id ?? ""}`;
		}
		function pe(e) {
			return [
				{
					key: "kind",
					label: a("callsheet.fields.kind"),
					value: a(`callsheet.kind.${e.kind}`)
				},
				{
					key: "nickname",
					label: a("callsheet.fields.nickname"),
					value: e.nickname ?? "—"
				},
				{
					key: "organization",
					label: a("callsheet.fields.organization"),
					value: [e.organization, e.organization_unit].filter(Boolean).join(" · ") || "—"
				},
				{
					key: "job_title",
					label: a("callsheet.fields.job_title"),
					value: e.job_title ?? "—"
				},
				{
					key: "label",
					label: a("callsheet.fields.label"),
					value: e.label ?? "—"
				},
				{
					key: "scope",
					label: a("callsheet.contact.shared_with"),
					value: fe(e)
				},
				{
					key: "updated",
					label: a("callsheet.contact.updated_at"),
					value: de(e.updated_at)
				},
				{
					key: "id",
					label: a("callsheet.contact.id"),
					value: e.id,
					mono: !0
				}
			];
		}
		return W(), (t, n) => {
			let r = ne, o = M, c = b, l = ie, u = y, d = re, f = D, p = x, m = te;
			return G(), B("div", Ve, [Z(O) ? (G(), R(r, { key: 0 })) : Z(w) ? Z(E) ? (G(), R(l, {
				key: 2,
				icon: "i-lucide-search-x",
				title: Z(a)("callsheet.contact.not_found"),
				"data-testid": "callsheet-not-found"
			}, {
				default: Q(() => [U(c, {
					size: "sm",
					variant: "outline",
					icon: "i-lucide-arrow-left",
					to: "/callsheet/contacts",
					label: Z(a)("callsheet.contacts.all")
				}, null, 8, ["label"])]),
				_: 1
			}, 8, ["title"])) : Z(T) || Z(C) === null ? (G(), R(l, {
				key: 3,
				kind: "error",
				title: Z(a)("callsheet.contact.load_failed"),
				"data-testid": "callsheet-load-error"
			}, {
				default: Q(() => [U(c, {
					size: "sm",
					variant: "outline",
					icon: "i-lucide-refresh-cw",
					label: Z(a)("callsheet.retry"),
					"data-testid": "callsheet-retry",
					onClick: n[0] ||= (e) => W()
				}, null, 8, ["label"])]),
				_: 1
			}, 8, ["title"])) : (G(!0), B(I, { key: 4 }, J(Z(F), (t) => (G(), B(I, { key: t.id }, [
				U(d, { title: Z(s)(t) }, {
					title: Q(() => [V("span", He, X(Z(s)(t)), 1)]),
					description: Q(() => [V("span", Ue, [
						Z(i)(t) ? (G(), B("span", We, X(Z(i)(t)), 1)) : z("", !0),
						t.is_self ? (G(), R(u, {
							key: 1,
							color: "primary",
							variant: "subtle",
							label: Z(a)("callsheet.contacts.self")
						}, null, 8, ["label"])) : z("", !0),
						t.is_shared ? (G(), R(u, {
							key: 2,
							color: "info",
							variant: "subtle",
							label: Z(a)("callsheet.contacts.shared")
						}, null, 8, ["label"])) : z("", !0)
					])]),
					default: Q(() => [Z(k) ? z("", !0) : (G(), R(c, {
						key: 0,
						size: "sm",
						color: "neutral",
						variant: "outline",
						icon: "i-lucide-pencil",
						label: Z(a)("callsheet.contact.edit"),
						"data-testid": "callsheet-edit-contact",
						onClick: K
					}, null, 8, ["label"])), U(c, {
						size: "sm",
						color: "error",
						variant: "outline",
						icon: "i-lucide-trash",
						label: Z(a)("callsheet.contact.delete"),
						loading: Z(S).busy.value,
						"data-testid": "callsheet-delete-contact",
						onClick: ue
					}, null, 8, ["label", "loading"])]),
					_: 2
				}, 1032, ["title"]),
				U(e, {
					notice: Z(A),
					message: Z(S).message.value,
					forbidden: Z(S).forbidden.value
				}, null, 8, [
					"notice",
					"message",
					"forbidden"
				]),
				Z(k) ? (G(), R(p, {
					key: 0,
					"data-testid": "callsheet-edit-card"
				}, {
					header: Q(() => [V("h2", Ge, X(Z(a)("callsheet.contact.edit")), 1)]),
					default: Q(() => [U(f, {
						state: Z(j),
						class: "flex flex-col gap-4",
						"data-testid": "callsheet-contact-form",
						onSubmit: le
					}, {
						default: Q(() => [U(v, {
							modelValue: Z(j),
							"onUpdate:modelValue": n[1] ||= (e) => oe(j) ? j.value = e : null,
							error: Z(S).error
						}, null, 8, ["modelValue", "error"]), V("div", Ke, [U(c, {
							type: "submit",
							icon: "i-lucide-check",
							label: Z(a)("callsheet.save"),
							loading: Z(S).busy.value,
							"data-testid": "callsheet-save-contact"
						}, null, 8, ["label", "loading"]), U(c, {
							color: "neutral",
							variant: "ghost",
							label: Z(a)("callsheet.cancel"),
							"data-testid": "callsheet-cancel-edit",
							onClick: se
						}, null, 8, ["label"])])]),
						_: 1
					}, 8, ["state"])]),
					_: 1
				})) : (G(), R(p, { key: 1 }, {
					default: Q(() => [U(m, {
						items: pe(t),
						"data-testid": "callsheet-details"
					}, null, 8, ["items"])]),
					_: 2
				}, 1024)),
				U(be, {
					"contact-id": t.id,
					addresses: t.addresses ?? [],
					purposes: Z(N),
					onChanged: W
				}, null, 8, [
					"contact-id",
					"addresses",
					"purposes"
				]),
				U(je, {
					"contact-id": t.id,
					points: t.contact_points ?? [],
					purposes: Z(P),
					onChanged: W
				}, null, 8, [
					"contact-id",
					"points",
					"purposes"
				]),
				U(Be, {
					"contact-id": t.id,
					onMerged: W
				}, null, 8, ["contact-id"])
			], 64))), 128)) : (G(), R(o, {
				key: 1,
				class: "h-48"
			}))]);
		};
	}
}), Je = /* @__PURE__ */ W({
	__name: "[contact]",
	setup(e) {
		let { t } = $(), n = se(), r = L(() => String(n.params.contact ?? "")), { data: i } = P("callsheet.contact", r), a = L(() => i.value?.data.options ?? null);
		return F({ title: () => t("callsheet.contact.heading") }), (e, n) => {
			let i = b, o = w, s = N, c = T;
			return G(), R(c, null, {
				header: Q(() => [U(o, { title: Z(t)("callsheet.contact.heading") }, {
					leading: Q(() => [U(i, {
						to: "/callsheet/contacts",
						color: "neutral",
						variant: "ghost",
						icon: "i-lucide-arrow-left",
						"aria-label": Z(t)("callsheet.contacts.all")
					}, null, 8, ["aria-label"])]),
					_: 1
				}, 8, ["title"])]),
				body: Q(() => [U(s, {
					"screen-key": "callsheet.contact",
					record: Z(r)
				}, {
					default: Q(() => [(G(), R(qe, {
						key: Z(r),
						"contact-id": Z(r),
						options: Z(a)
					}, null, 8, ["contact-id", "options"]))]),
					_: 1
				}, 8, ["record"])]),
				_: 1
			});
		};
	}
});
export { Je as default };
