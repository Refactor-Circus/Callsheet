import { AtriumIntegrationError as e, atriumStatus as t, useAtriumIntegration as n } from "@refactor-circus/atrium";
import { ref as r } from "vue";
// src/components/callsheet.ts
var i = [
	"address_line1",
	"address_line2",
	"address_line3",
	"organization",
	"recipient",
	"dependent_locality",
	"locality",
	"administrative_area",
	"postal_code",
	"sorting_code"
], a = [
	"phone",
	"email",
	"url",
	"handle"
];
function o() {
	return n("callsheet").client;
}
function s(e) {
	return `/callsheet/contacts/${encodeURIComponent(e)}`;
}
function c(e) {
	return `/callsheet/addresses/${encodeURIComponent(e)}`;
}
function l(e) {
	return `${s(e)}/addresses/new`;
}
function u(e) {
	return e.display_name.trim() || e.id;
}
function d(e) {
	return [e.job_title, e.organization].filter((e) => typeof e == "string" && e.trim() !== "").join(", ");
}
function f(e) {
	switch (e) {
		case "verified": return "success";
		case "corrected":
		case "partial": return "info";
		case "unverifiable": return "warning";
		case "error": return "error";
		default: return "neutral";
	}
}
function p(e) {
	return `callsheet.verification.${e ?? "none"}`;
}
function m(e) {
	return (e.validation_issues?.length ?? 0) > 0 || e.verification.status === "unverifiable";
}
function h(t) {
	if (!t.response.ok) throw new e(t.response.status, t.error);
	return t.data;
}
function g(e) {
	return e;
}
function _(e) {
	let t = (e ?? "").trim();
	return t === "" ? null : t;
}
function v() {
	let n = r({}), i = r(null), a = r(!1), o = r(!1), s = r(null);
	function c() {
		n.value = {}, i.value = null, a.value = !1, s.value = null;
	}
	async function l(r) {
		o.value = !0, c();
		try {
			return await r(), !0;
		} catch (r) {
			let o = t(r), c = r instanceof e ? r.body : null;
			return s.value = o, o === 403 ? a.value = !0 : o === 422 && c?.errors && Object.keys(c.errors).length > 0 ? n.value = c.errors : i.value = typeof c?.message == "string" ? c.message : r instanceof Error ? r.message : String(r), !1;
		} finally {
			o.value = !1;
		}
	}
	function u(e) {
		return n.value[e]?.[0] || Object.entries(n.value).find(([t]) => t.startsWith(`${e}.`))?.[1]?.[0];
	}
	return {
		errors: n,
		message: i,
		forbidden: a,
		busy: o,
		status: s,
		run: l,
		error: u,
		reset: c
	};
}
function y(e, t, n) {
	let r = e?.[t];
	return Array.isArray(r) && r.every((e) => typeof e == "string") ? [...r] : [...n];
}
var b = ["shipping", "billing"], x = [
	"home",
	"work",
	"mobile",
	"fax",
	"sms",
	"main"
];
export { o as _, c as a, d as c, g as d, m as f, p as g, f as h, x as i, u as l, y as m, b as n, _ as o, l as p, a as r, s, i as t, h as u, v };
