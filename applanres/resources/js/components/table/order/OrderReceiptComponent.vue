<template>
    <button type="button" v-print="printObj"
        class="flex w-full items-center justify-center gap-2 px-4 py-3.5 rounded-full shadow-db-card bg-[#1AB759]">
        <i class="lab lab-printer-line text-base font-medium text-white"></i>
        <span class="text-base font-medium capitalize text-white"> {{ $t('button.print_invoice') }}</span>
    </button>
    
    <div v-if="orderBranch && orderBranch.google_review_url" class="mt-4 flex flex-col items-center justify-center p-4 bg-white rounded-2xl shadow-xs border border-gray-100">
        <span class="text-xs font-semibold mb-2 text-gray-500 uppercase tracking-wide">Scan for Payment / Feedback</span>
        <img :src="orderBranch.google_review_url" class="w-48 h-48 object-contain rounded-lg shadow-sm" alt="Payment/Feedback QR" />
    </div>

    <div id="receipt" class="modal">
        <div class="modal-dialog max-w-[340px] rounded-none" id="print" :dir="direction">
            <div class="modal-body">
                <div class="text-center pb-3.5 border-b border-dashed border-gray-400">
                    <h3 class="text-2xl font-bold mb-1">{{ orderBranch.name }}</h3>
                    <h4 class="text-sm font-normal">{{ orderBranch.address }}</h4>
                    <h5 class="text-sm font-normal">Tel: {{ orderBranch.phone }}</h5>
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
                            <th scope="col" class="py-1 font-normal text-xs capitalize text-left text-heading w-8">
                                {{ $t('label.qty') }}
                            </th>
                            <th scope="col"
                                class="py-1 font-normal text-xs capitalize flex items-center justify-between text-heading">
                                <span>{{ $t('label.item_description') }}</span>
                                <span>{{ $t('label.price') }}</span>
                            </th>
                        </tr>
                    </thead>

                    <tbody class="border-b border-dashed border-gray-400">
                        <tr v-if="orderItems.length > 0" v-for="item in orderItems" :key="item">
                            <td class="text-left font-normal align-top py-1">
                                <p class="text-xs leading-5 text-heading">{{ item.quantity }}</p>
                            </td>
                            <td class="text-left font-normal align-top py-1">
                                <div class="flex items-center justify-between">
                                    <h4 class="text-sm font-normal capitalize">{{ item.item_name }}</h4>
                                    <p class="text-xs leading-5 text-heading">{{ item.total_without_tax_currency_price }}
                                    </p>
                                </div>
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
                                <p v-if="item.instruction" class="text-xs leading-5 font-normal text-heading max-w-[200px]">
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
                        </tr>
                    </tbody>
                </table>

                <div class="py-2 pl-7">
                    <table class="w-full">
                        <tbody>
                            <tr>
                                <td class="text-xs text-left py-0.5 uppercase text-heading">{{ $t('label.subtotal') }}:</td>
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
                            <tr v-if="order.round_off">
                                <td class="text-xs text-left py-0.5 uppercase text-heading">{{ $t('label.round_off') ?? 'ROUND-OFF' }}:
                                </td>
                                <td class="text-xs text-right py-0.5 text-heading">{{ order.round_off_currency_price ?? order.round_off }}
                                </td>
                            </tr>
                            <tr v-if="order.discount > 0">
                                <td class="text-xs text-left py-0.5 uppercase text-heading">
                                    {{ $t('label.discount') }}:
                                </td>
                                <td class="text-xs text-right py-0.5 text-heading">
                                    {{ order.discount_currency_price }}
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

                <div class="text-xs py-1 border-t border-b border-dashed border-gray-400 text-heading">
                    <table>
                        <tbody>
                            <tr>
                                <td class="pt-1 pb-1 pr-1"> {{ $t('label.order_type') }}:</td>
                                <td class="pt-1 pb-1">{{ enums.orderTypeEnumArray[order.order_type] }}</td>
                            </tr>
                            <tr>
                                <td class="pt-1 pb-1 pr-1">{{ $t('label.payment_type') }}:</td>
                                <td v-if="order.transaction" class="pt-1 pb-1">{{ order.transaction.payment_method }}</td>
                                <td v-else-if="order.pos_payment_method === 1" class="pt-1 pb-1">Cash</td>
                                <td v-else-if="order.pos_payment_method === 2" class="pt-1 pb-1">Card</td>
                                <td v-else-if="order.pos_payment_method === 3" class="pt-1 pb-1">UPI/QR</td>
                                <td v-else-if="order.pos_payment_method === 4" class="pt-1 pb-1">Other</td>
                                <td v-else-if="paymentMethod === 'cash'" class="pt-1 pb-1">Cash</td>
                                <td v-else-if="paymentMethod === 'card'" class="pt-1 pb-1">Card</td>
                                <td v-else-if="paymentMethod === 'upi'" class="pt-1 pb-1">UPI/QR</td>
                                <td v-else class="pt-1 pb-1">{{ enums.paymentTypeEnumArray[order.payment_method] }}</td>
                            </tr>
                            <tr>
                                <td class="pt-1 pb-1 pr-1">{{ $t('label.delivery_time') }}:</td>
                                <td class="pt-1 pb-1">{{ order.delivery_time }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="orderBranch && orderBranch.google_review_url" class="text-center pt-2 pb-2 flex flex-col items-center justify-center border-t border-b border-dashed border-gray-400 my-2">
                    <p class="text-[10px] leading-[12px] font-semibold text-heading mb-1">Scan for Payment / Feedback</p>
                    <img :src="orderBranch.google_review_url" class="w-24 h-24 object-contain mx-auto" alt="QR" />
                </div>

                <div class="text-center pt-2 pb-4">
                    <p class="text-[11px] leading-[14px] capitalize text-heading">{{ $t('message.thank_you') }}</p>
                </div>

                <div class="flex flex-col items-end">
                    <h5 class="text-[8px] font-normal text-left w-[46px] leading-[10px]">
                        {{ $t('label.powered_by') }}
                    </h5>
                    <h6 class="text-xs font-normal leading-4">{{ orderBranch.name }}</h6>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import print from "vue3-print-nb";
import orderTypeEnum from "../../../enums/modules/orderTypeEnum";
import paymentTypeEnum from "../../../enums/modules/paymentTypeEnum";
import displayModeEnum from "../../../enums/modules/displayModeEnum";

export default {
    name: "OrderReceiptComponent",
    props: {
        order: Object,
        orderItems: Object,
        orderUser: Object,
        orderBranch: Object
    },
    directives: {
        print
    },
    data() {
        return {
            loading: {
                isActive: false
            },
            printObj: {
                id: "print",
                popTitle: this.$t("menu.order_receipt"),
            },
            enums: {
                orderTypeEnum: orderTypeEnum,
                orderTypeEnumArray: {
                    [orderTypeEnum.DELIVERY]: this.$t("label.delivery"),
                    [orderTypeEnum.TAKEAWAY]: this.$t("label.takeaway"),
                    [orderTypeEnum.DINING_TABLE]: this.$t("label.dining_table")
                },
                paymentTypeEnumArray: {
                    [paymentTypeEnum.CASH_ON_DELIVERY]: this.$t("label.cash_card")
                }
            }
        }
    },

    computed: {
        setting: function () {
            return this.$store.getters['frontendSetting/lists'];
        },
        direction: function () {
            return this.$store.getters['frontendLanguage/show'].display_mode === displayModeEnum.RTL ? 'rtl' : 'ltr';
        },
        paymentMethod: function () {
            return this.$store.getters['tableCart/paymentMethod'];
        },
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
