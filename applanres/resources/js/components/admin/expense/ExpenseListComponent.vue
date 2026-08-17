<template>
    <LoadingComponent :props="loading" />

    <div class="db-card">
        <div class="db-card-header border-none">
            <h3 class="db-card-title">{{ $t("label.expenses") }}</h3>
            <div class="db-card-filter">
                <TableLimitComponent :method="list" :search="props.search" :page="paginationPage" />
                <ExpenseCreateComponent :props="props" />
            </div>
        </div>

        <div class="table-filter-div active">
            <form class="p-4 sm:p-5 mb-5" @submit.prevent="search">
                <div class="row">
                    <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                        <label for="search_name" class="db-field-title after:hidden">{{ $t("label.name") }}</label>
                        <input id="search_name" v-model="props.search.name" type="text" class="db-field-control" />
                    </div>
                    <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                        <label for="search_category" class="db-field-title after:hidden">Category</label>
                        <input id="search_category" v-model="props.search.category" type="text" class="db-field-control" />
                    </div>
                    <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                        <label for="search_branch_id" class="db-field-title after:hidden">Branch</label>
                        <vue-select class="db-field-control f-b-custom-select" id="search_branch_id"
                            v-model="props.search.branch_id" :options="branches" label-by="name" value-by="id"
                            :closeOnSelect="true" :searchable="true" :clearOnClose="true" placeholder="--" />
                    </div>

                    <div class="col-12">
                        <div class="flex flex-wrap gap-3 mt-4">
                            <button class="db-btn py-2 text-white bg-primary">
                                <i class="lab lab-search-line lab-font-size-16"></i>
                                <span>{{ $t("button.search") }}</span>
                            </button>
                            <button class="db-btn py-2 text-white bg-gray-600" type="button" @click="clear">
                                <i class="lab lab-cross-line-2 lab-font-size-22"></i>
                                <span>{{ $t("button.clear") }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div class="db-table-responsive">
            <table class="db-table stripe">
                <thead class="db-table-head">
                    <tr class="db-table-head-tr">
                        <th class="db-table-head-th">{{ $t("label.name") }}</th>
                        <th class="db-table-head-th">Category</th>
                        <th class="db-table-head-th">Amount</th>
                        <th class="db-table-head-th">Date</th>
                        <th class="db-table-head-th">Branch</th>
                        <th class="db-table-head-th">Notes</th>
                        <th class="db-table-head-th">{{ $t("label.action") }}</th>
                    </tr>
                </thead>
                <tbody class="db-table-body" v-if="expenses.length > 0">
                    <tr class="db-table-body-tr" v-for="expense in expenses" :key="expense.id">
                        <td class="db-table-body-td">{{ expense.name }}</td>
                        <td class="db-table-body-td">{{ expense.category }}</td>
                        <td class="db-table-body-td font-semibold">{{ currencyFormat(expense.amount) }}</td>
                        <td class="db-table-body-td">{{ expense.date }}</td>
                        <td class="db-table-body-td">{{ expense.branch_name }}</td>
                        <td class="db-table-body-td text-wrap max-w-xs">{{ expense.notes || "-" }}</td>
                        <td class="db-table-body-td">
                            <div class="flex justify-start items-center gap-1.5">
                                <SmModalEditComponent @click="edit(expense)" />
                                <SmDeleteComponent @click="destroy(expense.id)" />
                            </div>
                        </td>
                    </tr>
                </tbody>
                <tbody class="db-table-body" v-else>
                    <tr class="db-table-body-tr">
                        <td class="db-table-body-td text-center" colspan="7">
                            <div class="p-4">
                                <div class="max-w-[300px] mx-auto mt-2">
                                    <img class="w-full h-full" :src="ENV.API_URL + '/images/default/not-found.png'"
                                        alt="Not Found">
                                </div>
                                <span class="d-block mt-3 text-lg">{{ $t("message.no_data_available") }}</span>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="flex items-center justify-between border-t border-gray-200 bg-white px-4 py-6"
            v-if="expenses.length > 0">
            <PaginationSMBox :pagination="pagination" :method="list" />
            <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
                <PaginationTextComponent :props="{ page: paginationPage }" />
                <PaginationBox :pagination="pagination" :method="list" />
            </div>
        </div>
    </div>
</template>

<script>
import LoadingComponent from "../components/LoadingComponent";
import ExpenseCreateComponent from "./ExpenseCreateComponent.vue";
import alertService from "../../../services/alertService";
import PaginationTextComponent from "../components/pagination/PaginationTextComponent";
import PaginationBox from "../components/pagination/PaginationBox";
import PaginationSMBox from "../components/pagination/PaginationSMBox";
import appService from "../../../services/appService";
import TableLimitComponent from "../components/TableLimitComponent";
import SmDeleteComponent from "../components/buttons/SmDeleteComponent";
import SmModalEditComponent from "../components/buttons/SmModalEditComponent";
import ENV from "../../../config/env";

export default {
    name: "ExpenseListComponent",
    components: {
        TableLimitComponent,
        PaginationSMBox,
        PaginationBox,
        PaginationTextComponent,
        ExpenseCreateComponent,
        LoadingComponent,
        SmDeleteComponent,
        SmModalEditComponent,
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            props: {
                form: {
                    name: "",
                    category: "",
                    amount: "",
                    date: new Date().toISOString().substr(0, 10),
                    branch_id: null,
                    notes: "",
                },
                search: {
                    paginate: 1,
                    page: 1,
                    per_page: 10,
                    order_column: "id",
                    order_type: "desc",
                    name: "",
                    category: "",
                    branch_id: null,
                },
            },
            ENV: ENV,
        };
    },
    computed: {
        expenses: function () {
            return this.$store.getters["expense/lists"];
        },
        pagination: function () {
            return this.$store.getters["expense/pagination"];
        },
        paginationPage: function () {
            return this.$store.getters["expense/page"];
        },
        branches: function () {
            return this.$store.getters["branch/lists"];
        },
        setting: function () {
            return this.$store.getters['frontendSetting/lists'];
        },
    },
    mounted() {
        this.$store.dispatch("branch/lists", { paginate: 0 });
        this.list();
    },
    methods: {
        currencyFormat(value) {
            return appService.currencyFormat(value, this.setting.site_digit_after_decimal_point, this.setting.site_default_currency_symbol, this.setting.site_currency_position);
        },
        search: function () {
            this.list();
        },
        clear: function () {
            this.props.search.paginate = 1;
            this.props.search.page = 1;
            this.props.search.name = "";
            this.props.search.category = "";
            this.props.search.branch_id = null;
            this.list();
        },
        list: function (page = 1) {
            this.loading.isActive = true;
            this.props.search.page = page;
            this.$store.dispatch("expense/lists", this.props.search).then(() => {
                this.loading.isActive = false;
            }).catch(() => {
                this.loading.isActive = false;
            });
        },
        edit: function (expense) {
            appService.modalShow("#modal");
            this.loading.isActive = true;
            this.$store.dispatch("expense/edit", expense.id);
            this.props.form = {
                name: expense.name,
                category: expense.category,
                amount: expense.amount,
                date: expense.date,
                branch_id: expense.branch_id,
                notes: expense.notes,
            };
            this.loading.isActive = false;
        },
        destroy: function (id) {
            appService.destroyConfirmation().then(() => {
                this.loading.isActive = true;
                this.$store.dispatch("expense/destroy", { id: id, search: this.props.search }).then(() => {
                    this.loading.isActive = false;
                    alertService.successFlip(null, "Expense");
                }).catch((err) => {
                    this.loading.isActive = false;
                    alertService.error(err.response?.data?.message);
                });
            }).catch(() => {
                this.loading.isActive = false;
            });
        },
    },
};
</script>
