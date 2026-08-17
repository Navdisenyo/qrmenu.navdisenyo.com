<template>
    <LoadingComponent :props="loading" />

    <div class="row mb-5">
        <div class="col-12">
            <BreadcrumbComponent />
        </div>
    </div>

    <div class="db-card">
        <div class="db-card-header border-none flex flex-wrap justify-between items-center gap-4">
            <h3 class="db-card-title text-xl font-bold">Inventory & Financial Reports</h3>
            <!-- Tabs Menu -->
            <div class="flex border-b border-gray-200">
                <button v-for="tab in tabs" :key="tab.id" @click="activeTab = tab.id"
                    :class="['px-4 py-2 font-medium text-sm transition', activeTab === tab.id ? 'border-b-2 border-primary text-primary font-semibold' : 'text-gray-500 hover:text-gray-700']">
                    {{ tab.name }}
                </button>
            </div>
        </div>

        <!-- Filter Area -->
        <div class="p-4 sm:p-5 border-b border-gray-100 bg-slate-50 flex flex-wrap gap-4 items-end">
            <div class="w-full sm:w-64" v-if="activeTab === 'profit_loss' || activeTab === 'low_stock' || activeTab === 'inventory_valuation' || activeTab === 'purchase_report'">
                <label class="db-field-title font-medium">Branch</label>
                <vue-select class="db-field-control" v-model="filter.branch_id" :options="branches"
                    label-by="name" value-by="id" :closeOnSelect="true" :searchable="true" placeholder="All Branches" />
            </div>

            <div class="w-full sm:w-80" v-if="activeTab === 'profit_loss'">
                <label class="db-field-title font-medium">Date Range</label>
                <Datepicker hideInputIcon autoApply :enableTimePicker="false" utc="false"
                    v-model="modelValue" :range="true" format="yyyy-MM-dd"
                    inputClassName="db-field-control" placeholder="YYYY-MM-DD" @update:modelValue="handleDate" />
            </div>

            <div class="w-full sm:w-64" v-if="activeTab === 'food_cost'">
                <label class="db-field-title font-medium">Search Item</label>
                <input type="text" v-model="filter.item_name" class="db-field-control" placeholder="Search by name..." />
            </div>

            <div>
                <button type="button" @click="fetchActiveTabData" class="db-btn py-2.5 text-white bg-primary">
                    <i class="lab lab-search-line lab-font-size-16"></i>
                    <span>Apply Filter</span>
                </button>
            </div>
            <div>
                <button type="button" @click="clearFilters" class="db-btn py-2.5 text-white bg-slate-500">
                    <i class="lab lab-cross-line-2 lab-font-size-22"></i>
                    <span>Clear</span>
                </button>
            </div>
        </div>

        <!-- Tabs Content -->
        <div class="p-4 sm:p-5">
            <!-- Profit & Loss Tab -->
            <div v-if="activeTab === 'profit_loss'">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
                    <!-- Sales Card -->
                    <div class="bg-emerald-50 border border-emerald-100 rounded-xl p-5 shadow-sm">
                        <span class="text-emerald-800 text-sm font-semibold uppercase tracking-wider block">Total Sales</span>
                        <span class="text-3xl font-black text-emerald-950 mt-2 block">{{ currencyFormat(plData.sales || 0) }}</span>
                        <span class="text-xs text-emerald-600 block mt-2">Completed & Paid Orders</span>
                    </div>

                    <!-- Food Cost Card -->
                    <div class="bg-amber-50 border border-amber-100 rounded-xl p-5 shadow-sm">
                        <span class="text-amber-800 text-sm font-semibold uppercase tracking-wider block">Food Cost (BOM)</span>
                        <span class="text-3xl font-black text-amber-950 mt-2 block">{{ currencyFormat(plData.food_cost || 0) }}</span>
                        <span class="text-xs text-amber-600 block mt-2">Deducted Ingredient Value</span>
                    </div>

                    <!-- Expenses Card -->
                    <div class="bg-rose-50 border border-rose-100 rounded-xl p-5 shadow-sm">
                        <span class="text-rose-800 text-sm font-semibold uppercase tracking-wider block">Total Expenses</span>
                        <span class="text-3xl font-black text-rose-950 mt-2 block">{{ currencyFormat(plData.expenses || 0) }}</span>
                        <span class="text-xs text-rose-600 block mt-2">Store & Branch Expenditures</span>
                    </div>

                    <!-- Net Profit Card -->
                    <div class="border rounded-xl p-5 shadow-sm" :class="netProfitClass">
                        <span class="text-sm font-semibold uppercase tracking-wider block">Net Profit</span>
                        <span class="text-3xl font-black mt-2 block">{{ currencyFormat(plData.net_profit || 0) }}</span>
                        <span class="text-xs block mt-2">Formula: Sales - Food Cost - Expenses</span>
                    </div>
                </div>

                <div class="bg-slate-50 border border-slate-200 rounded-xl p-6">
                    <h4 class="font-bold text-slate-800 text-lg mb-4">Financial Summary Details</h4>
                    <div class="divide-y divide-slate-200">
                        <div class="py-3 flex justify-between">
                            <span class="text-slate-600">Total Sales Revenue</span>
                            <span class="font-semibold text-slate-900">{{ currencyFormat(plData.sales || 0) }}</span>
                        </div>
                        <div class="py-3 flex justify-between">
                            <span class="text-slate-600">Less: Cost of Ingredients (Food Cost)</span>
                            <span class="font-semibold text-rose-600">- {{ currencyFormat(plData.food_cost || 0) }}</span>
                        </div>
                        <div class="py-3 flex justify-between">
                            <span class="text-slate-600">Less: Operational Expenses</span>
                            <span class="font-semibold text-rose-600">- {{ currencyFormat(plData.expenses || 0) }}</span>
                        </div>
                        <div class="py-3 flex justify-between border-t border-slate-300 font-bold text-lg pt-4">
                            <span class="text-slate-800">Net Profit / Loss</span>
                            <span :class="plData.net_profit >= 0 ? 'text-emerald-600' : 'text-rose-600'">
                                {{ currencyFormat(plData.net_profit || 0) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Food Cost Margin Tab -->
            <div v-if="activeTab === 'food_cost'">
                <div class="db-table-responsive">
                    <table class="db-table stripe">
                        <thead class="db-table-head">
                            <tr class="db-table-head-tr">
                                <th class="db-table-head-th">Item Name</th>
                                <th class="db-table-head-th">Selling Price</th>
                                <th class="db-table-head-th">Calculated Cost (BOM)</th>
                                <th class="db-table-head-th">Margin / Profit</th>
                                <th class="db-table-head-th">Food Cost %</th>
                            </tr>
                        </thead>
                        <tbody class="db-table-body" v-if="foodCosts.length > 0">
                            <tr class="db-table-body-tr" v-for="item in foodCosts" :key="item.item_name">
                                <td class="db-table-body-td font-semibold">{{ item.item_name }}</td>
                                <td class="db-table-body-td">{{ currencyFormat(item.selling_price) }}</td>
                                <td class="db-table-body-td text-rose-600 font-medium">{{ currencyFormat(item.cost) }}</td>
                                <td class="db-table-body-td text-emerald-600 font-medium">{{ currencyFormat(item.selling_price - item.cost) }}</td>
                                <td class="db-table-body-td">
                                    <span :class="getFoodCostPercentClass(item.food_cost_percentage)" class="font-bold">
                                        {{ item.food_cost_percentage }}%
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                        <tbody class="db-table-body" v-else>
                            <tr class="db-table-body-tr">
                                <td class="db-table-body-td text-center py-6" colspan="5">
                                    No items found. Make sure recipes are defined in Menu Items.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Low Stock Alerts Tab -->
            <div v-if="activeTab === 'low_stock'">
                <div class="db-table-responsive">
                    <table class="db-table stripe">
                        <thead class="db-table-head">
                            <tr class="db-table-head-tr">
                                <th class="db-table-head-th">Item Name</th>
                                <th class="db-table-head-th">SKU</th>
                                <th class="db-table-head-th">Unit</th>
                                <th class="db-table-head-th">Current Stock</th>
                                <th class="db-table-head-th">Alert Level</th>
                                <th class="db-table-head-th">Status</th>
                            </tr>
                        </thead>
                        <tbody class="db-table-body" v-if="lowStocks.length > 0">
                            <tr class="db-table-body-tr" v-for="item in lowStocks" :key="item.id">
                                <td class="db-table-body-td font-semibold text-rose-700">{{ item.name }}</td>
                                <td class="db-table-body-td">{{ item.sku }}</td>
                                <td class="db-table-body-td">{{ item.unit }}</td>
                                <td class="db-table-body-td font-bold text-red-600">{{ item.stock_quantity }}</td>
                                <td class="db-table-body-td font-medium text-slate-500">{{ item.alert_quantity }}</td>
                                <td class="db-table-body-td">
                                    <span class="px-2.5 py-1 text-xs font-bold bg-rose-100 text-rose-800 rounded-full">
                                        Low Stock
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                        <tbody class="db-table-body" v-else>
                            <tr class="db-table-body-tr">
                                <td class="db-table-body-td text-center py-6" colspan="6">
                                    All inventory stock levels are healthy. No alerts.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Inventory Valuation Tab -->
            <div v-if="activeTab === 'inventory_valuation'">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 mb-8">
                    <div class="bg-indigo-50 border border-indigo-100 rounded-xl p-5 shadow-sm">
                        <span class="text-indigo-800 text-sm font-semibold uppercase tracking-wider block">Total Items</span>
                        <span class="text-3xl font-black text-indigo-950 mt-2 block">{{ inventoryValuationData.total_items || 0 }}</span>
                    </div>
                    <div class="bg-violet-50 border border-violet-100 rounded-xl p-5 shadow-sm">
                        <span class="text-violet-800 text-sm font-semibold uppercase tracking-wider block">Total Stock Valuation</span>
                        <span class="text-3xl font-black text-violet-950 mt-2 block">{{ currencyFormat(inventoryValuationData.total_stock_value || 0) }}</span>
                    </div>
                </div>

                <div class="db-table-responsive">
                    <table class="db-table stripe">
                        <thead class="db-table-head">
                            <tr class="db-table-head-tr">
                                <th class="db-table-head-th">Item Name</th>
                                <th class="db-table-head-th">SKU</th>
                                <th class="db-table-head-th">Unit</th>
                                <th class="db-table-head-th">Purchase Price</th>
                                <th class="db-table-head-th">Current Stock</th>
                                <th class="db-table-head-th">Stock Value</th>
                                <th class="db-table-head-th">Status</th>
                            </tr>
                        </thead>
                        <tbody class="db-table-body" v-if="inventoryValuationData.items && inventoryValuationData.items.length > 0">
                            <tr class="db-table-body-tr" v-for="item in inventoryValuationData.items" :key="item.id">
                                <td class="db-table-body-td font-semibold text-slate-800">{{ item.name }}</td>
                                <td class="db-table-body-td">{{ item.sku || '-' }}</td>
                                <td class="db-table-body-td">{{ item.unit || '-' }}</td>
                                <td class="db-table-body-td">{{ currencyFormat(item.purchase_price) }}</td>
                                <td class="db-table-body-td">
                                    <span :class="item.is_low_stock ? 'text-red-500 font-bold' : ''">
                                        {{ item.stock_quantity }}
                                    </span>
                                </td>
                                <td class="db-table-body-td font-semibold text-indigo-600">{{ currencyFormat(item.stock_value) }}</td>
                                <td class="db-table-body-td">
                                    <span :class="item.is_low_stock ? 'bg-rose-100 text-rose-800' : 'bg-green-100 text-green-800'" class="px-2 py-0.5 text-xs font-bold rounded-full">
                                        {{ item.is_low_stock ? 'Low Stock' : 'Healthy' }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                        <tbody class="db-table-body" v-else>
                            <tr class="db-table-body-tr">
                                <td class="db-table-body-td text-center py-6" colspan="7">
                                    No inventory items found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Purchase Report Tab -->
            <div v-if="activeTab === 'purchase_report'">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 mb-8">
                    <div class="bg-sky-50 border border-sky-100 rounded-xl p-5 shadow-sm">
                        <span class="text-sky-800 text-sm font-semibold uppercase tracking-wider block">Total Items Purchased</span>
                        <span class="text-3xl font-black text-sky-950 mt-2 block">{{ purchaseReportData.total_items || 0 }}</span>
                    </div>
                    <div class="bg-cyan-50 border border-cyan-100 rounded-xl p-5 shadow-sm">
                        <span class="text-cyan-800 text-sm font-semibold uppercase tracking-wider block">Total Purchase Value</span>
                        <span class="text-3xl font-black text-cyan-950 mt-2 block">{{ currencyFormat(purchaseReportData.total_purchase_value || 0) }}</span>
                    </div>
                </div>

                <div class="db-table-responsive">
                    <table class="db-table stripe">
                        <thead class="db-table-head">
                            <tr class="db-table-head-tr">
                                <th class="db-table-head-th">Item Name</th>
                                <th class="db-table-head-th">SKU</th>
                                <th class="db-table-head-th">Unit</th>
                                <th class="db-table-head-th">Purchase Price</th>
                                <th class="db-table-head-th">Purchase Quantity</th>
                                <th class="db-table-head-th">Total Cost</th>
                                <th class="db-table-head-th">Supplier</th>
                            </tr>
                        </thead>
                        <tbody class="db-table-body" v-if="purchaseReportData.items && purchaseReportData.items.length > 0">
                            <tr class="db-table-body-tr" v-for="item in purchaseReportData.items" :key="item.id">
                                <td class="db-table-body-td font-semibold text-slate-800">{{ item.name }}</td>
                                <td class="db-table-body-td">{{ item.sku || '-' }}</td>
                                <td class="db-table-body-td">{{ item.unit || '-' }}</td>
                                <td class="db-table-body-td">{{ currencyFormat(item.purchase_price) }}</td>
                                <td class="db-table-body-td">{{ item.purchase_quantity }}</td>
                                <td class="db-table-body-td font-semibold text-cyan-600">{{ currencyFormat(item.purchase_value) }}</td>
                                <td class="db-table-body-td">{{ item.supplier || '-' }}</td>
                            </tr>
                        </tbody>
                        <tbody class="db-table-body" v-else>
                            <tr class="db-table-body-tr">
                                <td class="db-table-body-td text-center py-6" colspan="7">
                                    No purchase records found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import LoadingComponent from "../components/LoadingComponent";
import BreadcrumbComponent from "../components/BreadcrumbComponent";
import Datepicker from "@vuepic/vue-datepicker";
import "@vuepic/vue-datepicker/dist/main.css";
import appService from "../../../services/appService";

export default {
    name: "InventoryReportComponent",
    components: { LoadingComponent, BreadcrumbComponent, Datepicker },
    data() {
        return {
            loading: { isActive: false },
            activeTab: "profit_loss",
            tabs: [
                { id: "profit_loss", name: "Profit & Loss" },
                { id: "food_cost", name: "Food Cost Margin" },
                { id: "low_stock", name: "Low Stock Alerts" },
                { id: "inventory_valuation", name: "Inventory Valuation" },
                { id: "purchase_report", name: "Purchase Report" }
            ],
            modelValue: null,
            filter: {
                branch_id: null,
                from_date: "",
                to_date: "",
                item_name: ""
            }
        };
    },
    computed: {
        branches() {
            return this.$store.getters["branch/lists"];
        },
        plData() {
            return this.$store.getters["inventoryReport/profitLoss"];
        },
        foodCosts() {
            return this.$store.getters["inventoryReport/foodCost"];
        },
        lowStocks() {
            return this.$store.getters["inventoryReport/lowStock"];
        },
        inventoryValuationData() {
            return this.$store.getters["inventoryReport/inventoryValuation"];
        },
        purchaseReportData() {
            return this.$store.getters["inventoryReport/purchaseReport"];
        },
        netProfitClass() {
            const profit = this.plData.net_profit || 0;
            if (profit > 0) return "bg-emerald-100 border-emerald-200 text-emerald-950";
            if (profit < 0) return "bg-rose-100 border-rose-200 text-rose-950";
            return "bg-slate-50 border-slate-200 text-slate-950";
        },
        setting() {
            return this.$store.getters['frontendSetting/lists'];
        }
    },
    watch: {
        activeTab: function (newTab) {
            this.fetchActiveTabData();
        }
    },
    mounted() {
        this.$store.dispatch("branch/lists", { paginate: 0 });
        this.fetchActiveTabData();
    },
    methods: {
        currencyFormat(value) {
            if (!this.setting || !this.setting.site_default_currency_symbol) {
                return parseFloat(value || 0).toFixed(2);
            }
            return appService.currencyFormat(value, this.setting.site_digit_after_decimal_point, this.setting.site_default_currency_symbol, this.setting.site_currency_position);
        },
        handleDate(val) {
            if (val) {
                this.filter.from_date = val[0];
                this.filter.to_date = val[1];
            } else {
                this.filter.from_date = "";
                this.filter.to_date = "";
            }
        },
        getFoodCostPercentClass(percent) {
            if (percent > 35) return "text-rose-600";
            if (percent > 28) return "text-amber-600";
            return "text-emerald-600";
        },
        clearFilters() {
            this.filter.branch_id = null;
            this.filter.from_date = "";
            this.filter.to_date = "";
            this.filter.item_name = "";
            this.modelValue = null;
            this.fetchActiveTabData();
        },
        fetchActiveTabData() {
            this.loading.isActive = true;
            if (this.activeTab === "profit_loss") {
                this.$store.dispatch("inventoryReport/profitLoss", {
                    branch_id: this.filter.branch_id,
                    from_date: this.filter.from_date,
                    to_date: this.filter.to_date
                }).then(() => {
                    this.loading.isActive = false;
                }).catch(() => {
                    this.loading.isActive = false;
                });
            } else if (this.activeTab === "food_cost") {
                this.$store.dispatch("inventoryReport/foodCost", {
                    item_name: this.filter.item_name
                }).then(() => {
                    this.loading.isActive = false;
                }).catch(() => {
                    this.loading.isActive = false;
                });
            } else if (this.activeTab === "low_stock") {
                this.$store.dispatch("inventoryReport/lowStock", {
                    branch_id: this.filter.branch_id
                }).then(() => {
                    this.loading.isActive = false;
                }).catch(() => {
                    this.loading.isActive = false;
                });
            } else if (this.activeTab === "inventory_valuation") {
                this.$store.dispatch("inventoryReport/inventoryValuation", {
                    branch_id: this.filter.branch_id
                }).then(() => {
                    this.loading.isActive = false;
                }).catch(() => {
                    this.loading.isActive = false;
                });
            } else if (this.activeTab === "purchase_report") {
                this.$store.dispatch("inventoryReport/purchaseReport", {
                    branch_id: this.filter.branch_id
                }).then(() => {
                    this.loading.isActive = false;
                }).catch(() => {
                    this.loading.isActive = false;
                });
            }
        }
    }
};
</script>
