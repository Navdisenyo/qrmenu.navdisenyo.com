<template>
    <LoadingComponent :props="loading" />
    <div class="db-card db-tab-div active">
        <div class="db-card-header border-none">
            <h3 class="db-card-title">{{ $t('menu.cancel_report') }}</h3>
            <div class="db-card-filter">
                <TableLimitComponent :method="list" :search="props.search" :page="paginationPage" />
            </div>
        </div>

        <div class="table-filter-div">
            <form class="p-4 sm:p-5 mb-5" @submit.prevent="search">
                <div class="row">
                    <!-- Branch Filter -->
                    <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                        <label for="searchBranch" class="db-field-title after:hidden">{{ $t('label.branch') }}</label>
                        <vue-select class="db-field-control f-b-custom-select" id="searchBranch"
                                    v-model="props.search.branch_id" :options="branches" label-by="name" value-by="id"
                                    :closeOnSelect="true" :searchable="true" :clearOnClose="true" placeholder="--"
                                    search-placeholder="--" />
                    </div>

                    <!-- Reason Search Filter -->
                    <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                        <label for="searchReason" class="db-field-title after:hidden">{{ $t('label.modification_reason') }}</label>
                        <input type="text" class="db-field-control" id="searchReason" v-model="props.search.reason" placeholder="Search by reason..." />
                    </div>

                    <!-- Datepicker Date Range Filter -->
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

        <div class="db-table-responsive">
            <table class="db-table stripe">
                <thead class="db-table-head">
                    <tr class="db-table-head-tr">
                        <th class="db-table-head-th">{{ $t('label.date') }}</th>
                        <th class="db-table-head-th">{{ $t('label.branch') }}</th>
                        <th class="db-table-head-th">{{ $t('label.table_name') }}</th>
                        <th class="db-table-head-th">{{ $t('label.item') }}</th>
                        <th class="db-table-head-th">{{ $t('label.action_type') }}</th>
                        <th class="db-table-head-th">{{ $t('label.old_qty') }}</th>
                        <th class="db-table-head-th">{{ $t('label.new_qty') }}</th>
                        <th class="db-table-head-th">{{ $t('label.cancelled_qty') }}</th>
                        <th class="db-table-head-th">{{ $t('label.modification_reason') }}</th>
                        <th class="db-table-head-th">{{ $t('label.added_by') }}</th>
                    </tr>
                </thead>
                <tbody class="db-table-body" v-if="cancelReports.length > 0">
                    <tr class="db-table-body-tr" v-for="report in cancelReports" :key="report.id">
                        <td class="db-table-body-td">{{ report.date }} {{ report.time }}</td>
                        <td class="db-table-body-td">{{ report.branch_name }}</td>
                        <td class="db-table-body-td">
                            <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">
                                {{ report.table_name || '--' }}
                            </span>
                        </td>
                        <td class="db-table-body-td font-semibold text-gray-900">{{ report.item_name }}</td>
                        <td class="db-table-body-td">
                            <span :class="report.action_type === 'item_removed' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'" class="px-2 py-1 rounded-full text-xs font-semibold uppercase">
                                {{ report.action_type === 'item_removed' ? 'Removed' : 'Qty Changed' }}
                            </span>
                        </td>
                        <td class="db-table-body-td">{{ report.old_qty }}</td>
                        <td class="db-table-body-td">{{ report.new_qty }}</td>
                        <td class="db-table-body-td text-red-600 font-bold">-{{ report.cancelled_qty }}</td>
                        <td class="db-table-body-td italic text-gray-600">"{{ report.reason || '--' }}"</td>
                        <td class="db-table-body-td">
                            <div class="flex flex-col">
                                <span class="font-semibold">{{ report.user_name }}</span>
                                <span class="text-xs text-gray-500">{{ report.user_role }}</span>
                            </div>
                        </td>
                    </tr>
                </tbody>
                <tbody class="db-table-body" v-else>
                    <tr class="db-table-body-tr">
                        <td class="db-table-body-td text-center" colspan="10">
                            <span class="d-block mt-3 text-lg">{{ $t('message.no_data_available') }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="flex items-center justify-between border-t border-gray-200 bg-white px-4 py-6"
            v-if="cancelReports.length > 0">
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
import TableLimitComponent from "../components/TableLimitComponent";
import PaginationTextComponent from "../components/pagination/PaginationTextComponent";
import PaginationBox from "../components/pagination/PaginationBox";
import PaginationSMBox from "../components/pagination/PaginationSMBox";
import Datepicker from "@vuepic/vue-datepicker";
import "@vuepic/vue-datepicker/dist/main.css";
import alertService from "../../../services/alertService";

export default {
    name: "CancelReportComponent",
    components: {
        TableLimitComponent,
        PaginationSMBox,
        PaginationBox,
        PaginationTextComponent,
        LoadingComponent,
        Datepicker,
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            modelValue: null,
            props: {
                search: {
                    paginate: 1,
                    page: 1,
                    per_page: 10,
                    branch_id: null,
                    reason: "",
                    from_date: "",
                    to_date: "",
                },
            },
        };
    },
    computed: {
        cancelReports: function () {
            return this.$store.getters["cancelReport/lists"];
        },
        pagination: function () {
            return this.$store.getters["cancelReport/pagination"];
        },
        paginationPage: function () {
            return this.$store.getters["cancelReport/page"];
        },
        branches: function () {
            return this.$store.getters["branch/lists"];
        },
    },
    mounted() {
        this.list();
        this.$store.dispatch('branch/lists', {
            paginate: 0,
            status: 5
        });
    },
    methods: {
        list: function (page = 1) {
            this.loading.isActive = true;
            this.props.search.page = page;
            this.$store.dispatch("cancelReport/lists", this.props.search).then((res) => {
                this.loading.isActive = false;
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err.response?.data?.message || "Failed to fetch cancel reports");
            });
        },
        search: function () {
            this.list();
        },
        clear: function () {
            this.props.search.paginate = 1;
            this.props.search.page = 1;
            this.props.search.branch_id = null;
            this.props.search.reason = "";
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
    },
};
</script>
