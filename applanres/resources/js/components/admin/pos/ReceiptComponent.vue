<template>
    <div id="receiptModal" class="modal">
        <div class="modal-dialog max-w-[340px] rounded-none" id="print" :dir="direction">
            <div class="modal-header hidden-print">
                <button type="button" @click="reset"
                    class="modal-close flex items-center justify-center gap-1.5 py-2 px-4 rounded bg-[#FB4E4E]">
                    <i class="lab lab-back-bold lab-font-size-16 text-white"></i>
                    <span class="text-xs leading-5 capitalize text-white">{{ $t('button.close') }}</span>
                </button>
                <div class="flex items-center gap-2">
                    <!-- <button type="button" @click="shareInvoice" style="background-color: #4285F4;"
                        class="flex items-center justify-center gap-1.5 py-2 px-4 rounded">
                        <i class="lab lab-send-bold lab-font-size-16 text-white"></i>
                        <span class="text-xs leading-5 capitalize text-white">Share</span>
                    </button> -->
                    <button type="button" @click="handlePrint" id="print-invoice-btn"
                        class="flex items-center justify-center gap-1.5 py-2 px-4 rounded bg-[#1AB759]">
                        <i class="lab lab-print-bold lab-font-size-16 text-white"></i>
                        <span class="text-xs leading-5 capitalize text-white">{{ $t('button.print_invoice') }}</span>
                    </button>
                    <button v-if="order.order_type === orderTypeEnum.DELIVERY || order.order_type === orderTypeEnum.TAKEAWAY"
                        type="button" @click="handlePrintPlusKot" id="print-plus-kot-btn"
                        class="flex items-center justify-center gap-1.5 py-2 px-4 rounded"
                        style="background-color: #4F46E5; color: #ffffff;">
                        <i class="lab lab-print-bold lab-font-size-16 text-white"></i>
                        <span class="text-xs leading-5 capitalize text-white">Bill & KOT</span>
                    </button>
                    <!-- Hidden print button for browser print fallback -->
                    <button type="button" v-print="printObj" id="hidden-print-btn" class="hidden"></button>
                </div>
            </div>
            <div class="modal-body">
                <div id="invoice-print-area">
                    <div class="text-center pb-2">
                        <h3 class="text-2xl font-bold mb-1">{{ branch.name }}</h3>
                        <h4 class="text-sm font-normal">{{ branch.address }}</h4>
                        <h5 class="text-sm font-normal">Tel: {{ branch.phone }}</h5>
                    </div>

                    <table class="w-full my-1.5">
                        <tbody>
                            <tr>
                                <td class="text-xs text-left py-0.5 text-heading">
                                    {{ $t('button.order') }} #{{ order.order_serial_no }}
                                    <span v-if="order.kot_token_no || order.token"> | Token No: {{ order.kot_token_no || order.token }}</span>
                                </td>
                                <td class="text-xs text-right py-0.5 text-heading font-semibold capitalize">
                                    {{ enums.orderTypeEnumArray[order.order_type] }}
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
                                    <p class="text-xs leading-5 text-heading">
                                        {{ item.total_without_tax_currency_price || formatCurrency(item.total_price) }}
                                    </p>
                                </div>
                                <p v-if="item.item_variations && Object.keys(item.item_variations).length !== 0"
                                    class="text-xs leading-5 font-normal text-heading max-w-[200px]">
                                    <span v-for="(variation, index) in item.item_variations">
                                        {{ variation.variation_name }}: {{ variation.name }}
                                        <span v-if="index + 1 < Object.keys(item.item_variations).length">, </span>
                                    </span>
                                </p>
                                <p v-if="item.item_extras && item.item_extras.length > 0"
                                    class="text-xs leading-5 font-normal text-heading max-w-[200px]">
                                    {{ $t('label.extras') }}:
                                    <span v-for="(extra, index) in item.item_extras">
                                        {{ extra.name }}
                                        <span v-if="index + 1 < item.item_extras.length">, </span>
                                    </span>
                                </p>
                                <p v-if="item.instruction" class="text-xs leading-5 font-normal text-heading max-w-[200px] italic">
                                    Inst: {{ item.instruction }}
                                </p>

                                <div class="flex items-center justify-between" v-if="item.tax_rate > 0">
                                    <p class="text-xs leading-5 font-normal text-heading">
                                        {{ item.tax_name }} ({{ item.tax_currency_rate }} {{ item.tax_type }})
                                    </p>
                                    <p class="text-xs leading-5 font-normal text-heading">
                                        {{ item.tax_currency_amount }}
                                    </p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div class="py-2 pl-7 border-b border-dashed border-gray-400">
                    <table class="w-full">
                        <tbody>
                            <tr>
                                <td class="text-xs text-left py-0.5 uppercase text-heading">{{ $t('label.subtotal') }}:</td>
                                <td class="text-xs text-right py-0.5 text-heading">
                                    {{ order.subtotal_without_tax_currency_price || formatCurrency(order.subtotal) }}
                                </td>
                            </tr>
                            <tr>
                                <td class="text-xs text-left py-0.5 uppercase text-heading">
                                    {{ $t('label.total_tax') }}:
                                </td>
                                <td class="text-xs text-right py-0.5 text-heading">
                                    {{ order.total_tax_currency_price || formatCurrency(order.total_tax || 0) }}
                                </td>
                            </tr>
                            <tr v-if="order.round_off">
                                <td class="text-xs text-left py-0.5 uppercase text-heading">{{ $t('label.round_off') ?? 'ROUND-OFF' }}:
                                </td>
                                <td class="text-xs text-right py-0.5 text-heading">{{ order.round_off_currency_price ?? formatCurrency(order.round_off) }}
                                </td>
                            </tr>
                            <tr v-if="order.discount > 0">
                                <td class="text-xs text-left py-0.5 uppercase text-heading">
                                    {{ $t('label.discount') }}:
                                </td>
                                <td class="text-xs text-right py-0.5 text-heading">
                                    {{ order.discount_currency_price || formatCurrency(order.discount) }}
                                </td>
                            </tr>
                            <tr>
                                <td class="text-xs text-left py-0.5 font-bold uppercase text-heading">
                                    {{ $t('label.total') }}:
                                </td>
                                <td class="text-xs text-right py-0.5 font-bold text-heading">
                                    {{ order.total_currency_price || formatCurrency(order.total) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="text-xs py-2 border-b border-dashed border-gray-400">
                    <table class="w-full">
                        <tbody>
                            <tr>
                                <td class="pt-1 pb-1 pr-1 align-top text-start">
                                    {{ $t('label.order_type') }}:
                                    <span>
                                        {{ enums.orderTypeEnumArray[order.order_type] }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td class="pt-1 pb-1 pr-1 align-top text-start" v-if="order.payments && order.payments.length > 0">
                                    {{ $t('label.payment_type') }}:
                                    <div v-for="payment in order.payments" :key="payment.id">
                                        {{ posPaymentMethodEnumArray[payment.payment_method] || 'Other' }}: {{ payment.amount }}
                                    </div>
                                </td>
                                <td class="pt-1 pb-1 pr-1 align-top text-start" v-else>{{ $t('label.payment_type') }}: {{
                                    posPaymentMethodEnumArray[order.pos_payment_method] }}</td>
                                <td class="pt-1 pb-1 text-end" v-if="effectiveCashBack > 0">
                                    <div>{{ $t('label.cash') }}: {{ order.pos_received_currency_amount }}</div>
                                    <span>{{ $t('label.change') }} : {{ formatCurrency(effectiveCashBack) }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="text-center pt-2 pb-4 border-b border-dashed border-gray-400">
                    <p class="text-[11px] leading-[14px] capitalize text-heading">{{ $t('message.thank_you') }}</p>
                </div>

                <div class="flex flex-col items-end pt-2">
                    <h5 class="text-[8px] font-normal text-left w-[46px] leading-[10px]">
                        {{ $t('label.powered_by') }}
                    </h5>
                    <h6 class="text-xs font-normal leading-4">{{ branch.name }}</h6>
                </div>
                </div>

                <!-- K.O.T Section for Delivery & Takeaway orders -->
                <div v-if="order.order_type === orderTypeEnum.DELIVERY || order.order_type === orderTypeEnum.TAKEAWAY" id="kot-print-area" class="mt-4 pt-4 border-t border-dashed border-gray-400">
                    <div class="text-center pb-2 border-b border-dashed border-gray-400 mb-2">
                        <span class="text-lg font-bold uppercase inline-block">K.O.T</span>
                        <span v-if="order.kot_token_no" class="text-sm font-semibold inline-block">&nbsp;|&nbsp;Token No: {{ order.kot_token_no }}</span>
                        <span class="text-sm font-semibold inline-block">
                            &nbsp;|&nbsp;Type: {{ enums.orderTypeEnumArray[order.order_type] }}
                            <span v-if="order.order_type === orderTypeEnum.DELIVERY && (order.pos_payment_note === 'zomato' || order.pos_payment_note === 'swiggy' || order.pos_payment_note === 'Zomato' || order.pos_payment_note === 'Swiggy')" class="capitalize">
                                ({{ order.pos_payment_note }})
                            </span>
                        </span>
                    </div>
                    
                    <table class="w-full my-1.5">
                        <tbody>
                            <tr>
                                <td class="text-xs text-left py-0.5 text-heading font-semibold">Order #{{ order.order_serial_no }}</td>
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
                                <th scope="col" class="py-1 font-normal text-xs capitalize text-left text-heading">
                                    {{ $t('label.item_description') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="border-b border-dashed border-gray-400">
                            <tr v-if="orderItems.length > 0" v-for="item in orderItems" :key="'kot-' + item.id">
                                <td class="text-left font-bold align-top py-1 text-sm">
                                    {{ item.quantity }}
                                </td>
                                <td class="text-left font-normal align-top py-1 text-sm">
                                    <h4 class="font-bold capitalize">{{ item.item_name }}</h4>
                                    <p v-if="item.item_variations && Object.keys(item.item_variations).length !== 0" class="text-xs leading-5 font-normal text-heading max-w-[200px]">
                                        <span v-for="(variation, index) in item.item_variations">
                                            {{ variation.variation_name }}: {{ variation.name }}
                                            <span v-if="index + 1 < Object.keys(item.item_variations).length">, </span>
                                        </span>
                                    </p>
                                    <p v-if="item.item_extras && item.item_extras.length > 0" class="text-xs leading-5 font-normal text-heading max-w-[200px]">
                                        {{ $t('label.extras') }}:
                                        <span v-for="(extra, index) in item.item_extras">
                                            {{ extra.name }}
                                            <span v-if="index + 1 < item.item_extras.length">, </span>
                                        </span>
                                    </p>
                                    <p v-if="item.instruction" class="text-xs leading-5 font-normal text-heading max-w-[200px] italic">
                                        Inst: {{ item.instruction }}
                                    </p>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="mt-2 pt-2 border-t border-dashed border-gray-400 text-xs">
                        <table class="w-full">
                            <tbody>
                                <tr>
                                    <td class="text-xs text-left py-0.5 font-bold uppercase text-heading">Payment Type:</td>
                                    <td class="text-xs text-right py-0.5 text-heading font-semibold">
                                        <span v-if="order.payments && order.payments.length > 0">
                                            <span v-for="(payment, idx) in order.payments" :key="payment.id">
                                                {{ posPaymentMethodEnumArray[payment.payment_method] || 'Other' }}<span v-if="idx + 1 < order.payments.length">, </span>
                                            </span>
                                        </span>
                                        <span v-else>{{ posPaymentMethodEnumArray[order.pos_payment_method] || 'Cash' }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-xs text-left py-0.5 font-bold uppercase text-heading">Total Amount:</td>
                                    <td class="text-xs text-right py-0.5 text-heading font-bold">{{ order.total_currency_price || formatCurrency(order.total) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import print from "vue3-print-nb";
import appService from "../../../services/appService";
import displayModeEnum from "../../../enums/modules/displayModeEnum";
import posPaymentMethodEnum from "../../../enums/modules/posPaymentMethodEnum";
import orderTypeEnum from "../../../enums/modules/orderTypeEnum";
import RawBTService from "../../../services/RawBTService";

export default {
    name: "ReceiptComponent",
    props: {
        order: Object
    },
    data() {
        return {
            printObj: {
                id: "print",
                popTitle: this.$t("menu.order_receipt"),
                closeCallback: (vue) => {
                    this.reset();
                }
            },
            posPaymentMethodEnumArray: {
                [posPaymentMethodEnum.CASH]: this.$t("label.cash"),
                [posPaymentMethodEnum.CARD]: this.$t("label.card"),
                [posPaymentMethodEnum.MOBILE_BANKING]: this.$t("label.mobile_banking"),
                [posPaymentMethodEnum.OTHER]: this.$t("label.other"),
            },
            orderTypeEnum: orderTypeEnum,
            enums: {
                orderTypeEnumArray: {
                    [orderTypeEnum.TAKEAWAY]: this.$t("label.takeaway"),
                    [orderTypeEnum.DINING_TABLE]: this.$t("label.dining_table"),
                    [orderTypeEnum.DELIVERY]: this.$t("label.delivery")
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
    watch: {
        order: {
            handler(newVal) {
                if (newVal && Object.keys(newVal).length > 0) {
                    this.$nextTick(() => {
                        const modal = document.getElementById('receiptModal');
                        if (modal) {
                            modal.classList.remove('active');
                        }
                        document.body.style.overflowY = "auto";
                    });
                }
            },
            deep: true
        }
    },
    mounted() {
        this.$store.dispatch("company/lists").then().catch();
    },
    methods: {
        reset: function () {
            appService.modalHide();
        },

        shareInvoice: function () {
            const url = window.location.origin + '/invoice/' + this.order.order_serial_no;

            let itemDetails = '';
            if (this.orderItems && this.orderItems.length > 0) {
                const itemStrings = this.orderItems.map(item => {
                    let desc = `${item.quantity}x ${item.item_name}`;
                    if (item.item_variations && Object.keys(item.item_variations).length !== 0) {
                        const vars = Object.values(item.item_variations).map(v => `${v.variation_name}: ${v.name}`).join(', ');
                        desc += ` (${vars})`;
                    }
                    if (item.item_extras && item.item_extras.length > 0) {
                        const extras = item.item_extras.map(e => e.name).join(', ');
                        desc += ` [+ ${extras}]`;
                    }
                    return desc;
                });
                itemDetails = ` Items: ` + itemStrings.join(', ') + `.`;
            }

            const message = `${this.$t('message.thank_you')} ${this.company.company_name}. ${this.$t('label.order_id')}: #${this.order.order_serial_no}. ${this.$t('menu.order_receipt')}:${itemDetails} `;

            if (navigator.share) {
                navigator.share({
                    title: this.company.name + ' Invoice',
                    text: message,
                    url: url
                }).catch((error) => console.log('Error sharing', error));
            } else {
                const whatsappUrl = `https://wa.me/?text=${encodeURIComponent(message + ' ' + url)}`;
                window.open(whatsappUrl, '_blank');
            }
        },
        formatCurrency(amount) {
            const setting = this.$store.getters['frontendSetting/lists'];
            return appService.currencyFormat(amount, setting.site_digit_after_decimal_point, setting.site_default_currency_symbol, setting.site_currency_position);
        },
        async handlePrint() {
            if (this.order && this.order.id) {
                RawBTService.printInvoice(this.order.id, () => {
                    const fallbackBtn = document.getElementById('hidden-print-btn');
                    if (fallbackBtn) {
                        fallbackBtn.click();
                    }
                });
            }
        },
        handlePrintPlusKot() {
            if (this.order && this.order.id) {
                RawBTService.printInvoiceAndKOT(this.order.id);
            }
        }
    },
    directives: {
        print
    },
}
</script>
<style scoped>
#receiptModal {
    opacity: 0 !important;
    visibility: hidden !important;
    pointer-events: none !important;
    position: fixed !important;
    left: -9999px !important;
}

@media print {
    @page {
        size: 80mm auto;
        margin: 0 !important;
    }
    html, body {
        margin: 0 !important;
        padding: 0 !important;
    }
    * {
        box-sizing: border-box !important;
    }
    #receiptModal {
        opacity: 1 !important;
        visibility: visible !important;
        pointer-events: auto !important;
        position: static !important;
    }
    .hidden-print {
        display: none !important;
    }
    #print {
        margin: 0 auto !important;
        padding: 0 10px 10px 10px !important;
        width: 80mm !important;
        max-width: 80mm !important;
        box-sizing: border-box !important;
    }
}
</style>