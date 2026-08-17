<template>
    <div id="split-payment-modal" class="modal">
        <div class="modal-dialog max-w-[460px] w-full">
            <div class="modal-header pb-3 border-b border-[#D9DBE9]">
                <h3 class="capitalize font-medium">Split Payment</h3>
                <button class="modal-close fa-regular fa-circle-xmark" @click="cancel"></button>
            </div>
            <div class="modal-body">

                <!-- Bill Amount Banner -->
                <div class="flex justify-between items-center h-12 w-full rounded-lg py-1.5 px-3 bg-[#F7F7FC] mb-4">
                    <span class="text-sm font-normal text-[#2E2F38]">Bill Amount</span>
                    <span class="text-primary text-base font-medium">
                        {{ currencyFormat(billAmount) }}
                    </span>
                </div>

                <!-- Payment method rows -->
                <div class="flex flex-col gap-3 mb-4">
                    <div
                        v-for="method in splitMethods"
                        :key="method.id"
                        class="flex items-center gap-3"
                    >
                        <label class="w-36 text-sm font-medium text-[#374151] shrink-0">
                            {{ method.label }}
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            v-model.number="method.amount"
                            :placeholder="'0'"
                            class="flex-1 h-10 rounded-lg border py-1.5 px-3 border-[#D9DBE9] text-sm text-black focus:border-primary focus:outline-none"
                        >
                    </div>
                </div>

                <!-- Totals -->
                <div class="border-t border-[#EFF0F6] pt-3 flex flex-col gap-2 mb-4">
                    <div class="flex justify-between text-sm font-medium">
                        <span class="text-gray-500">Entered Total</span>
                        <span class="font-bold text-gray-800">{{ currencyFormat(enteredTotal) }}</span>
                    </div>
                    <div class="flex justify-between text-sm font-medium">
                        <span class="text-gray-500">Bill Amount</span>
                        <span class="font-bold text-gray-800">{{ currencyFormat(billAmount) }}</span>
                    </div>
                    <!-- Balance indicator -->
                    <div class="flex justify-between items-center text-sm font-semibold mt-1">
                        <span>Balance</span>
                        <span
                            :class="{
                                'text-green-600': isBalanced,
                                'text-red-500': !isBalanced
                            }"
                        >
                            <template v-if="isBalanced">✓ Balanced</template>
                            <template v-else>{{ currencyFormat(Math.abs(difference)) }} {{ difference > 0 ? 'short' : 'over' }}</template>
                        </span>
                    </div>
                </div>

                <!-- Validation error -->
                <div v-if="validationError" class="mb-3 px-3 py-2 bg-red-50 border border-red-200 rounded text-sm text-red-600">
                    {{ validationError }}
                </div>

                <!-- Actions -->
                <div class="flex gap-3">
                    <button
                        type="button"
                        @click="cancel"
                        class="flex-1 rounded-3xl text-sm py-2 px-6 font-medium border border-gray-300 text-gray-600 bg-white"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        @click="save"
                        :disabled="!isBalanced"
                        class="flex-1 rounded-3xl text-sm py-2 px-6 font-medium text-white"
                        :class="isBalanced ? 'bg-primary cursor-pointer' : 'bg-gray-300 cursor-not-allowed'"
                    >
                        Save
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import appService from "../../../services/appService";
import alertService from "../../../services/alertService";
import posPaymentMethodEnum from "../../../enums/modules/posPaymentMethodEnum";

export default {
    name: "SplitPaymentModal",
    props: {
        billAmount: {
            type: Number,
            default: 0
        },
        setting: {
            type: Object,
            default: () => ({})
        }
    },
    emits: ['save', 'cancel'],
    data() {
        return {
            validationError: '',
            splitMethods: [
                { id: posPaymentMethodEnum.CASH, label: 'Cash', amount: 0 },
                { id: posPaymentMethodEnum.CARD, label: 'Debit Card', amount: 0 },
                { id: posPaymentMethodEnum.MOBILE_BANKING, label: 'UPI / QR', amount: 0 },
                { id: posPaymentMethodEnum.OTHER, label: 'Credit Card', amount: 0 },
            ]
        };
    },
    computed: {
        enteredTotal() {
            return this.splitMethods.reduce((sum, m) => sum + (parseFloat(m.amount) || 0), 0);
        },
        difference() {
            // positive = user entered less than bill (short), negative = over
            return this.billAmount - this.enteredTotal;
        },
        isBalanced() {
            return Math.abs(this.difference) < 0.01;
        }
    },
    watch: {
        billAmount(newVal) {
            // Reset amounts when bill amount changes
            this.resetAmounts();
        }
    },
    methods: {
        currencyFormat(amount) {
            if (this.setting && this.setting.site_default_currency_symbol) {
                return appService.currencyFormat(
                    amount,
                    this.setting.site_digit_after_decimal_point,
                    this.setting.site_default_currency_symbol,
                    this.setting.site_currency_position
                );
            }
            return parseFloat(amount || 0).toFixed(2);
        },
        resetAmounts() {
            this.splitMethods.forEach(m => m.amount = 0);
            this.validationError = '';
        },
        cancel() {
            this.resetAmounts();
            this.$emit('cancel');
            appService.modalHide('#split-payment-modal');
        },
        save() {
            this.validationError = '';

            if (!this.isBalanced) {
                this.validationError = `Payment total must equal bill amount. Difference: ${this.currencyFormat(Math.abs(this.difference))}`;
                alertService.error(this.validationError);
                return;
            }

            const payments = this.splitMethods
                .filter(m => parseFloat(m.amount) > 0)
                .map(m => ({
                    payment_method: m.id,
                    amount: parseFloat(m.amount),
                    transaction_no: null
                }));

            if (payments.length === 0) {
                this.validationError = 'Please enter at least one payment amount.';
                alertService.error(this.validationError);
                return;
            }

            this.$emit('save', payments);
            appService.modalHide('#split-payment-modal');
        },
        open() {
            this.resetAmounts();
            appService.modalShow('#split-payment-modal');
        }
    }
};
</script>
