<template>
    <Teleport to="body">
        <div id="tableOrderItemEditModal" class="modal ff-modal active">
            <div class="modal-dialog max-w-[500px] max-h-[90vh]" v-if="orderItem">
                <div class="modal-header">
                    <h3 class="modal-title">Edit Item: {{ orderItem.item_name }}</h3>
                    <button type="button" class="modal-close lab-close-circle-line font-fill-danger lab-font-size-24" @click="closeModal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="flex flex-col gap-4">
                        <div>
                            <label class="text-sm font-medium block mb-2">Quantity</label>
                            <div class="flex items-center gap-4">
                                <button @click.prevent="decrement" class="w-8 h-8 flex items-center justify-center bg-gray-200 hover:bg-gray-300 rounded text-xl transition-colors">-</button>
                                <span class="text-lg font-medium w-8 text-center">{{ form.quantity }}</span>
                                <button @click.prevent="increment" class="w-8 h-8 flex items-center justify-center bg-gray-200 hover:bg-gray-300 rounded text-xl transition-colors">+</button>
                            </div>
                        </div>
                        <div>
                            <label class="text-sm font-medium block mb-2">Note / Instruction</label>
                            <textarea v-model="form.instruction" class="w-full h-20 px-3 py-2 rounded-lg border border-[#D9DBE9] text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary" placeholder="Any instruction..."></textarea>
                        </div>
                        <div>
                            <label class="text-sm font-medium block mb-2" style="color:#FB4E4E">Reason for Modification/Removal (Required for Remove or Quantity Decrease)</label>
                            <textarea v-model="form.reason" class="w-full h-20 px-3 py-2 rounded-lg border border-[#D9DBE9] text-sm focus:outline-none" style="outline-color:#FB4E4E" placeholder="Why are you removing/editing this item?"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer gap-3 justify-between">
                    <button type="button" @click.prevent="removeItem" class="h-10 px-5 rounded-lg text-white text-sm font-medium transition-colors" style="background-color:#FB4E4E" onmouseover="this.style.backgroundColor='#e03a3a'" onmouseout="this.style.backgroundColor='#FB4E4E'">
                        Remove Item
                    </button>
                    <button type="button" @click.prevent="closeModal" class="h-10 px-5 rounded-lg border border-primary text-primary text-sm font-medium hover:bg-blue-50 transition-colors">
                        Cancel
                    </button>
                    <button type="button" @click.prevent="saveChanges" class="h-10 px-5 rounded-lg bg-primary text-white text-sm font-medium hover:bg-blue-700 transition-colors">
                        Save Changes
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script>
import alertService from "../../../services/alertService";
import axios from 'axios';

export default {
    name: "TableOrderItemEditModal",
    props: {
        orderItem: {
            type: Object,
            required: false
        }
    },
    data() {
        return {
            form: {
                quantity: 1,
                instruction: '',
                reason: ''
            }
        }
    },
    watch: {
        orderItem: {
            handler(newVal) {
                if (newVal) {
                    this.form.quantity = newVal.quantity;
                    this.form.instruction = newVal.instruction || '';
                    this.form.reason = '';
                }
            },
            immediate: true
        }
    },
    methods: {
        increment() {
            this.form.quantity++;
        },
        decrement() {
            if (this.form.quantity > 1) {
                this.form.quantity--;
            }
        },
        closeModal() {
            this.$emit('close');
        },
        removeItem() {
            if (!this.form.reason) {
                alertService.error("Reason is required to remove an item.");
                return;
            }
            if (confirm("Are you sure you want to completely remove this item?")) {
                this.submitForm('remove');
            }
        },
        saveChanges() {
            const quantityChanged = this.form.quantity !== this.orderItem.quantity;
            const instructionChanged = this.form.instruction !== (this.orderItem.instruction || '');
            
            if (this.form.quantity < this.orderItem.quantity && !this.form.reason.trim()) {
                alertService.error("Reason is required when decreasing the quantity.");
                return;
            }

            if (quantityChanged || instructionChanged) {
                this.submitForm('update_quantity');
            } else {
                alertService.error("No changes made.");
            }
        },
        submitForm(action) {
            this.$store.commit('globalState/setLoading', true);
            axios.post(`/table/session/${this.orderItem.id}/update-item`, {
                action: action,
                quantity: this.form.quantity,
                reason: this.form.reason,
                instruction: this.form.instruction
            })
            .then(res => {
                this.$store.commit('globalState/setLoading', false);
                alertService.successFlip(1, "Item updated successfully");
                this.$emit('saved');
            })
            .catch(err => {
                this.$store.commit('globalState/setLoading', false);
                alertService.error(err.response?.data?.message || "Something went wrong");
            });
        }
    }
}
</script>
