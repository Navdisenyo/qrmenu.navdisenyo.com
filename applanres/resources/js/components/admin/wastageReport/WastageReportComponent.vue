<template>
    <LoadingComponent :props="loading" />
    <div class="db-card db-tab-div active">
        <div class="db-card-header border-none">
            <h3 class="db-card-title">{{ $t('menu.wastage_report') }}</h3>
            <div class="db-card-filter">
                <TableLimitComponent :method="list" :search="props.search" :page="paginationPage" />
                <FilterComponent />
                <div class="dropdown-group">
                    <ExportComponent />
                    <div class="dropdown-list db-card-filter-dropdown-list">
                        <PrintComponent :props="printObj" />
                        <ExcelComponent :method="xls" />
                    </div>
                </div>
            </div>
        </div>

        <div class="table-filter-div">
            <form class="p-4 sm:p-5 mb-5" @submit.prevent="search">
                <div class="row">
                    <!-- Same filters as other reports -->
                    <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                        <label for="searchBranch" class="db-field-title after:hidden">{{ $t('label.branch') }}</label>
                        <vue-select class="db-field-control f-b-custom-select" id="searchBranch"
                                    v-model="props.search.branch_id" :options="branches" label-by="name" value-by="id"
                                    :closeOnSelect="true" :searchable="true" :clearOnClose="true" placeholder="--"
                                    search-placeholder="--" />
                    </div>
                    
                    <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                        <label for="searchInventory" class="db-field-title after:hidden">{{ $t('label.item') }}</label>
                        <vue-select class="db-field-control f-b-custom-select" id="searchInventory"
                                    v-model="props.search.inventory_id" :options="inventories" label-by="name" value-by="id"
                                    :closeOnSelect="true" :searchable="true" :clearOnClose="true" placeholder="--"
                                    search-placeholder="--" />
                    </div>

                    <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                        <label for="searchReason" class="db-field-title after:hidden">{{ $t("label.reason") }}</label>
                        <vue-select class="db-field-control f-b-custom-select" id="searchReason"
                            v-model="props.search.reason" :options="reasons" label-by="name" value-by="name"
                            :closeOnSelect="true" :searchable="true" :clearOnClose="true" placeholder="--" search-placeholder="--" />
                    </div>

                    <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                        <label for="searchStartDate" class="db-field-title after:hidden">{{ $t('label.date') }}</label>
                        <Datepicker hideInputIcon autoApply :enableTimePicker="false" utc="false"
                                    @update:modelValue="handleDate" v-model="modelValue" :range="true"
                                    format="yyyy-MM-dd"
                                    inputClassName="db-field-control" placeholder="YYYY-MM-DD" />
                    </div>

                    <div class="col-12">
                        <div class="flex flex-wrap gap-3 mt-4">
                            <button class="db-btn py-2 text-white bg-primary">
                                <i class="lab lab-search-line lab-font-size-16"></i>
                                <span>{{ $t('button.search') }}</span>
                            </button>
                            <button class="db-btn py-2 text-white bg-gray-600" @click="clear">
                                <i class="lab lab-cross-line-2 lab-font-size-22"></i>
                                <span>{{ $t('button.clear') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div class="flex justify-between items-center p-4 bg-gray-50 border-y border-gray-200">
            <h4 class="font-bold text-lg text-gray-800">Summary</h4>
            <div class="flex gap-4">
                <div class="bg-white p-3 rounded shadow-sm">
                    <span class="text-sm text-gray-500">Total Qty:</span>
                    <span class="ml-2 font-bold">{{ totalQuantity }}</span>
                </div>
                <div class="bg-white p-3 rounded shadow-sm">
                    <span class="text-sm text-gray-500">Total Cost:</span>
                    <span class="ml-2 font-bold">{{ totalCost }}</span>
                </div>
            </div>
        </div>

        <div class="db-table-responsive">
            <table class="db-table stripe" id="print">
                <thead class="db-table-head">
                    <tr class="db-table-head-tr">
                        <th class="db-table-head-th">{{ $t('label.date') }}</th>
                        <th class="db-table-head-th">{{ $t('label.branch') }}</th>
                        <th class="db-table-head-th">{{ $t('label.item') }}</th>
                        <th class="db-table-head-th">{{ $t('label.reason') }}</th>
                        <th class="db-table-head-th">{{ $t('label.note') }}</th>
                        <th class="db-table-head-th">{{ $t('label.qty') }}</th>
                        <th class="db-table-head-th">{{ $t('label.cost') }}</th>
                        <th class="db-table-head-th">{{ $t('label.added_by') }}</th>
                    </tr>
                </thead>
                <tbody class="db-table-body" v-if="wastageReports.length > 0">
                    <tr class="db-table-body-tr" v-for="wastageReport in wastageReports" :key="wastageReport.id">
                        <td class="db-table-body-td">{{ wastageReport.created_at }}</td>
                        <td class="db-table-body-td">{{ wastageReport.branch_name }}</td>
                        <td class="db-table-body-td">{{ wastageReport.inventory_name }}</td>
                        <td class="db-table-body-td">{{ wastageReport.reason }}</td>
                        <td class="db-table-body-td">{{ wastageReport.note }}</td>
                        <td class="db-table-body-td">{{ wastageReport.quantity }} {{ wastageReport.unit }}</td>
                        <td class="db-table-body-td">{{ wastageReport.cost_amount }}</td>
                        <td class="db-table-body-td">{{ wastageReport.created_by }}</td>
                    </tr>
                </tbody>
                <tbody class="db-table-body" v-else>
                    <tr class="db-table-body-tr">
                        <td class="db-table-body-td text-center" colspan="8">
                            <span class="d-block mt-3 text-lg">{{ $t('message.no_data_available') }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="flex items-center justify-between border-t border-gray-200 bg-white px-4 py-6"
            v-if="wastageReports.length > 0">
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
import ExportComponent from "../components/buttons/export/ExportComponent";
import FilterComponent from "../components/buttons/collapse/FilterComponent";
import PrintComponent from "../components/buttons/export/PrintComponent";
import ExcelComponent from "../components/buttons/export/ExcelComponent";
import TableLimitComponent from "../components/TableLimitComponent";
import PaginationTextComponent from "../components/pagination/PaginationTextComponent";
import PaginationBox from "../components/pagination/PaginationBox";
import PaginationSMBox from "../components/pagination/PaginationSMBox";
import Datepicker from "@vuepic/vue-datepicker";
import "@vuepic/vue-datepicker/dist/main.css";
import appService from "../../../services/appService";

export default {
    name: "WastageReportComponent",
    components: {
        TableLimitComponent,
        PaginationSMBox,
        PaginationBox,
        PaginationTextComponent,
        LoadingComponent,
        ExportComponent,
        FilterComponent,
        PrintComponent,
        ExcelComponent,
        Datepicker,
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            printObj: {
                id: "print",
                popTitle: this.$t("menu.wastage_report"),
            },
            modelValue: null,
            props: {
                search: {
                    paginate: 1,
                    page: 1,
                    per_page: 10,
                    inventory_id: null,
                    branch_id: null,
                    reason: null,
                    from_date: "",
                    to_date: "",
                },
            },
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
        wastageReports: function () {
            return this.$store.getters["wastageReport/lists"];
        },
        pagination: function () {
            return this.$store.getters["wastageReport/pagination"];
        },
        paginationPage: function () {
            return this.$store.getters["wastageReport/page"];
        },
        branches: function () {
            return this.$store.getters["branch/lists"];
        },
        inventories: function () {
            return this.$store.getters["inventory/lists"];
        },
        totalCost: function() {
            return this.$store.getters["wastageReport/page"]?.total_cost ?? 0;
        },
        totalQuantity: function() {
            return this.$store.getters["wastageReport/page"]?.total_quantity ?? 0;
        }
    },
    mounted() {
        this.list();
        this.$store.dispatch('branch/lists', {
            paginate: 0,
            status: 5
        });
        this.$store.dispatch('inventory/lists', {
            paginate: 0,
            status: 5
        });
    },
    methods: {
        list: function (page = 1) {
            this.loading.isActive = true;
            this.props.search.page = page;
            this.$store.dispatch("wastageReport/lists", this.props.search).then((res) => {
                this.loading.isActive = false;
            }).catch((err) => {
                this.loading.isActive = false;
            });
        },
        search: function () {
            this.list();
        },
        clear: function () {
            this.props.search.paginate = 1;
            this.props.search.page = 1;
            this.props.search.inventory_id = null;
            this.props.search.branch_id = null;
            this.props.search.reason = null;
            this.props.search.from_date = "";
            this.props.search.to_date = "";
            this.modelValue = null;
            this.list();
        },
        handleDate: function (e) {
            if (e) {
                this.props.search.from_date = e[0];
                this.props.search.to_date = e[1];
            } else {
                this.props.search.from_date = "";
                this.props.search.to_date = "";
            }
        },
        xls: function () {
            this.loading.isActive = true;
            this.$store.dispatch('wastageReport/export', this.props.search).then((res) => {
                this.loading.isActive = false;
                const blob = new Blob([res.data], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                const link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = this.$t("menu.wastage_report");
                link.click();
                URL.revokeObjectURL(link.href);
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err.response.data.message);
            });
        }
    },
};
</script>
