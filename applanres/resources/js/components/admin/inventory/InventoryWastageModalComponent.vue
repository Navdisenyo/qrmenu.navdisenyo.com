<template>
    <button type="button" @click="add" class="db-btn h-[37px] text-white bg-primary" v-if="permissionChecker('inventory_wastage') || permissionChecker('inventory_stock_update')">
        <i class="lab lab-add-circle-line"></i>
        <span>{{ $t("button.add_wastage") }}</span>
    </button>

    <div id="inventoryWastageModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3 class="modal-title">{{ $t("menu.add_wastage") }}</h3>
                <button class="modal-close fa-solid fa-xmark text-xl text-slate-400 hover:text-red-500"
                    @click="closeModal"></button>
            </div>
            <div class="modal-body">
                <form @submit.prevent="save">
                    <div class="form-row">
                        <div class="form-col-12">
                            <label for="inventory_id" class="db-field-title required">{{ $t("label.item") }}</label>
                            <vue-select class="db-field-control f-b-custom-select" id="inventory_id"
                                v-model="form.inventory_id" :options="inventories" label-by="name" value-by="id"
                                :closeOnSelect="true" :searchable="true" :clearOnClose="true" placeholder="--"
                                search-placeholder="--" :class="errors.inventory_id ? 'invalid' : ''" />
                            <small class="db-field-alert" v-if="errors.inventory_id">{{ errors.inventory_id[0] }}</small>
                        </div>
                        
                        <div class="form-col-12 sm:form-col-6">
                            <label for="wastage_quantity" class="db-field-title required">{{ $t("label.quantity") }}</label>
                            <input id="wastage_quantity" v-model="form.quantity" v-on:keypress="numberOnly($event)"
                                type="text" class="db-field-control" :class="errors.quantity ? 'invalid' : ''" />
                            <small class="db-field-alert" v-if="errors.quantity">{{ errors.quantity[0] }}</small>
                        </div>

                        <div class="form-col-12 sm:form-col-6">
                            <label for="reason" class="db-field-title required">{{ $t("label.reason") }}</label>
                             <vue-select class="db-field-control f-b-custom-select" id="reason"
                                v-model="form.reason" :options="reasons" label-by="name" value-by="name"
                                :closeOnSelect="true" :searchable="false" :clearOnClose="true" placeholder="--"
                                search-placeholder="--" :class="errors.reason ? 'invalid' : ''" />
                            <small class="db-field-alert" v-if="errors.reason">{{ errors.reason[0] }}</small>
                        </div>

                        <div class="form-col-12">
                            <label for="note" class="db-field-title">{{ $t("label.note") }}</label>
                            <textarea id="note" rows="2" class="db-field-control" v-model="form.note"
                                :class="errors.note ? 'invalid' : ''"></textarea>
                            <small class="db-field-alert" v-if="errors.note">{{ errors.note[0] }}</small>
                        </div>

                        <div class="form-col-12">
                            <div class="modal-btns">
                                <button type="button" class="modal-btn-outline modal-close" @click="closeModal">
                                    <i class="lab lab-close"></i>
                                    <span>{{ $t("button.close") }}</span>
                                </button>
                                <button type="submit" class="db-btn py-2 text-white bg-primary">
                                    <i class="lab lab-save"></i>
                                    <span>{{ $t("button.save") }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script>
import appService from "../../../services/appService";
import alertService from "../../../services/alertService";

export default {
    name: "InventoryWastageModalComponent",
    props: {
        props: Object
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            form: {
                inventory_id: null,
                quantity: "",
                reason: null,
                note: "",
            },
            errors: {},
            reasons: [
                { name: "Expired" },
                { name: "Damaged" },
                { name: "Cooking Loss" },
                { name: "Staff Meal" },
                { name: "Other" },
            ]
        };
    },
    computed: {
        inventories: function () {
            // Reusing inventories list from the store
            return this.$store.getters["inventory/lists"];
        }
    },
    methods: {
        permissionChecker(e) {
            return appService.permissionChecker(e);
        },
        numberOnly: function (e) {
            return appService.floatNumber(e);
        },
        add: function () {
            this.errors = {};
            this.form = {
                inventory_id: null,
                quantity: "",
                reason: null,
                note: "",
            };
            appService.modalShow("#inventoryWastageModal");
        },
        closeModal: function () {
            this.errors = {};
            appService.modalHide("#inventoryWastageModal");
        },
        save: function () {
            this.loading.isActive = true;
            this.$store.dispatch("inventory/saveWastage", {
                form: this.form,
                search: this.props.search
            }).then((res) => {
                this.loading.isActive = false;
                alertService.successFlip(1, this.$t("menu.inventory"));
                this.closeModal();
            }).catch((err) => {
                this.loading.isActive = false;
                this.errors = err.response?.data?.errors ?? {};
                if(!err.response?.data?.errors && err.response?.data?.message) {
                    alertService.error(err.response.data.message);
                }
            });
        }
    }
};
</script>
