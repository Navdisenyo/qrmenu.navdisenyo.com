<template>
    <div id="payment-mode-edit" class="modal">
        <div class="modal-dialog max-w-lg">
            <div class="modal-header">
                <h3 class="modal-title">Confirm Submit</h3>
                <button class="modal-close" @click="closeModal">
                    <i class="lab lab-close"></i>
                </button>
            </div>
            <div class="modal-body">
                <form @submit.prevent="savePaymentModes">
                    <div class="row mb-4" v-for="(method, index) in paymentMethods" :key="index">
                        <label class="col-6 sm:col-4 db-field-title font-medium" :for="`payment_amount_${index}`">
                            {{ method.name }}
                        </label>
                        <div class="col-6 sm:col-8">
                            <input :id="`payment_amount_${index}`" v-model="method.amount" type="number" step="0.01" min="0" class="db-field-control" placeholder="Amount">
                        </div>
                    </div>
                    
                    <div class="row border-t pt-4">
                        <label class="col-6 sm:col-4 db-field-title font-bold">Total Payment</label>
                        <div class="col-6 sm:col-8 text-right font-bold">
                            {{ totalPayment }}
                        </div>
                    </div>
                    <div class="row pt-2 mb-4">
                        <label class="col-6 sm:col-4 db-field-title font-bold">Bill Amount</label>
                        <div class="col-6 sm:col-8 text-right font-bold">
                            {{ orderTotal }}
                        </div>
                    </div>
                    
                    <div class="flex justify-end gap-3">
                        <button type="button" class="db-btn py-2 text-white bg-red-500" @click="closeModal">CANCEL</button>
                        <button type="submit" class="db-btn py-2 text-white bg-green-500" :disabled="totalPayment !== orderTotal || loading.isActive">
                            <span v-if="loading.isActive">Saving...</span>
                            <span v-else>SUBMIT</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script>
import posPaymentMethodEnum from "../../../enums/modules/posPaymentMethodEnum";
import alertService from "../../../services/alertService";
import appService from "../../../services/appService";

export default {
    name: "PaymentModeEditComponent",
    props: {
        order: {
            type: Object,
            required: true
        }
    },
    data() {
        return {
            loading: {
                isActive: false
            },
            paymentMethods: [
                { id: posPaymentMethodEnum.CASH, name: this.$t("label.cash"), amount: '' },
                { id: posPaymentMethodEnum.CARD, name: 'CREDIT CARD', amount: '' },
                { id: posPaymentMethodEnum.MOBILE_BANKING, name: 'E-WALLET', amount: '' },
                { id: posPaymentMethodEnum.OTHER, name: 'DEBIT CARD', amount: '' },
            ],
            orderTotal: 0
        };
    },
    computed: {
        totalPayment() {
            let total = 0;
            this.paymentMethods.forEach(method => {
                if (method.amount && !isNaN(method.amount)) {
                    total += parseFloat(method.amount);
                }
            });
            return total.toFixed(2);
        }
    },
    watch: {
        order: {
            handler(newOrder) {
                if (newOrder && newOrder.id) {
                    this.orderTotal = parseFloat(newOrder.total_amount_price).toFixed(2);
                    this.resetAmounts();
                    
                    if (newOrder.payments && newOrder.payments.length > 0) {
                        newOrder.payments.forEach(split => {
                            let method = this.paymentMethods.find(m => m.id == split.payment_method);
                            if (method) {
                                method.amount = parseFloat(split.amount).toFixed(2);
                            }
                        });
                    } else if (newOrder.pos_payment_method) {
                        let method = this.paymentMethods.find(m => m.id == newOrder.pos_payment_method);
                        if (method) {
                            method.amount = this.orderTotal;
                        }
                    } else if (newOrder.payment_method == 1) { // Default Cash
                        let method = this.paymentMethods.find(m => m.id == posPaymentMethodEnum.CASH);
                        if (method) {
                            method.amount = this.orderTotal;
                        }
                    }
                }
            },
            immediate: true,
            deep: true
        }
    },
    methods: {
        resetAmounts() {
            this.paymentMethods.forEach(method => method.amount = '');
        },
        closeModal() {
            appService.modalHide('#payment-mode-edit');
        },
        savePaymentModes() {
            if (this.totalPayment !== this.orderTotal) {
                alertService.error("Total payment must equal the bill amount");
                return;
            }

            this.loading.isActive = true;
            let splits = this.paymentMethods.filter(m => m.amount && parseFloat(m.amount) > 0).map(m => {
                return {
                    payment_method: m.id,
                    amount: m.amount
                };
            });

            this.$store.dispatch('salesReport/changePaymentMethod', {
                id: this.order.id,
                splits: splits
            }).then(() => {
                this.loading.isActive = false;
                alertService.success(this.$t("message.payment_method_updated"));
                this.closeModal();
                this.$emit('updated');
            }).catch(err => {
                this.loading.isActive = false;
                alertService.error(err.response?.data?.message || err.message);
            });
        }
    }
}
</script>
