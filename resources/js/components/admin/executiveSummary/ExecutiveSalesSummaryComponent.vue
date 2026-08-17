<template>
    <div>
        <LoadingComponent :props="loading" />
        
        <div class="col-12">
            <div class="db-card bg-white rounded-lg shadow-sm border border-gray-100 p-6">
                <!-- Title -->
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-bold text-gray-800">Executive Summary</h2>
                </div>

                <!-- Action / Filters Bar -->
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-4">
                    <!-- Dropdown Search Trigger -->
                    <div class="relative" style="display: none;">
                        <button type="button" @click="toggleFilter" class="db-btn py-1.5 px-4 text-sm font-semibold text-gray-800 bg-white border border-gray-300 rounded shadow-sm hover:bg-gray-50 flex items-center gap-2">
                            <i class="lab lab-search-line text-gray-600"></i>
                            <span>Search</span>
                            <i class="lab lab-arrow-down-line text-xs text-gray-500"></i>
                        </button>

                        <!-- Floating Filter Dropdown Panel -->
                        <div v-show="showFilterPanel" class="absolute left-0 mt-2 bg-white border border-gray-200 rounded-lg shadow-xl p-5 z-50" style="width: 600px;">
                            <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-4 pb-2 border-b border-gray-200">Filter Parameters</h4>
                            <form @submit.prevent="search">
                                <!-- Row 1: Date Range + Branch -->
                                <div class="grid grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-1.5">Custom Date Range</label>
                                        <Datepicker hideInputIcon autoApply :enableTimePicker="false" utc="false"
                                            @update:modelValue="handleDate" v-model="props.form.date" range
                                            :preset-ranges="presetRanges" placeholder="Select Dates">
                                            <template #yearly="{ label, range, presetDateRange }">
                                                <span @click="presetDateRange(range)">{{ label }}</span>
                                            </template>
                                        </Datepicker>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-1.5">Branch</label>
                                        <vue-select class="db-field-control f-b-custom-select"
                                            v-model="props.search.branch_id" :options="branches" label-by="name"
                                            value-by="id" :closeOnSelect="true" :searchable="true" :clearOnClose="true"
                                            placeholder="All Branches" search-placeholder="Search branch..." />
                                    </div>
                                </div>

                                <!-- Row 2: Cashier + Order Type -->
                                <div class="grid grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-1.5">Cashier / POS Operator</label>
                                        <vue-select class="db-field-control f-b-custom-select"
                                            v-model="props.search.cashier_id" :options="employees" label-by="name"
                                            value-by="id" :closeOnSelect="true" :searchable="true" :clearOnClose="true"
                                            placeholder="All Operators" search-placeholder="Search operator..." />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-1.5">Order Type</label>
                                        <vue-select class="db-field-control f-b-custom-select"
                                            v-model="props.search.order_type" :options="[
                                                { id: 'all', name: 'All Types' },
                                                { id: '20', name: 'Dine-In' },
                                                { id: '10', name: 'Takeaway' },
                                                { id: 'delivery_standard', name: 'Direct Delivery' },
                                                { id: 'zomato', name: 'Zomato Orders' },
                                                { id: 'swiggy', name: 'Swiggy Orders' },
                                                { id: 'magicpin', name: 'Magicpin Orders' }
                                            ]" label-by="name" value-by="id" :closeOnSelect="true" placeholder="All Types" />
                                    </div>
                                </div>

                                <!-- Row 3: Payment Mode (half width) -->
                                <div class="grid grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-600 mb-1.5">Payment Mode</label>
                                        <vue-select class="db-field-control f-b-custom-select"
                                            v-model="props.search.payment_method" :options="[
                                                { id: 'all', name: 'All Payments' },
                                                { id: '1', name: 'Cash' },
                                                { id: '2', name: 'Card' },
                                                { id: '3', name: 'UPI / QR' },
                                                { id: '4', name: 'Wallet / Other' }
                                            ]" label-by="name" value-by="id" :closeOnSelect="true" placeholder="All Payments" />
                                    </div>
                                </div>

                                <!-- Footer Buttons -->
                                <div class="flex justify-end gap-2 pt-3 border-t border-gray-200">
                                    <button type="button" @click="clear" class="px-4 py-1.5 text-xs text-gray-600 bg-gray-100 hover:bg-gray-200 font-semibold rounded transition">Clear</button>
                                    <button type="submit" class="px-5 py-1.5 text-xs text-white bg-primary hover:bg-primary/95 font-semibold rounded transition">Apply Filters</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Right Quick Buttons Block -->
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" @click="applyQuickDate('yesterday')" :class="['px-4 py-1.5 text-sm font-medium border rounded shadow-sm transition', activeQuickFilter === 'yesterday' ? 'bg-primary text-white border-primary' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50']">
                            Yesterday Sales
                        </button>
                        <button type="button" @click="applyQuickDate('today')" :class="['px-4 py-1.5 text-sm font-medium border rounded shadow-sm transition', activeQuickFilter === 'today' ? 'bg-primary text-white border-primary' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50']">
                            Today Sales
                        </button>
                        <button type="button" @click="notImplementedAlert" class="px-4 py-1.5 text-sm font-medium bg-white text-gray-700 border border-gray-300 rounded shadow-sm hover:bg-gray-50">
                            Time Wise
                        </button>
                        <button type="button" @click="savePdf" class="px-4 py-1.5 text-sm font-medium bg-primary text-white border border-primary rounded shadow-sm hover:bg-primary/90 flex items-center gap-1.5 transition">
                            <i class="lab lab-download-line"></i> Save PDF
                        </button>
                        <button type="button" @click="xls" class="px-4 py-1.5 text-sm font-medium bg-white text-gray-700 border border-gray-300 rounded shadow-sm hover:bg-gray-50 flex items-center gap-1.5">
                            <i class="lab lab-excel-line"></i> Export Excel
                        </button>
                    </div>
                </div>

                <!-- Sub-header bar specifying selected period -->
                <div class="w-full bg-[#E5E9F0] border border-[#CBD5E1] rounded px-4 py-2 mb-6">
                    <span class="text-sm font-semibold text-gray-700 uppercase tracking-wide">
                        Executive Summary Report : {{ activeBranch.name || 'Branch' }} | From {{ props.search.from_date || 'N/A' }} {{ props.search.to_date && props.search.to_date !== props.search.from_date ? ' To ' + props.search.to_date : '' }}
                    </span>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6" v-if="summaryData && summaryData.billing_summary && summaryData.billing_summary.order_count > 0">
                    <!-- 2. EXECUTIVE BILLING SUMMARY -->
                    <div class="lg:col-span-7">
                        <div class="border border-[#CBD5E1] rounded-lg overflow-hidden bg-white shadow-sm mb-6">
                            <div class="bg-[#F1F5F9] px-4 py-3 border-b border-[#CBD5E1] flex justify-between items-center">
                                <h3 class="text-base font-bold text-gray-800">Executive Billing Summary</h3>
                                <span class="px-2 py-0.5 text-xs bg-emerald-100 text-emerald-800 font-semibold rounded">Success</span>
                            </div>
                            
                            <div class="divide-y divide-gray-100 text-sm text-gray-700 font-medium">
                                <div class="grid grid-cols-2 px-4 py-3 hover:bg-slate-50 transition-colors">
                                    <div class="text-gray-500">Order Count</div>
                                    <div class="text-right text-gray-800 font-bold">{{ summaryData.billing_summary.order_count }}</div>
                                </div>
                                <div class="grid grid-cols-2 px-4 py-3 hover:bg-slate-50 transition-colors">
                                    <div class="text-gray-500">Invoice Number Range</div>
                                    <div class="text-right text-gray-800 font-semibold">{{ summaryData.billing_summary.invoice_range }}</div>
                                </div>
                                <div class="grid grid-cols-2 px-4 py-3 hover:bg-slate-50 transition-colors">
                                    <div class="text-gray-500">Sub Total</div>
                                    <div class="text-right text-gray-800 font-bold">₹{{ formatValue(summaryData.billing_summary.subtotal) }}</div>
                                </div>
                                <div class="grid grid-cols-2 px-4 py-3 hover:bg-slate-50 transition-colors">
                                    <div class="text-gray-500">Discount</div>
                                    <div class="text-right text-red-500 font-bold">-₹{{ formatValue(summaryData.billing_summary.discount) }}</div>
                                </div>
                                <div class="grid grid-cols-2 px-4 py-3 hover:bg-slate-50 transition-colors">
                                    <div class="text-gray-500">Delivery Charge</div>
                                    <div class="text-right text-gray-800 font-bold">₹{{ formatValue(summaryData.billing_summary.delivery_charge) }}</div>
                                </div>
                                <div class="grid grid-cols-2 px-4 py-3 hover:bg-slate-50 transition-colors">
                                    <div class="text-gray-500">Extra Charge</div>
                                    <div class="text-right text-gray-800 font-bold">₹{{ formatValue(summaryData.billing_summary.extra_charge) }}</div>
                                </div>
                                <div class="grid grid-cols-2 px-4 py-3 hover:bg-slate-50 transition-colors">
                                    <div class="text-gray-500">CGST</div>
                                    <div class="text-right text-gray-800 font-bold">₹{{ formatValue(summaryData.billing_summary.cgst) }}</div>
                                </div>
                                <div class="grid grid-cols-2 px-4 py-3 hover:bg-slate-50 transition-colors">
                                    <div class="text-gray-500">SGST</div>
                                    <div class="text-right text-gray-800 font-bold">₹{{ formatValue(summaryData.billing_summary.sgst) }}</div>
                                </div>
                                <div class="grid grid-cols-2 px-4 py-3 hover:bg-slate-50 transition-colors">
                                    <div class="text-gray-500">Round Off</div>
                                    <div class="text-right text-gray-800 font-semibold">{{ formatValue(summaryData.billing_summary.round_off) }}</div>
                                </div>
                                <div class="grid grid-cols-2 px-4 py-3.5 bg-slate-50 border-t border-gray-200 font-bold text-base">
                                    <div class="text-gray-800">Grand Total</div>
                                    <div class="text-right text-primary text-lg">₹{{ formatValue(summaryData.billing_summary.grand_total) }}</div>
                                </div>
                            </div>
                        </div>

                        <!-- 5. GST SUMMARY -->
                        <div class="border border-[#CBD5E1] rounded-lg overflow-hidden bg-white shadow-sm mb-6">
                            <div class="bg-[#F1F5F9] px-4 py-3 border-b border-[#CBD5E1]">
                                <h3 class="text-base font-bold text-gray-800">GST Summary</h3>
                            </div>
                            <div class="p-4">
                                <div class="overflow-x-auto">
                                    <table class="w-full text-sm text-left">
                                        <thead class="text-xs font-semibold uppercase bg-slate-50 text-gray-500 border-b">
                                            <tr>
                                                <th class="py-2.5 px-3">Tax Slab</th>
                                                <th class="py-2.5 px-3 text-right">CGST</th>
                                                <th class="py-2.5 px-3 text-right">SGST</th>
                                                <th class="py-2.5 px-3 text-right">Total Tax (₹)</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100 text-gray-700">
                                            <tr v-for="(slab, index) in summaryData.gst_summary" :key="index" class="hover:bg-slate-50 transition-colors">
                                                <td class="py-3 px-3 font-semibold text-gray-800">{{ slab.slab }}</td>
                                                <td class="py-3 px-3 text-right text-gray-500">₹{{ formatValue(slab.cgst_amount) }} ({{ slab.cgst_rate }})</td>
                                                <td class="py-3 px-3 text-right text-gray-500">₹{{ formatValue(slab.sgst_amount) }} ({{ slab.sgst_rate }})</td>
                                                <td class="py-3 px-3 text-right font-bold text-primary">₹{{ formatValue(slab.total_amount) }}</td>
                                            </tr>
                                            <tr v-if="summaryData.gst_summary.length === 0">
                                                <td colspan="4" class="py-4 text-center text-gray-400">No taxable transactions recorded.</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Side Column -->
                    <div class="lg:col-span-5 flex flex-col gap-6">
                        <!-- 3. ORDER TYPE SUMMARY -->
                        <div class="border border-[#CBD5E1] rounded-lg overflow-hidden bg-white shadow-sm">
                            <div class="bg-[#F1F5F9] px-4 py-3 border-b border-[#CBD5E1]">
                                <h3 class="text-base font-bold text-gray-800">Order Type Summary</h3>
                            </div>
                            <div class="p-4">
                                <div class="overflow-x-auto">
                                    <table class="w-full text-sm text-left">
                                        <thead class="text-xs font-semibold uppercase bg-slate-50 text-gray-500 border-b">
                                            <tr>
                                                <th class="py-2 px-3">Order Type</th>
                                                <th class="py-2 px-3 text-center">Order Count</th>
                                                <th class="py-2 px-3 text-right">Sales Amount</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100 text-gray-700">
                                            <!-- Dine In -->
                                            <tr class="hover:bg-slate-50 transition-colors">
                                                <td class="py-2.5 px-3 font-semibold text-gray-800">Dine In</td>
                                                <td class="py-2.5 px-3 text-center font-bold text-gray-500">{{ summaryData.order_type_summary.dine_in?.count || 0 }}</td>
                                                <td class="py-2.5 px-3 text-right font-bold text-gray-800">₹{{ formatValue(summaryData.order_type_summary.dine_in?.amount || 0) }}</td>
                                            </tr>
                                            <!-- Takeaway -->
                                            <tr class="hover:bg-slate-50 transition-colors">
                                                <td class="py-2.5 px-3 font-semibold text-gray-800">Takeaway</td>
                                                <td class="py-2.5 px-3 text-center font-bold text-gray-500">{{ summaryData.order_type_summary.takeaway?.count || 0 }}</td>
                                                <td class="py-2.5 px-3 text-right font-bold text-gray-800">₹{{ formatValue(summaryData.order_type_summary.takeaway?.amount || 0) }}</td>
                                            </tr>
                                            <!-- Delivery -->
                                            <tr class="hover:bg-slate-50 transition-colors">
                                                <td class="py-2.5 px-3 font-semibold text-gray-800">Delivery</td>
                                                <td class="py-2.5 px-3 text-center font-bold text-gray-500">{{ summaryData.order_type_summary.delivery_standard?.count || 0 }}</td>
                                                <td class="py-2.5 px-3 text-right font-bold text-gray-800">₹{{ formatValue(summaryData.order_type_summary.delivery_standard?.amount || 0) }}</td>
                                            </tr>
                                            <!-- Zomato -->
                                            <tr class="hover:bg-slate-50 transition-colors">
                                                <td class="py-2.5 px-3 font-semibold text-gray-800">Zomato</td>
                                                <td class="py-2.5 px-3 text-center font-bold text-gray-500">{{ summaryData.order_type_summary.zomato?.count || 0 }}</td>
                                                <td class="py-2.5 px-3 text-right font-bold text-gray-800">₹{{ formatValue(summaryData.order_type_summary.zomato?.amount || 0) }}</td>
                                            </tr>
                                            <!-- Swiggy -->
                                            <tr class="hover:bg-slate-50 transition-colors">
                                                <td class="py-2.5 px-3 font-semibold text-gray-800">Swiggy</td>
                                                <td class="py-2.5 px-3 text-center font-bold text-gray-500">{{ summaryData.order_type_summary.swiggy?.count || 0 }}</td>
                                                <td class="py-2.5 px-3 text-right font-bold text-gray-800">₹{{ formatValue(summaryData.order_type_summary.swiggy?.amount || 0) }}</td>
                                            </tr>
                                            <!-- Magicpin -->
                                            <tr class="hover:bg-slate-50 transition-colors">
                                                <td class="py-2.5 px-3 font-semibold text-gray-800">Magicpin</td>
                                                <td class="py-2.5 px-3 text-center font-bold text-gray-500">{{ summaryData.order_type_summary.magicpin?.count || 0 }}</td>
                                                <td class="py-2.5 px-3 text-right font-bold text-gray-800">₹{{ formatValue(summaryData.order_type_summary.magicpin?.amount || 0) }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- 4. PAYMENT SUMMARY -->
                        <div class="border border-[#CBD5E1] rounded-lg overflow-hidden bg-white shadow-sm">
                            <div class="bg-[#F1F5F9] px-4 py-3 border-b border-[#CBD5E1]">
                                <h3 class="text-base font-bold text-gray-800">Payment Summary</h3>
                            </div>
                            <div class="p-4">
                                <div class="overflow-x-auto">
                                    <table class="w-full text-sm text-left">
                                        <thead class="text-xs font-semibold uppercase bg-slate-50 text-gray-500 border-b">
                                            <tr>
                                                <th class="py-2 px-3">Payment Mode</th>
                                                <th class="py-2 px-3 text-center">Count</th>
                                                <th class="py-2 px-3 text-right">Amount</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100 text-gray-700">
                                            <!-- Cash -->
                                            <tr class="hover:bg-slate-50 transition-colors">
                                                <td class="py-2.5 px-3 font-semibold text-gray-800">Cash</td>
                                                <td class="py-2.5 px-3 text-center font-bold text-gray-500">{{ summaryData.payment_summary.cash?.count || 0 }}</td>
                                                <td class="py-2.5 px-3 text-right font-bold text-gray-800">₹{{ formatValue(summaryData.payment_summary.cash?.amount || 0) }}</td>
                                            </tr>
                                            <!-- UPI -->
                                            <tr class="hover:bg-slate-50 transition-colors">
                                                <td class="py-2.5 px-3 font-semibold text-gray-800">UPI</td>
                                                <td class="py-2.5 px-3 text-center font-bold text-gray-500">{{ summaryData.payment_summary.upi?.count || 0 }}</td>
                                                <td class="py-2.5 px-3 text-right font-bold text-gray-800">₹{{ formatValue(summaryData.payment_summary.upi?.amount || 0) }}</td>
                                            </tr>
                                            <!-- Card -->
                                            <tr class="hover:bg-slate-50 transition-colors">
                                                <td class="py-2.5 px-3 font-semibold text-gray-800">Card</td>
                                                <td class="py-2.5 px-3 text-center font-bold text-gray-500">{{ summaryData.payment_summary.card?.count || 0 }}</td>
                                                <td class="py-2.5 px-3 text-right font-bold text-gray-800">₹{{ formatValue(summaryData.payment_summary.card?.amount || 0) }}</td>
                                            </tr>
                                            <!-- Wallet -->
                                            <tr class="hover:bg-slate-50 transition-colors">
                                                <td class="py-2.5 px-3 font-semibold text-gray-800">Wallet</td>
                                                <td class="py-2.5 px-3 text-center font-bold text-gray-500">{{ summaryData.payment_summary.wallet?.count || 0 }}</td>
                                                <td class="py-2.5 px-3 text-right font-bold text-gray-800">₹{{ formatValue(summaryData.payment_summary.wallet?.amount || 0) }}</td>
                                            </tr>
                                            <!-- Other -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- 6. ONLINE DELIVERY SUMMARY -->
                        <div class="border border-[#CBD5E1] rounded-lg overflow-hidden bg-white shadow-sm">
                            <div class="bg-[#F1F5F9] px-4 py-3 border-b border-[#CBD5E1]">
                                <h3 class="text-base font-bold text-gray-800">Online Delivery Summary</h3>
                            </div>
                            <div class="p-4">
                                <div class="overflow-x-auto">
                                    <table class="w-full text-sm text-left">
                                        <thead class="text-xs font-semibold uppercase bg-slate-50 text-gray-500 border-b">
                                            <tr>
                                                <th class="py-2 px-3">Service</th>
                                                <th class="py-2 px-3 text-center">Orders</th>
                                                <th class="py-2 px-3 text-right">Sales & GST (₹)</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100 text-gray-700 text-xs">
                                            <!-- Zomato Orders -->
                                            <tr class="hover:bg-slate-50 transition-colors">
                                                <td class="py-2.5 px-3 font-semibold text-gray-800">Zomato Orders</td>
                                                <td class="py-2.5 px-3 text-center font-bold text-gray-500">{{ summaryData.online_delivery_summary.zomato_count }}</td>
                                                <td class="py-2.5 px-3 text-right">
                                                    <div>Sales: <span class="font-bold text-gray-800">₹{{ formatValue(summaryData.online_delivery_summary.zomato_sales) }}</span></div>
                                                    <div class="text-[10px] text-gray-400">GST: ₹{{ formatValue(summaryData.online_delivery_summary.zomato_gst) }}</div>
                                                </td>
                                            </tr>
                                            <!-- Swiggy Orders -->
                                            <tr class="hover:bg-slate-50 transition-colors">
                                                <td class="py-2.5 px-3 font-semibold text-gray-800">Swiggy Orders</td>
                                                <td class="py-2.5 px-3 text-center font-bold text-gray-500">{{ summaryData.online_delivery_summary.swiggy_count }}</td>
                                                <td class="py-2.5 px-3 text-right">
                                                    <div>Sales: <span class="font-bold text-gray-800">₹{{ formatValue(summaryData.online_delivery_summary.swiggy_sales) }}</span></div>
                                                    <div class="text-[10px] text-gray-400">GST: ₹{{ formatValue(summaryData.online_delivery_summary.swiggy_gst) }}</div>
                                                </td>
                                            </tr>
                                            <!-- Total Sales / Total GST Row -->
                                            <tr class="bg-slate-50 font-bold border-t">
                                                <td class="py-2.5 px-3 text-gray-800" colspan="2">Total Online Sales</td>
                                                <td class="py-2.5 px-3 text-right text-primary">₹{{ formatValue(summaryData.online_delivery_summary.total_sales) }}</td>
                                            </tr>
                                            <tr class="bg-slate-50 font-bold">
                                                <td class="py-2.5 px-3 text-gray-800" colspan="2">Total Online GST</td>
                                                <td class="py-2.5 px-3 text-right text-gray-800">₹{{ formatValue(summaryData.online_delivery_summary.total_gst) }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- No Data State -->
                <div v-if="summaryData && (!summaryData.billing_summary || summaryData.billing_summary.order_count === 0)" class="w-full bg-white border border-[#CBD5E1] rounded-lg p-12 text-center shadow-sm">
                    <div class="max-w-[240px] mx-auto mb-4">
                        <img class="w-full opacity-75" :src="ENV?.API_URL + '/images/default/not-found.png'" alt="No Data Found">
                    </div>
                    <h3 class="text-xl font-bold text-gray-700 mb-2">No Sales Activity Recorded</h3>
                    <p class="text-gray-500 max-w-md mx-auto text-sm">
                        There are no completed orders or active sales data found for the selected branch and date range. Please try selecting a different branch or date.
                    </p>
                </div>

            </div>
        </div>
    </div>
</template>

<script>
import LoadingComponent from "../components/LoadingComponent.vue";
import Datepicker from "@vuepic/vue-datepicker";
import "@vuepic/vue-datepicker/dist/main.css";
import { ref } from 'vue';
import { endOfMonth, endOfYear, startOfMonth, startOfYear, subDays, startOfWeek, endOfWeek } from 'date-fns';
import appService from "../../../services/appService";
import alertService from "../../../services/alertService";
import axios from "axios";
import ENV from "../../../config/env";

export default {
    name: "ExecutiveSalesSummaryComponent",
    components: {
        LoadingComponent,
        Datepicker
    },
    setup() {
        const date = ref();
        const presetRanges = ref([
            { label: 'Today', range: [new Date(), new Date()] },
            { label: 'Yesterday', range: [subDays(new Date(), 1), subDays(new Date(), 1)] },
            { label: 'This Week', range: [startOfWeek(new Date(), { weekStartsOn: 1 }), endOfWeek(new Date(), { weekStartsOn: 1 })] },
            { label: 'This Month', range: [startOfMonth(new Date()), endOfMonth(new Date())] },
            { label: 'This Year', range: [startOfYear(new Date()), endOfYear(new Date())] }
        ]);

        return {
            date,
            presetRanges
        };
    },
    data() {
        return {
            loading: {
                isActive: false
            },
            ENV: ENV,
            showFilterPanel: false,
            activeQuickFilter: 'today',
            summaryData: null,
            branches: [],
            employees: [],
            props: {
                form: {
                    date: [new Date(), new Date()] // Defaults to Today like POS layout
                },
                search: {
                    branch_id: null,
                    cashier_id: null,
                    order_type: 'all',
                    payment_method: 'all',
                    from_date: "",
                    to_date: ""
                }
            }
        };
    },
    computed: {
        setting() {
            return this.$store.getters.setting;
        },
        activeBranch() {
            return this.$store.getters['backendGlobalState/branchShow'] || {};
        }
    },
    watch: {
        activeBranch(newBranch) {
            if (newBranch && newBranch.id) {
                this.props.search.branch_id = newBranch.id;
                this.fetchSummary();
            }
        }
    },
    mounted() {
        // Auto-set branch from the global branch switcher
        const branch = this.$store.getters['backendGlobalState/branchShow'];
        if (branch && branch.id) {
            this.props.search.branch_id = branch.id;
        }
        this.fetchFilterOptions();
        this.applyDateRange(this.props.form.date);
        this.fetchSummary();
    },
    methods: {
        toggleFilter() {
            this.showFilterPanel = !this.showFilterPanel;
        },
        applyQuickDate(type) {
            this.activeQuickFilter = type;
            const today = new Date();
            let range = [today, today];

            if (type === 'today') {
                range = [today, today];
            } else if (type === 'yesterday') {
                const yest = subDays(today, 1);
                range = [yest, yest];
            }

            this.props.form.date = range;
            this.applyDateRange(range);
            this.fetchSummary();
        },
        handleDate(val) {
            this.activeQuickFilter = null;
            if (val) {
                this.applyDateRange(val);
            } else {
                this.props.search.from_date = "";
                this.props.search.to_date = "";
            }
        },
        formatDate(date) {
            if (!date) return "";
            const d = new Date(date);
            let month = '' + (d.getMonth() + 1);
            let day = '' + d.getDate();
            const year = d.getFullYear();

            if (month.length < 2) month = '0' + month;
            if (day.length < 2) day = '0' + day;

            return [year, month, day].join('-');
        },
        applyDateRange(dateArr) {
            if (Array.isArray(dateArr) && dateArr.length > 0) {
                this.props.search.from_date = this.formatDate(dateArr[0]);
                this.props.search.to_date = dateArr[1] ? this.formatDate(dateArr[1]) : this.formatDate(dateArr[0]);
            }
        },
        fetchFilterOptions() {
            // Load branches using store
            this.$store.dispatch('branch/lists', {
                order_column: "id",
                order_type: "asc",
                status: 5 // statusEnum.ACTIVE is 5
            }).then((res) => {
                const list = this.$store.getters['branch/lists'];
                this.branches = [{ id: 'all', name: 'All Branches' }, ...list];
            }).catch((err) => {
                console.error("Failed to load branches", err);
            });

            // Load employees (cashiers) using store
            this.$store.dispatch('employee/lists', {
                order_column: "id",
                order_type: "asc",
                status: 5 // statusEnum.ACTIVE is 5
            }).then((res) => {
                const list = this.$store.getters['employee/lists'];
                this.employees = [{ id: 'all', name: 'All Operators' }, ...list];
            }).catch((err) => {
                console.error("Failed to load employees", err);
            });
        },
        fetchSummary() {
            this.loading.isActive = true;
            axios.get('admin/executive-summary', { params: this.props.search }).then((res) => {
                this.summaryData = res.data.data;
                this.loading.isActive = false;
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err.response?.data?.message || "Failed to fetch summary data.");
            });
        },
        search() {
            this.showFilterPanel = false;
            this.fetchSummary();
        },
        clear() {
            this.activeQuickFilter = 'today';
            this.props.form.date = [new Date(), new Date()];
            this.applyDateRange(this.props.form.date);
            // Keep the active branch — reset only other filters
            this.props.search.cashier_id = null;
            this.props.search.order_type = 'all';
            this.props.search.payment_method = 'all';
            this.showFilterPanel = false;
            this.fetchSummary();
        },
        xls() {
            this.loading.isActive = true;
            axios.get('admin/executive-summary/export', {
                params: this.props.search,
                responseType: 'blob'
            }).then((res) => {
                this.loading.isActive = false;
                const blob = new Blob([res.data], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                const link = document.createElement('a');
                link.href = window.URL.createObjectURL(blob);
                link.download = "Executive-Sales-Summary.xlsx";
                link.click();
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error("Failed to export Excel report.");
            });
        },
        pdf() {
            this.loading.isActive = true;
            axios.get('admin/executive-summary/pdf', {
                params: this.props.search,
                responseType: 'blob'
            }).then((res) => {
                this.loading.isActive = false;
                const blob = new Blob([res.data], { type: 'application/pdf' });
                const link = document.createElement('a');
                link.href = window.URL.createObjectURL(blob);
                link.download = "Executive-Sales-Summary.pdf";
                link.click();
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error("Failed to export PDF report.");
            });
        },
        savePdf() {
            this.pdf();
        },
        formatValue(val) {
            const decimalPoints = this.setting?.site_digit_after_decimal_point || 2;
            return Number(val || 0).toFixed(Number(decimalPoints));
        },
        notImplementedAlert() {
            alertService.info("This feature is currently configured to use thermal print service fallback options.");
        }
    }
};
</script>

<style scoped>
/* Strict structural formatting */
.f-b-custom-select {
    border-radius: 6px !important;
}
</style>
