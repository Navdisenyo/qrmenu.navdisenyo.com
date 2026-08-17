<template>
    <LoadingComponent :props="loading" />
    <SmModalCreateComponent :props="addButton" v-if="permissionChecker('inventory_create')" />

    <div id="modal" class="modal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3 class="modal-title">{{ $t("menu.inventory") }}</h3>
                <button class="modal-close fa-solid fa-xmark text-xl text-slate-400 hover:text-red-500"
                    @click="reset"></button>
            </div>
            <div class="modal-body">
                <form @submit.prevent="save">
                    <div class="form-row">
                        <div class="form-col-12 sm:form-col-6">
                            <label for="name" class="db-field-title required">{{ $t("label.name") }}</label>
                            <input id="name" v-model="props.form.name" type="text" class="db-field-control"
                                :class="errors.name ? 'invalid' : ''" />
                            <small class="db-field-alert" v-if="errors.name">{{ errors.name[0] }}</small>
                        </div>

                        <div class="form-col-12 sm:form-col-6">
                            <label for="sku" class="db-field-title">{{ $t("label.sku") }}</label>
                            <input id="sku" v-model="props.form.sku" type="text" class="db-field-control"
                                :class="errors.sku ? 'invalid' : ''" />
                            <small class="db-field-alert" v-if="errors.sku">{{ errors.sku[0] }}</small>
                        </div>

                        <div class="form-col-12 sm:form-col-6">
                            <label for="unit" class="db-field-title">{{ $t("label.unit") }}</label>
                            <input id="unit" v-model="props.form.unit" type="text" class="db-field-control"
                                :class="errors.unit ? 'invalid' : ''" />
                            <small class="db-field-alert" v-if="errors.unit">{{ errors.unit[0] }}</small>
                        </div>

                        <div class="form-col-12 sm:form-col-6">
                            <label for="alert_quantity" class="db-field-title">{{ $t("label.alert_quantity") }}</label>
                            <input id="alert_quantity" v-model="props.form.alert_quantity" v-on:keypress="numberOnly($event)"
                                type="text" class="db-field-control" :class="errors.alert_quantity ? 'invalid' : ''" />
                            <small class="db-field-alert" v-if="errors.alert_quantity">{{ errors.alert_quantity[0] }}</small>
                        </div>

                        <div class="form-col-12 sm:form-col-6">
                            <label for="purchase_price" class="db-field-title">{{ $t("label.purchase_price") }}</label>
                            <input id="purchase_price" v-model="props.form.purchase_price" v-on:keypress="numberOnly($event)"
                                type="text" class="db-field-control" :class="errors.purchase_price ? 'invalid' : ''" />
                            <small class="db-field-alert" v-if="errors.purchase_price">{{ errors.purchase_price[0] }}</small>
                        </div>

                        <div class="form-col-12 sm:form-col-6">
                            <label for="purchase_quantity" class="db-field-title">{{ $t("label.purchase_quantity") }}</label>
                            <input id="purchase_quantity" v-model="props.form.purchase_quantity" v-on:keypress="numberOnly($event)"
                                type="text" class="db-field-control" :class="errors.purchase_quantity ? 'invalid' : ''" />
                            <small class="db-field-alert" v-if="errors.purchase_quantity">{{ errors.purchase_quantity[0] }}</small>
                        </div>

                        <div class="form-col-12 sm:form-col-6">
                            <label for="supplier" class="db-field-title">{{ $t("label.supplier") }}</label>
                            <input id="supplier" v-model="props.form.supplier" type="text" class="db-field-control"
                                :class="errors.supplier ? 'invalid' : ''" />
                            <small class="db-field-alert" v-if="errors.supplier">{{ errors.supplier[0] }}</small>
                        </div>

                        <div class="form-col-12 sm:form-col-6" v-if="!isEditing">
                            <label for="stock_quantity" class="db-field-title">{{ $t("label.stock_quantity") }}</label>
                            <input id="stock_quantity" v-model="props.form.stock_quantity" v-on:keypress="numberOnly($event)"
                                type="text" class="db-field-control" :class="errors.stock_quantity ? 'invalid' : ''" />
                            <small class="db-field-alert" v-if="errors.stock_quantity">{{ errors.stock_quantity[0] }}</small>
                        </div>

                        <div class="form-col-12 sm:form-col-6">
                            <label class="db-field-title required" for="active">{{ $t("label.status") }}</label>
                            <div class="db-field-radio-group">
                                <div class="db-field-radio">
                                    <div class="custom-radio">
                                        <input :value="enums.statusEnum.ACTIVE" v-model="props.form.status" id="active"
                                            type="radio" class="custom-radio-field" />
                                        <span class="custom-radio-span"></span>
                                    </div>
                                    <label for="active" class="db-field-label">{{ $t("label.active") }}</label>
                                </div>
                                <div class="db-field-radio">
                                    <div class="custom-radio">
                                        <input :value="enums.statusEnum.INACTIVE" v-model="props.form.status" id="inactive"
                                            type="radio" class="custom-radio-field" />
                                        <span class="custom-radio-span"></span>
                                    </div>
                                    <label for="inactive" class="db-field-label">{{ $t("label.inactive") }}</label>
                                </div>
                            </div>
                        </div>

                        <div class="form-col-12">
                            <div class="modal-btns">
                                <button type="button" class="modal-btn-outline modal-close" @click="reset">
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
import SmModalCreateComponent from "../components/buttons/SmModalCreateComponent";
import LoadingComponent from "../components/LoadingComponent";
import statusEnum from "../../../enums/modules/statusEnum";
import alertService from "../../../services/alertService";
import appService from "../../../services/appService";

export default {
    name: "InventoryCreateComponent",
    components: { SmModalCreateComponent, LoadingComponent },
    props: ["props"],
    data() {
        return {
            loading: {
                isActive: false,
            },
            enums: {
                statusEnum: statusEnum,
            },
            errors: {},
        };
    },
    computed: {
        addButton: function () {
            return { title: this.$t("button.add_inventory") };
        },
        isEditing: function () {
            return this.$store.getters["inventory/temp"].isEditing;
        },
    },
    methods: {
        permissionChecker(e) {
            return appService.permissionChecker(e);
        },
        numberOnly: function (e) {
            return appService.floatNumber(e);
        },
        reset: function () {
            appService.modalHide();
            this.$store.dispatch("inventory/reset").then().catch();
            this.errors = {};
            this.$props.props.form = {
                name: "",
                sku: "",
                unit: "",
                stock_quantity: 0,
                alert_quantity: 0,
                purchase_price: 0,
                purchase_quantity: 0,
                supplier: "",
                status: statusEnum.ACTIVE,
            };
        },
        save: function () {
            try {
                const tempId = this.$store.getters["inventory/temp"].temp_id;
                this.loading.isActive = true;
                this.$store.dispatch("inventory/save", this.props).then(() => {
                    appService.modalHide();
                    this.loading.isActive = false;
                    alertService.successFlip(tempId === null ? 0 : 1, this.$t("menu.inventory"));
                    this.props.form = {
                        name: "",
                        sku: "",
                        unit: "",
                        stock_quantity: 0,
                        alert_quantity: 0,
                        purchase_price: 0,
                        purchase_quantity: 0,
                        supplier: "",
                        status: statusEnum.ACTIVE,
                    };
                    this.errors = {};
                }).catch((err) => {
                    this.loading.isActive = false;
                    this.errors = err.response.data.errors ?? {};
                    if (!err.response?.data?.errors && err.response?.data?.message) {
                        alertService.error(err.response.data.message);
                    }
                });
            } catch (err) {
                this.loading.isActive = false;
                alertService.error(err);
            }
        },
    },
};
</script>

