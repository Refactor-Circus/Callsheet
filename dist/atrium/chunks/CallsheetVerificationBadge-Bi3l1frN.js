import { g as e, h as t } from "./callsheet-Bk70gorK.js";
import { UBadge as n } from "@refactor-circus/atrium/ui";
import { createBlock as r, defineComponent as i, openBlock as a, unref as o } from "vue";
import { useI18n as s } from "vue-i18n";
// src/components/CallsheetVerificationBadge.vue
var c = /* @__PURE__ */ i({
	__name: "CallsheetVerificationBadge",
	props: { status: {} },
	setup(i) {
		let c = i, { t: l } = s();
		return (i, s) => {
			let u = n;
			return a(), r(u, {
				color: o(t)(c.status),
				variant: "subtle",
				label: o(l)(o(e)(c.status)),
				"data-status": c.status ?? "none",
				"data-testid": "callsheet-verification"
			}, null, 8, [
				"color",
				"label",
				"data-status"
			]);
		};
	}
});
export { c as t };
