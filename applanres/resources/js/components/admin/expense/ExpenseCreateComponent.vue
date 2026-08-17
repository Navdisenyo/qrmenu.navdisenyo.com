<template>
    <LoadingComponent :props="loading" />
    <SmModalCreateComponent :props="addButton" />

    <div id="modal" class="modal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3 class="modal-title">{{ $t("label.expense") }}</h3>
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
                            <label for="category" class="db-field-title required">Category</label>
                            <input id="category" v-model="props.form.category" type="text" class="db-field-control"
                                :class="errors.category ? 'invalid' : ''" />
                            <small class="db-field-alert" v-if="errors.category">{{ errors.category[0] }}</small>
                        </div>

                        <div class="form-col-12 sm:form-col-6">
                            <label for="amount" class="db-field-title required">Amount</label>
                            <input id="amount" v-model="props.form.amount" v-on:keypress="numberOnly($event)"
                                type="text" class="db-field-control" :class="errors.amount ? 'invalid' : ''" />
                            <small class="db-field-alert" v-if="errors.amount">{{ errors.amount[0] }}</small>
                        </div>

                        <div class="form-col-12 sm:form-col-6">
                            <label for="date" class="db-field-title required">Date</label>
                            <input id="date" v-model="props.form.date" type="date" class="db-field-control"
                                :class="errors.date ? 'invalid' : ''" />
                            <small class="db-field-alert" v-if="errors.date">{{ errors.date[0] }}</small>
                        </div>

                        <div class="form-col-12 sm:form-col-6">
                            <label for="branch_id" class="db-field-title required">Branch</label>
                            <vue-select class="db-field-control f-b-custom-select" id="branch_id"
                                v-model="props.form.branch_id" :options="branches" label-by="name" value-by="id"
                                :closeOnSelect="true" :searchable="true" :clearOnClose="true" placeholder="--" />
                            <small class="db-field-alert" v-if="errors.branch_id">{{ errors.branch_id[0] }}</small>
                        </div>

                        <div class="form-col-12">
                            <label for="notes" class="db-field-title">Notes</label>
                            <textarea id="notes" v-model="props.form.notes" rows="3" class="db-field-control"
                                :class="errors.notes ? 'invalid' : ''"></textarea>
                            <small class="db-field-alert" v-if="errors.notes">{{ errors.notes[0] }}</small>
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
import alertService from "../../../services/alertService";
import appService from "../../../services/appService";

export default {
    name: "ExpenseCreateComponent",
    components: { SmModalCreateComponent, LoadingComponent },
    props: ["props"],
    data() {
        return {
            loading: {
                isActive: false,
            },
            errors: {},
        };
    },
    computed: {
        addButton: function () {
            return { title: "Add Expense" };
        },
        branches: function () {
            return this.$store.getters["branch/lists"];
        },
        isEditing: function () {
            return this.$store.getters["expense/temp"].isEditing;
        },
    },
    mounted() {
        this.$store.dispatch("branch/lists", { paginate: 0 });
    },
    methods: {
        numberOnly: function (e) {
            return appService.floatNumber(e);
        },
        reset: function () {
            appService.modalHide();
            this.$store.dispatch("expense/reset").then().catch();
            this.errors = {};
            this.$props.props.form = {
                name: "",
                category: "",
                amount: "",
                date: new Date().toISOString().substr(0, 10),
                branch_id: null,
                notes: "",
            };
        },
        save: function () {
            try {
                const tempId = this.$store.getters["expense/temp"].temp_id;
                this.loading.isActive = true;
                this.$store.dispatch("expense/save", this.props).then(() => {
                    appService.modalHide();
                    this.loading.isActive = false;
                    alertService.successFlip(tempId === null ? 0 : 1, "Expense");
                    this.props.form = {
                        name: "",
                        category: "",
                        amount: "",
                        date: new Date().toISOString().substr(0, 10),
                        branch_id: null,
                        notes: "",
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
