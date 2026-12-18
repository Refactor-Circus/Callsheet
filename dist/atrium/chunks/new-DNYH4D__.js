import { t as e } from "./CallsheetAddressForm-Jz0J-qIo.js";
import { t } from "./CallsheetNotices-B6Fsc97L.js";
import { _ as n, d as r, m as i, n as a, s as o, u as s, v as c } from "./callsheet-Bk70gorK.js";
import { UButton as l, UCard as u, UDashboardNavbar as d, UDashboardPanel as f, useToast as p } from "@refactor-circus/atrium/ui";
import { AtriumIntegrationScreen as m, useAtriumScreen as h, useHead as g } from "@refactor-circus/atrium";
import { computed as _, createBlock as v, createElementBlock as y, createVNode as b, defineComponent as x, openBlock as S, unref as C, withCtx as w } from "vue";
import { useI18n as T } from "vue-i18n";
import { useRoute as E, useRouter as D } from "vue-router";
// src/components/CallsheetNewAddress.vue?vue&type=script&setup=true&lang.ts
var O = {
	class: "flex flex-col gap-4",
	"data-testid": "callsheet-new-address"
}, k = /* @__PURE__ */ x({
	__name: "CallsheetNewAddress",
	props: {
		contactId: {},
		purposes: {}
	},
	setup(i) {
		let a = i, { t: d } = T(), f = D(), m = p(), h = n(), g = c();
		async function _(e) {
			h && await g.run(async () => s(await h.POST("/contacts/{contact}/addresses", {
				params: { path: { contact: a.contactId } },
				body: r(e)
			}))) && (m.add({
				title: d("callsheet.address.added"),
				color: "success"
			}), await f.push(o(a.contactId)));
		}
		return (n, r) => {
			let a = l, s = u;
			return S(), y("div", O, [b(t, {
				message: C(g).message.value,
				forbidden: C(g).forbidden.value
			}, null, 8, ["message", "forbidden"]), b(s, null, {
				default: w(() => [b(e, {
					purposes: i.purposes,
					busy: C(g).busy.value,
					"submit-label": C(d)("callsheet.address.add"),
					error: C(g).error,
					onSubmit: _
				}, {
					actions: w(() => [b(a, {
						to: C(o)(i.contactId),
						color: "neutral",
						variant: "ghost",
						label: C(d)("callsheet.cancel")
					}, null, 8, ["to", "label"])]),
					_: 1
				}, 8, [
					"purposes",
					"busy",
					"submit-label",
					"error"
				])]),
				_: 1
			})]);
		};
	}
}), A = /* @__PURE__ */ x({
	__name: "new",
	setup(e) {
		let { t } = T(), n = E(), r = _(() => String(n.params.contact ?? "")), { data: s } = h("callsheet.address-new", r), c = _(() => i(s.value?.data.options, "address_purposes", a));
		return g({ title: () => t("callsheet.address.new_heading") }), (e, n) => {
			let i = l, a = d, s = m, u = f;
			return S(), v(u, null, {
				header: w(() => [b(a, { title: C(t)("callsheet.address.new_heading") }, {
					leading: w(() => [b(i, {
						to: C(o)(C(r)),
						color: "neutral",
						variant: "ghost",
						icon: "i-lucide-arrow-left",
						"aria-label": C(t)("callsheet.address.back_to_contact")
					}, null, 8, ["to", "aria-label"])]),
					_: 1
				}, 8, ["title"])]),
				body: w(() => [b(s, {
					"screen-key": "callsheet.address-new",
					record: C(r)
				}, {
					default: w(() => [(S(), v(k, {
						key: C(r),
						"contact-id": C(r),
						purposes: C(c)
					}, null, 8, ["contact-id", "purposes"]))]),
					_: 1
				}, 8, ["record"])]),
				_: 1
			});
		};
	}
});
export { A as default };
