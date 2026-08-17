<template>
    <div id="receiptModal" class="modal">
        <div class="modal-dialog max-w-[340px] rounded-none" id="print" :dir="direction">
            <div class="modal-body">
                <div class="text-center pb-3.5 border-b border-dashed border-gray-400">
                    <h3 class="text-2xl font-bold mb-1">{{ branch.name }}</h3>
                    <h4 class="text-sm font-normal">{{ branch.address }}</h4>
                    <h5 class="text-sm font-normal">Tel: {{ branch.phone }}</h5>
                </div>

                <table class="w-full my-1.5">
                    <tbody>
                        <tr>
                            <td class="text-xs text-left py-0.5 text-heading">{{ $t('button.order') }}
                                #{{ order.order_serial_no }}
                            </td>
                            <td v-if="order.kot_token_no || order.token" class="text-xs text-right py-0.5 text-heading font-semibold">
                                Token No: {{ order.kot_token_no || order.token }}
                            </td>
                        </tr>
                        <tr>
                            <td class="text-xs text-left py-0.5 text-heading">{{ order.order_date }}</td>
                            <td class="text-xs text-right py-0.5 text-heading">{{ order.order_time }}</td>
                        </tr>
                    </tbody>
                </table>

                <table class="w-full">
                    <thead class="border-t border-b border-dashed border-gray-400">
                        <tr>
                            <th scope="col" style="font-weight: normal; font-size: 11px; text-transform: capitalize; text-align: left; width: 15%; padding: 4px 0;">
                                {{ $t('label.qty') }}
                            </th>
                            <th scope="col" style="font-weight: normal; font-size: 11px; text-transform: capitalize; text-align: left; width: 55%; padding: 4px 0;">
                                {{ $t('label.item_description') }}
                            </th>
                            <th scope="col" style="font-weight: normal; font-size: 11px; text-transform: capitalize; text-align: right; width: 30%; padding: 4px 0;">
                                {{ $t('label.price') }}
                            </th>
                        </tr>
                    </thead>

                    <tbody class="border-b border-dashed border-gray-400">
                        <tr v-if="orderItems.length > 0" v-for="item in orderItems" :key="item">
                            <td style="text-align: left; vertical-align: top; font-size: 11px; width: 15%; padding: 4px 0;">
                                {{ item.quantity }}
                            </td>
                            <td style="text-align: left; vertical-align: top; font-size: 11px; width: 55%; padding: 4px 0;">
                                <span style="font-weight: bold; text-transform: capitalize;">{{ item.item_name }}</span>
                                <p v-if="Object.keys(item.item_variations).length !== 0"
                                    class="text-xs leading-5 font-normal text-heading max-w-[200px]">
                                    <span v-for="(variation, index) in item.item_variations">
                                        {{ variation.variation_name }}: {{ variation.name }}
                                        <span v-if="index + 1 < Object.keys(item.item_variations).length">, </span>
                                    </span>
                                </p>
                                <p v-if="item.item_extras.length > 0"
                                    class="text-xs leading-5 font-normal text-heading max-w-[200px]">
                                    {{ $t('label.extras') }}:
                                    <span v-for="(extra, index) in item.item_extras">
                                        {{ extra.name }}
                                        <span v-if="index + 1 < item.item_extras.length">, </span>
                                    </span>
                                </p>
                                <p v-if="item.instruction"
                                    class="text-xs leading-5 font-normal text-heading max-w-[200px]">
                                    {{ $t('label.instruction') }}: {{ item.instruction }}
                                </p>

                                <div class="flex items-center justify-between" v-if="item.tax_rate > 0">
                                    <p class="text-xs leading-5 font-normal text-heading">{{ item.tax_name }}
                                        ({{ item.tax_currency_rate }} {{ item.tax_type }})</p>
                                    <p class="text-xs leading-5 font-normal text-heading">
                                        {{ item.tax_currency_amount }}
                                    </p>
                                </div>
                            </td>
                            <td style="text-align: right; vertical-align: top; font-size: 11px; width: 30%; padding: 4px 0;">
                                {{ item.total_without_tax_currency_price }}
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div class="py-2 pl-7">
                    <table class="w-full">
                        <tbody>
                            <tr>
                                <td class="text-xs text-left py-0.5 uppercase text-heading">{{ $t('label.subtotal') }}:
                                </td>
                                <td class="text-xs text-right py-0.5 text-heading">
                                    {{ order.subtotal_without_tax_currency_price }}
                                </td>
                            </tr>
                            <tr>
                                <td class="text-xs text-left py-0.5 uppercase text-heading">
                                    {{ $t('label.total_tax') }}:
                                </td>
                                <td class="text-xs text-right py-0.5 text-heading">
                                    {{ order.total_tax_currency_price }}
                                </td>
                            </tr>
                            <tr>
                                <td class="text-xs text-left py-0.5 uppercase text-heading">{{ $t('label.discount') }}:
                                </td>
                                <td class="text-xs text-right py-0.5 text-heading">{{ order.discount_currency_price }}
                                </td>
                            </tr>
                            <tr v-if="order.round_off">
                                <td class="text-xs text-left py-0.5 uppercase text-heading">{{ $t('label.round_off') ?? 'ROUND-OFF' }}:
                                </td>
                                <td class="text-xs text-right py-0.5 text-heading">{{ order.round_off_currency_price ?? order.round_off }}
                                </td>
                            </tr>

                            <tr v-if="order.order_type === orderTypeEnum.DELIVERY">
                                <td class="text-xs text-left py-0.5 uppercase text-heading">{{
                                    $t('label.delivery_charge') }}:</td>
                                <td class="text-xs text-right py-0.5 text-heading">{{
                                    order.delivery_charge_currency_price }}</td>
                            </tr>

                            <tr v-if="order.extra_charge && Number(order.extra_charge) > 0">
                                <td class="text-xs text-left py-0.5 uppercase text-heading">
                                    Extra Charge:
                                </td>
                                <td class="text-xs text-right py-0.5 text-heading">
                                    {{ order.extra_charge_currency_price }}
                                </td>
                            </tr>

                            <tr>
                                <td class="text-xs text-left py-0.5 font-bold uppercase text-heading">
                                    {{ $t('label.total') }}:
                                </td>
                                <td class="text-xs text-right py-0.5 font-bold text-heading">
                                    {{ order.total_currency_price }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="text-xs py-2 border-t border-b border-dashed border-gray-400 text-heading">
                    <table class="w-full">
                        <tbody>
                            <tr>
                                <td class="pt-1 pb-1 pr-1"> {{ $t('label.order_type') }}: {{
                                    enums.orderTypeEnumArray[order.order_type] }}</td>
                            </tr>
                            <tr>
                                <td class="pt-1 pb-1 pr-1 align-top text-start">{{ $t('label.payment_type') }}: {{
                                    posPaymentMethodEnumArray[order.pos_payment_method] }}</td>
                                <td class="pt-1 pb-1 text-end" v-if="effectiveCashBack > 0">
                                    <div>{{ $t('label.cash') }}: {{ order.pos_received_currency_amount }}</div>
                                    <span>{{ $t('label.change') }} : {{ formatCurrency(effectiveCashBack) }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <h4 v-if="order.token"
                    class="py-2 capitalize text-xl font-bold text-center border-b border-dashed border-gray-400">
                    {{ $t('label.token') }} #{{ order.token }}
                </h4>
                <div class="text-center pt-2 pb-4">
                    <p class="text-[11px] leading-[14px] capitalize text-heading">
                        {{ $t('message.thank_you') }}
                    </p>
                    <p class="text-[11px] leading-[14px] capitalize text-heading">
                        {{ $t('message.please_come_again') }}
                    </p>
                </div>
                <div class="text-center pt-2">
                    <p style="font-size: 11px; font-weight: normal; margin: 0; padding: 0; color: #6E7191;">
                        {{ $t('label.powered_by') }} {{ branch.name }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import displayModeEnum from "../../../enums/modules/displayModeEnum";
import posPaymentMethodEnum from "../../../enums/modules/posPaymentMethodEnum";
import OrderTypeEnum from "../../../enums/modules/orderTypeEnum";

export default {
    name: "PosOrderReceiptComponent",
    props: {
        order: Object
    },
    data() {
        return {
            posPaymentMethodEnumArray: {
                [posPaymentMethodEnum.CASH]: this.$t("label.cash"),
                [posPaymentMethodEnum.CARD]: this.$t("label.card"),
                [posPaymentMethodEnum.MOBILE_BANKING]: this.$t("label.mobile_banking"),
                [posPaymentMethodEnum.OTHER]: this.$t("label.other"),
            },
            orderTypeEnum: OrderTypeEnum,
            enums: {
                orderTypeEnumArray: {
                    [OrderTypeEnum.DELIVERY]: this.$t("label.delivery"),
                    [OrderTypeEnum.TAKEAWAY]: this.$t("label.takeaway"),
                    [OrderTypeEnum.DINING_TABLE]: this.$t("label.dining_table")
                }
            }
        }
    },
    computed: {
        company: function () {
            return this.$store.getters['company/lists'];
        },
        branch: function () {
            return this.$store.getters['backendGlobalState/branchShow'];
        },
        orderItems: function () {
            return this.$store.getters['posOrder/orderItems'];
        },
        direction: function () {
            return this.$store.getters['frontendLanguage/show'].display_mode === displayModeEnum.RTL ? 'rtl' : 'ltr';
        },
        effectiveCashBack: function () {
            // cash_back_amount = pos_received - total (total already includes round_off)
            const cashBack = parseFloat(this.order.cash_back_amount) || 0;
            return cashBack > 0.001 ? cashBack : 0;
        },
    },
    methods: {
        formatCurrency(amount) {
            const setting = this.$store.getters['frontendSetting/lists'];
            const symbol = setting?.site_default_currency_symbol || '';
            const decimals = setting?.site_digit_after_decimal_point ?? 2;
            const position = setting?.site_currency_position || 'left';
            const formatted = parseFloat(amount).toFixed(decimals);
            return position === 'right' ? `${formatted}${symbol}` : `${symbol}${formatted}`;
        }
    },
    mounted() {
        this.$store.dispatch("company/lists").then().catch();
    }
}
</script>

<style scoped>
@media print {
    @page {
        size: 80mm auto;
        margin: 0 !important;
    }
    html, body {
        margin: 0 !important;
        padding: 0 !important;
    }
    #print {
        margin: 0 10px !important;
        padding: 2px 0 10px 0 !important;
        width: 100% !important;
        max-width: 80mm !important;
        box-sizing: border-box !important;
    }
}
</style>