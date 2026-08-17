<template>
    <LoadingComponent :props="loading" />
    <div class="col-12">
        <div class="db-card db-tab-div active">
            <div class="db-card-header border-none">
                <h3 class="db-card-title">{{ $t('menu.online_sale_report') }}</h3>
                <div class="db-card-filter">
                    <TableLimitComponent :method="list" :search="props.search" :page="paginationPage" />
                    <FilterComponent @click.prevent="handleSlide('online-sale-report-filter')" />
                    <div class="dropdown-group">
                        <ExportComponent />
                        <div class="dropdown-list db-card-filter-dropdown-list transition-all duration-300 scale-y-0 origin-top">
                            <PrintComponent :props="printObj" />
                            <ExcelComponent :method="xls" />
                            <PdfComponent :method="pdf" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-filter-div" id="online-sale-report-filter">
                <form class="p-4 sm:p-5 mb-5" @submit.prevent="search">
                    <div class="row">
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="searchStartDate" class="db-field-title after:hidden">{{ $t('label.date') }}</label>
                            <Datepicker hideInputIcon autoApply :enableTimePicker="false" utc="false"
                                @update:modelValue="handleDate" v-model="form.date" range
                                :preset-ranges="presetRanges">
                                <template #yearly="{ label, range, presetDateRange }">
                                    <span @click="presetDateRange(range)">{{ label }}</span>
                                </template>
                            </Datepicker>
                        </div>
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="partner" class="db-field-title after:hidden">{{ $t('label.online_partner') }}</label>
                            <select id="partner" v-model="props.search.partner" class="db-field-control">
                                <option value="">{{ $t('label.all') }}</option>
                                <option value="zomato">Zomato</option>
                                <option value="swiggy">Swiggy</option>
                            </select>
                        </div>
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3" v-if="branches.length > 0 && !isBranchManager">
                            <label for="branch" class="db-field-title after:hidden">{{ $t('label.branch') }}</label>
                            <select id="branch" v-model="props.search.branch_id" class="db-field-control">
                                <option value="">{{ $t('label.all') }}</option>
                                <option v-for="branch in branches" :key="branch.id" :value="branch.id">{{ branch.name }}</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="flex flex-wrap gap-3 mt-4">
                                <button class="db-btn py-2 text-white bg-primary">
                                    <i class="lab lab-search-line lab-font-size-16"></i>
                                    <span>{{ $t('button.search') }}</span>
                                </button>
                                <button class="db-btn py-2 text-white bg-gray-600" @click.prevent="clear">
                                    <i class="lab lab-cross-line-2 lab-font-size-22"></i>
                                    <span>{{ $t('button.clear') }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="db-card-body">
                <!-- Summary Cards Section -->
                <div class="flex flex-wrap gap-4 mb-6">
                    <div class="flex-1 min-w-[200px]">
                        <div class="p-4 bg-orange-50 border border-orange-100 rounded-lg">
                            <div class="text-sm font-medium text-orange-600 mb-1">Zomato Sales</div>
                            <div class="text-2xl font-bold text-gray-900">{{ currencyFormat(overview.zomato) }}</div>
                        </div>
                    </div>
                    <div class="flex-1 min-w-[200px]">
                        <div class="p-4 bg-orange-50 border border-orange-100 rounded-lg">
                            <div class="text-sm font-medium text-orange-600 mb-1">Swiggy Sales</div>
                            <div class="text-2xl font-bold text-gray-900">{{ currencyFormat(overview.swiggy) }}</div>
                        </div>
                    </div>
                    <div class="flex-1 min-w-[200px]">
                        <div class="p-4 bg-blue-50 border border-blue-100 rounded-lg">
                            <div class="text-sm font-medium text-blue-600 mb-1">Total Online Sales</div>
                            <div class="text-2xl font-bold text-gray-900">{{ currencyFormat(overview.total) }}</div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="db-table w-full bg-white text-left text-sm whitespace-nowrap" id="print">
                        <thead class="db-table-head">
                            <tr class="db-table-head-tr">
                                <th class="db-table-head-th w-8">#</th>
                                <th class="db-table-head-th">{{ $t('label.invoice_no') }}</th>
                                <th class="db-table-head-th">{{ $t('label.invoice_date') }}</th>
                                <th class="db-table-head-th">{{ $t('label.online_partner') }}</th>
                                <th class="db-table-head-th">{{ $t('label.order_no') }}</th>
                                <th class="db-table-head-th">{{ $t('label.bill_amount') }}</th>
                                <th class="db-table-head-th w-24 text-center">{{ $t('label.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="db-table-body" v-if="lists.length > 0">
                            <template v-for="(order, index) in lists" :key="order.id">
                                <tr class="db-table-body-tr">
                                    <td class="db-table-body-td">
                                        <button @click="toggleRow(order.id)" class="text-primary mr-2">
                                            <i :class="expandedRows.includes(order.id) ? 'fa-solid fa-angle-up' : 'fa-solid fa-angle-down'"></i>
                                        </button>
                                        {{ ++index }}
                                    </td>
                                    <td class="db-table-body-td">{{ order.order_serial_no }}</td>
                                    <td class="db-table-body-td">{{ order.invoice_date }}</td>
                                    <td class="db-table-body-td">{{ order.online_partner }}</td>
                                    <td class="db-table-body-td">{{ order.order_no }}</td>
                                    <td class="db-table-body-td">{{ order.bill_amount }}</td>
                                    <td class="db-table-body-td text-center">
                                        <div class="flex justify-center items-center gap-2">
                                            <button @click="printInvoice(order)" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-print"></i></button>
                                            <button v-if="checkPermission('online-sale-report')" @click="promptVoid(order)" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                                <!-- Expanded Row Details -->
                                <tr v-if="expandedRows.includes(order.id)" class="bg-gray-50">
                                    <td colspan="7" class="p-4">
                                        <table class="w-full text-sm">
                                            <thead>
                                                <tr class="border-b">
                                                    <th class="py-2 text-left">Item Name</th>
                                                    <th class="py-2 text-left">Rate</th>
                                                    <th class="py-2 text-left">Qty</th>
                                                    <th class="py-2 text-left">UOM</th>
                                                    <th class="py-2 text-left">Discount</th>
                                                    <th class="py-2 text-left">GST</th>
                                                    <th class="py-2 text-left">Basic</th>
                                                    <th class="py-2 text-right">Amount</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="item in order.order_items" :key="item.id" class="border-b border-gray-100">
                                                    <td class="py-2">{{ item.item_name }}</td>
                                                    <td class="py-2">{{ item.rate }}</td>
                                                    <td class="py-2">{{ item.qty }}</td>
                                                    <td class="py-2">{{ item.uom }}</td>
                                                    <td class="py-2">{{ item.discount }}</td>
                                                    <td class="py-2">{{ item.gst }}</td>
                                                    <td class="py-2">{{ item.basic }}</td>
                                                    <td class="py-2 text-right">{{ item.amount }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                        <tbody v-else>
                            <tr>
                                <td colspan="7" class="text-center">{{ $t('label.no_data_found') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-between items-center mt-4">
                    <PaginationSMBox :pagination="pagination" :method="list" />
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import LoadingComponent from "../components/LoadingComponent";
import TableLimitComponent from "../components/TableLimitComponent";
import PaginationSMBox from "../components/pagination/PaginationSMBox";
import FilterComponent from "../components/buttons/collapse/FilterComponent";
import ExportComponent from "../components/buttons/export/ExportComponent";
import PrintComponent from "../components/buttons/export/PrintComponent";
import ExcelComponent from "../components/buttons/export/ExcelComponent";
import PdfComponent from "../components/buttons/export/PdfComponent";
import Datepicker from "@vuepic/vue-datepicker";
import "@vuepic/vue-datepicker/dist/main.css";
import { ref } from 'vue';
import { endOfMonth, endOfYear, startOfMonth, startOfYear, subMonths } from 'date-fns';
import Swal from 'sweetalert2';
import appService from "../../../services/appService";

export default {
    name: "OnlineSaleReportComponent",
    components: {
        TableLimitComponent,
        PaginationSMBox,
        LoadingComponent,
        FilterComponent,
        ExportComponent,
        PrintComponent,
        ExcelComponent,
        PdfComponent,
        Datepicker
    },
    setup() {
        const presetRanges = ref([
            { label: 'Today', range: [new Date(), new Date()] },
            { label: 'This month', range: [startOfMonth(new Date()), endOfMonth(new Date())] },
            {
                label: 'Last month',
                range: [startOfMonth(subMonths(new Date(), 1)), endOfMonth(subMonths(new Date(), 1))],
            },
            { label: 'This year', range: [startOfYear(new Date()), endOfYear(new Date())] },
            {
                label: 'This year (slot)',
                range: [startOfYear(new Date()), endOfYear(new Date())],
                slot: 'yearly',
            },
        ]);

        return {
            presetRanges,
        }
    },
    data() {
        return {
            loading: {
                isActive: false
            },
            printObj: {
                id: "print",
                popTitle: this.$t('menu.online_sale_report')
            },
            form: {
                date: null,
            },
            props: {
                search: {
                    paginate: 1,
                    page: 1,
                    per_page: 10,
                    order_column: 'id',
                    order_type: 'desc',
                    search: '',
                    branch_id: '',
                    from_date: '',
                    to_date: '',
                    partner: '',
                }
            },
            expandedRows: []
        }
    },
    computed: {
        lists: function () {
            return this.$store.getters['onlineSaleReport/lists'];
        },
        pagination: function () {
            return this.$store.getters['onlineSaleReport/pagination'];
        },
        paginationPage: function () {
            return this.$store.getters['onlineSaleReport/page'];
        },
        overview: function () {
            return this.$store.getters['onlineSaleReport/overview'];
        },
        setting: function () {
            return this.$store.getters['frontendSetting/lists'];
        },
        branches: function () {
            return this.$store.getters['branch/lists'];
        },
        isBranchManager: function () {
            return this.$store.getters.authRole === 'Branch Manager';
        }
    },
    mounted() {
        this.list();
        if (!this.isBranchManager) {
            this.$store.dispatch('branch/lists', {
                page: 1,
                paginate: 0
            });
        }
    },
    methods: {
        handleSlide: function (id) {
            return appService.handleSlide(id);
        },
        search: function () {
            this.list();
        },
        handleDate: function (e) {
            if (e) {
                this.props.search.from_date = e[0];
                this.props.search.to_date = e[1];
            } else {
                this.form.date = null;
                this.props.search.from_date = null;
                this.props.search.to_date = null;
            }
        },
        clear: function () {
            this.props.search.paginate = 1;
            this.props.search.page = 1;
            this.props.search.partner = "";
            this.props.search.branch_id = "";
            this.props.search.from_date = "";
            this.props.search.to_date = "";
            this.form.date = null;
            this.list();
        },
        checkPermission: function (permission) {
            return this.$store.getters.authPermission.includes(permission);
        },
        list: function (page = 1) {
            this.loading.isActive = true;
            this.props.search.page = page;
            this.$store.dispatch('onlineSaleReport/lists', this.props.search).then(res => {
                this.$store.dispatch('onlineSaleReport/overview', this.props.search);
                this.loading.isActive = false;
            }).catch((err) => {
                this.loading.isActive = false;
            });
        },
        toggleRow(id) {
            if (this.expandedRows.includes(id)) {
                this.expandedRows = this.expandedRows.filter(rowId => rowId !== id);
            } else {
                this.expandedRows.push(id);
            }
        },
        currencyFormat(amount) {
            return appService.currencyFormat(amount, this.setting.site_digit_after_decimal_point, this.setting.site_default_currency_symbol, this.setting.site_currency_position);
        },
        printInvoice(order) {
            const url = `/admin/pos-order/show/${order.id}`;
            // Could redirect to standard POS print or open a custom print window
            const printWindow = window.open(`/admin/table-order/print-invoice/${order.id}`, '_blank');
            if(printWindow) {
                printWindow.focus();
            }
        },
        promptVoid(order) {
            Swal.fire({
                title: 'Void Sale',
                text: "Please provide a reason for voiding this sale:",
                input: 'textarea',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e0281b',
                cancelButtonColor: '#8c959d',
                confirmButtonText: 'Void Sale',
                inputValidator: (value) => {
                    if (!value) {
                        return 'You need to write a reason!'
                    }
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    this.loading.isActive = true;
                    this.$store.dispatch("onlineSaleReport/destroy", { id: order.id, reason: result.value }).then((res) => {
                        this.list(this.paginationPage);
                        this.loading.isActive = false;
                        appService.success('Sale voided successfully!');
                    }).catch((err) => {
                        this.loading.isActive = false;
                        appService.error(err.response?.data?.message || 'Failed to void sale');
                    });
                }
            });
        },
        xls: function () {
            this.loading.isActive = true;
            this.$store.dispatch('onlineSaleReport/export', this.props.search).then(res => {
                this.loading.isActive = false;
                const blob = new Blob([res.data], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                const link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = this.$t("menu.online_sale_report");
                link.click();
                URL.revokeObjectURL(link.href);
            }).catch((err) => {
                this.loading.isActive = false;
                appService.error(err.response?.data?.message || 'Export failed');
            });
        },
        pdf: function () {
            this.loading.isActive = true;
            this.$store.dispatch("onlineSaleReport/pdf", this.props.search).then((res) => {
                this.loading.isActive = false;
                const blob = new Blob([res.data], { type: 'application/pdf' });
                const link = document.createElement("a");
                link.href = URL.createObjectURL(blob);
                link.download = this.$t("menu.online_sale_report") + ".pdf";
                link.click();
                URL.revokeObjectURL(link.href);
            }).catch((err) => {
                this.loading.isActive = false;
                appService.error(err.response?.data?.message || 'Export failed');
            });
        }
    }
}
</script>
