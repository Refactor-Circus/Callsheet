import { UAlert as e } from "@refactor-circus/atrium/ui";
import { AtriumNoAccess as t } from "@refactor-circus/atrium";
import { createBlock as n, createCommentVNode as r, createElementBlock as i, createElementVNode as a, defineComponent as o, openBlock as s, unref as c } from "vue";
import { useI18n as l } from "vue-i18n";
// src/components/CallsheetNotices.vue?vue&type=script&setup=true&lang.ts
var u = { class: "flex flex-col gap-2 empty:hidden" }, d = {
	role: "status",
	"aria-live": "polite",
	"data-testid": "callsheet-status-region"
}, f = {
	role: "alert",
	"data-testid": "callsheet-alert-region"
}, p = /* @__PURE__ */ o({
	__name: "CallsheetNotices",
	props: {
		notice: {},
		message: {},
		forbidden: { type: Boolean }
	},
	setup(o) {
		let { t: p } = l();
		return (l, m) => {
			let h = e, g = t;
			return s(), i("div", u, [a("div", d, [o.notice ? (s(), n(h, {
				key: 0,
				color: "success",
				variant: "subtle",
				icon: "i-lucide-check",
				title: o.notice,
				"data-testid": "callsheet-notice"
			}, null, 8, ["title"])) : r("", !0)]), a("div", f, [o.forbidden ? (s(), n(g, {
				key: 0,
				compact: "",
				description: c(p)("callsheet.forbidden")
			}, null, 8, ["description"])) : r("", !0), o.message ? (s(), n(h, {
				key: 1,
				color: "error",
				variant: "subtle",
				icon: "i-lucide-circle-alert",
				title: o.message,
				"data-testid": "callsheet-error"
			}, null, 8, ["title"])) : r("", !0)])]);
		};
	}
});
export { p as t };
