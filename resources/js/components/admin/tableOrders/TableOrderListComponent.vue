<template>
    <LoadingComponent :props="loading" />
    <div class="col-12 desktop-only">
        <div class="db-card">
            <div class="db-card-header border-none">
                <h3 class="db-card-title">{{ $t("menu.table_orders") }}</h3>
                <div class="db-card-filter">
                    <TableLimitComponent :method="list" :search="props.search" :page="paginationPage" />
                    <FilterComponent @click.prevent="handleSlide('table-order-filter')" />
                    <div class="dropdown-group">
                        <ExportComponent />
                        <div
                            class="dropdown-list db-card-filter-dropdown-list transition-all duration-300 scale-y-0 origin-top">
                            <PrintComponent :props="printObj" />
                            <ExcelComponent :method="xls" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-filter-div" id="table-order-filter">
                <form class="p-4 sm:p-5 mb-5" @submit.prevent="search">
                    <div class="row">
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="order_id" class="db-field-title after:hidden">{{
                                $t("label.order_id")
                                }}</label>
                            <input id="order_id" v-model="props.search.order_serial_no" type="text"
                                class="db-field-control" />
                        </div>

                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="searchStatus" class="db-field-title after:hidden">{{
                                $t("label.status")
                                }}</label>
                            <vue-select class="db-field-control f-b-custom-select" id="searchStatus"
                                v-model="props.search.status" :options="[
                                    { id: enums.orderStatusEnum.PENDING, name: $t('label.pending') },
                                    { id: enums.orderStatusEnum.ACCEPT, name: $t('label.accept') },
                                    { id: enums.orderStatusEnum.PREPARING, name: $t('label.preparing') },
                                    { id: enums.orderStatusEnum.PREPARED, name: $t('label.prepared') },
                                    { id: enums.orderStatusEnum.DELIVERED, name: $t('label.delivered') },
                                    { id: enums.orderStatusEnum.REJECTED, name: $t('label.rejected') },
                                ]" label-by="name" value-by="id" :closeOnSelect="true" :searchable="true"
                                :clearOnClose="true" placeholder="--" search-placeholder="--" />
                        </div>

                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="user_id" class="db-field-title">
                                {{ $t("label.customer") }}
                            </label>
                            <vue-select class="db-field-control f-b-custom-select" id="user_id"
                                v-model="props.search.user_id" :options="customers" label-by="name" value-by="id"
                                :closeOnSelect="true" :searchable="true" :clearOnClose="true" placeholder="--"
                                search-placeholder="--" />
                        </div>

                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="searchStartDate" class="db-field-title after:hidden">
                                {{ $t("label.date") }}
                            </label>
                            <Datepicker hideInputIcon autoApply :enableTimePicker="false" utc="false"
                                @update:modelValue="handleDate" v-model="props.form.date" range
                                :preset-ranges="presetRanges">
                                <template #yearly="{ label, range, presetDateRange }">
                                    <span @click="presetDateRange(range)">{{ label }}</span>
                                </template>
                            </Datepicker>
                        </div>

                        <div class="col-12">
                            <div class="flex flex-wrap gap-3 mt-4">
                                <button class="db-btn py-2 text-white bg-primary">
                                    <i class="lab lab-search-line lab-font-size-16"></i>
                                    <span>{{ $t("button.search") }}</span>
                                </button>
                                <button class="db-btn py-2 text-white bg-gray-600" @click="clear">
                                    <i class="lab lab-cross-line-2 lab-font-size-22"></i>
                                    <span>{{ $t("button.clear") }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="db-table-responsive">
                <table class="db-table stripe" id="print" :dir="direction">
                    <thead class="db-table-head">
                        <tr class="db-table-head-tr">
                            <th class="db-table-head-th">{{ $t("label.order_id") }}</th>
                            <th class="db-table-head-th">{{ $t("label.table_name") }}</th>
                            <th class="db-table-head-th">{{ $t("label.amount") }}</th>
                            <th class="db-table-head-th">{{ $t("label.date") }}</th>
                            <th class="db-table-head-th">{{ $t("label.status") }}</th>
                            <th class="db-table-head-th hidden-print" v-if="permissionChecker('table-orders')">
                                {{ $t("label.action") }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="db-table-body" v-if="orders.length > 0">
                        <tr class="db-table-body-tr" 
                            :class="newlyReceivedOrderIds.includes(order.id) ? 'new-order-highlight' : ''" 
                            v-for="order in orders" :key="order.id">
                            <td class="db-table-body-td">
                                {{ order.order_serial_no }}
                            </td>
                            <td class="db-table-body-td">
                                <span class="text-heading">
                                    {{ order.table_name || enums.orderTypeEnumArray[order.order_type] }}
                                </span>
                            </td>

                            <td class="db-table-body-td">{{ order.total_amount_price }}</td>
                            <td class="db-table-body-td">
                                {{ order.order_datetime }}
                            </td>
                            <td class="db-table-body-td">
                                <span v-if="order.table_session_status === 'closed'" class="db-badge bg-gray-100 text-gray-600 text-[10px] px-2 py-0.5 rounded-full capitalize">
                                    Closed
                                </span>
                                <span v-else :class="orderStatusClass(order.status)">
                                    {{ enums.orderStatusEnumArray[order.status] }}
                                </span>
                                <span :class="orderStatusClass(order.is_advance_order)"
                                    v-if="order.is_advance_order === enums.isAdvanceOrderEnum.YES">
                                    {{ $t("label.advance") }}
                                </span>
                            </td>
                            <td class="db-table-body-td hidden-print" v-if="permissionChecker('table-orders')">
                                <div class="flex justify-start items-center sm:items-start sm:justify-start gap-1.5">
                                    <SmIconViewComponent :link="'admin.table.order.show'" :id="order.id"
                                        v-if="permissionChecker('table-orders')" />

                                    <a :href="tableMenuLink(order)" target="_blank"
                                       class="db-table-action transition-all w-8 h-8 rounded-md bg-purple-100 flex items-center justify-center text-purple-600 hover:bg-purple-500 hover:text-white"
                                       v-if="permissionChecker('table-orders')" title="Web">
                                        <i class="fa-solid fa-globe"></i>
                                        <span class="db-tooltip">Web</span>
                                    </a>

                                    <button type="button" @click="changeStatus(order, enums.orderStatusEnum.ACCEPT)" 
                                            class="db-table-action transition-all w-8 h-8 rounded-md bg-green-100 flex items-center justify-center text-green-600 hover:bg-green-500 hover:text-white"
                                            v-if="order.status === enums.orderStatusEnum.PENDING">
                                        <i class="lab lab-save"></i>
                                        <span class="db-tooltip">{{ $t('button.accept') }}</span>
                                    </button>

                                    <button type="button" @click="changePaymentStatus(order, 'paid_and_close')" 
                                            class="db-table-action transition-all w-8 h-8 rounded-md bg-blue-100 flex items-center justify-center text-blue-600 hover:bg-blue-500 hover:text-white"
                                            v-if="order.payment_status !== enums.paymentStatusEnum.PAID && order.status !== enums.orderStatusEnum.CANCELED && order.status !== enums.orderStatusEnum.REJECTED">
                                        <i class="lab lab-card-2"></i>
                                        <span class="db-tooltip">Paid & Close</span>
                                    </button>

                                    <button type="button" @click="changeStatus(order, enums.orderStatusEnum.REJECTED)" 
                                            class="db-table-action transition-all w-8 h-8 rounded-md bg-red-100 flex items-center justify-center text-red-600 hover:bg-red-500 hover:text-white"
                                            v-if="order.status !== enums.orderStatusEnum.REJECTED && order.status !== enums.orderStatusEnum.CANCELED && order.status !== enums.orderStatusEnum.DELIVERED">
                                        <i class="lab lab-close"></i>
                                        <span class="db-tooltip">{{ $t('button.reject') }}</span>
                                    </button>
                                     
                                     <button type="button" @click="printKDS(order)" 
                                             class="db-table-action transition-all w-8 h-8 rounded-md bg-orange-100 flex items-center justify-center text-orange-600 hover:bg-orange-500 hover:text-white"
                                             v-if="permissionChecker('table-orders')" title="Print KDS">
                                         <i class="lab lab-printer-line"></i>
                                         <span class="db-tooltip">Print KDS</span>
                                     </button>

                                     <button type="button" @click="printInvoice(order)" 
                                             class="db-table-action transition-all w-8 h-8 rounded-md bg-yellow-100 flex items-center justify-center text-yellow-600 hover:bg-yellow-500 hover:text-white"
                                             v-if="permissionChecker('table-orders')" title="Print Invoice">
                                         <i class="fa-solid fa-file-invoice"></i>
                                         <span class="db-tooltip">Print Invoice</span>
                                     </button>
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
                                    <span class="d-block mt-3 text-lg">{{ $t('message.no_data_available') }}</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between border-t border-gray-200 bg-white px-4 py-6"
                v-if="orders.length > 0">
                <PaginationSMBox :pagination="pagination" :method="list" />
                <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
                    <PaginationTextComponent :props="{ page: paginationPage }" />
                    <PaginationBox :pagination="pagination" :method="list" />
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile View -->
    <div class="col-12 mobile-only">
        <!-- Status Tabs Sticky Bar -->
        <OrderStatusTabs
            :activeStatus="props.search.status"
            :orders="orders"
            :enums="enums"
            @tab-click="handleTabClick"
        />

        <!-- Orders Cards Container -->
        <div class="p-4 space-y-3" v-if="orders.length > 0">
            <OrderCard
                v-for="order in orders"
                :key="order.id"
                :order="order"
                :enums="enums"
                :itemsText="getOrderItemsString(order.id)"
                @view="viewOrder"
                @accept="changeStatus(order, enums.orderStatusEnum.ACCEPT)"
                @reject="changeStatus(order, enums.orderStatusEnum.REJECTED)"
                @print="printKDS(order)"
                @invoice="printInvoice(order)"
                @paid-and-close="changePaymentStatus(order, 'paid_and_close')"
            />

            <!-- Mobile Pagination -->
            <div class="flex items-center justify-between border-t border-gray-200 bg-white py-4 mt-4">
                <PaginationSMBox :pagination="pagination" :method="list" />
            </div>
        </div>

        <!-- No Data View on Mobile -->
        <div class="p-8 text-center" v-else>
            <div class="max-w-[200px] mx-auto mt-2">
                <img class="w-full h-full" :src="ENV.API_URL + '/images/default/not-found.png'" alt="Not Found">
            </div>
            <span class="block mt-3 text-base text-gray-500">{{ $t('message.no_data_available') }}</span>
        </div>
    </div>

    <!-- Hidden KDS Print Area -->
    <button v-print="printKdsObj" id="kds-print-btn" class="hidden"></button>
    <div class="hidden">
        <div id="kds-print-area">
            <div v-if="kdsOrder" class="kot-print-layout text-heading" style="width: 100%; max-width: 80mm; font-family: monospace; padding: 2px 0 10px 0; background: white; color: black; box-sizing: border-box;">
                <div style="text-align: center; border-bottom: 1px dashed #000; padding-bottom: 8px; margin-bottom: 8px;">
                    <span style="font-size: 18px; font-weight: bold; text-transform: uppercase; display: inline-block;">K.O.T</span>
                    <span v-if="kdsOrder.kot_token_no || kdsOrder.token" style="font-size: 14px; font-weight: 600; display: inline-block;">
                        &nbsp;|&nbsp;Token No: {{ kdsOrder.kot_token_no || kdsOrder.token }}
                    </span>
                    <span v-if="kdsOrder.order_type" style="font-size: 14px; font-weight: 600; display: inline-block;">
                        &nbsp;|&nbsp;Type: {{ enums.orderTypeEnumArray[kdsOrder.order_type] }}
                    </span>
                    <div style="font-size: 14px; margin-top: 4px; font-weight: 600;">
                        <span v-if="kdsOrder.table_name">Table: {{ kdsOrder.table_name }}</span>
                        &nbsp;&nbsp;<span>Date: {{ kdsOrder.order_datetime }}</span>
                    </div>
                </div>
                
                <table style="width: 100%; font-size: 14px; border-collapse: collapse;">
                    <thead>
                        <tr style="border-bottom: 1px dashed #000;">
                            <th style="text-align: left; padding: 4px 0; width: 30px;">Qty</th>
                            <th style="text-align: left; padding: 4px 0;">Item Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in kdsOrder.order_items" :key="item.id" style="border-bottom: 1px dashed #eee;">
                            <td style="padding: 6px 0; font-size: 16px; font-weight: bold; vertical-align: top;">{{ item.quantity }}</td>
                            <td style="padding: 6px 0; font-size: 14px; vertical-align: top;">
                                <div style="font-weight: bold;">{{ item.item_name }}</div>
                                <div v-if="item.item_variations && Object.keys(item.item_variations).length > 0" style="font-size: 11px; margin-top: 2px;">
                                    <span v-for="(v, index) in item.item_variations" :key="index">
                                        {{ v.variation_name || 'Size' }}: {{ v.name }}<span v-if="index + 1 < Object.keys(item.item_variations).length">, </span>
                                    </span>
                                </div>
                                <div v-if="item.item_extras && item.item_extras.length > 0" style="font-size: 11px; margin-top: 2px;">
                                    Extras: 
                                    <span v-for="(e, index) in item.item_extras" :key="index">
                                        {{ e.name }}<span v-if="index + 1 < item.item_extras.length">, </span>
                                    </span>
                                </div>
                                <div v-if="item.instruction" style="font-size: 11px; color: #555; margin-top: 2px; font-style: italic;">
                                    Inst: {{ item.instruction }}
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
                
                <div style="border-top: 1px dashed #000; margin-top: 8px; padding-top: 8px; font-size: 13px;">
                    <table style="width: 100%; font-family: monospace;">
                        <tbody>
                            <tr>
                                <td style="text-align: left; padding: 2px 0; font-weight: bold; text-transform: uppercase; font-size: 12px;">Payment Type:</td>
                                <td style="text-align: right; padding: 2px 0; font-size: 12px;">
                                    <span v-if="kdsOrder.transaction">
                                        {{ kdsOrder.transaction.payment_method }}
                                    </span>
                                    <span v-else-if="kdsOrder.pos_payment_method === 1">Cash</span>
                                    <span v-else-if="kdsOrder.pos_payment_method === 2">Card</span>
                                    <span v-else-if="kdsOrder.pos_payment_method === 3">UPI/QR</span>
                                    <span v-else-if="kdsOrder.pos_payment_method === 4">Other</span>
                                    <span v-else>
                                        {{ enums.paymentTypeEnumArray[kdsOrder.payment_method] }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td style="text-align: left; padding: 2px 0; font-weight: bold; text-transform: uppercase; font-size: 12px;">Total Amount:</td>
                                <td style="text-align: right; padding: 2px 0; font-weight: bold; font-size: 12px;">{{ kdsOrder.total_currency_price }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div style="border-top: 1px dashed #000; margin-top: 8px; padding-top: 8px; font-size: 12px; text-align: center;">
                    <div style="margin-top: 4px; font-weight: bold;">Branch: {{ kdsOrder.branch_name || (branch ? branch.name : '') }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden Invoice Print Area -->
    <button v-print="printInvoiceObj" id="invoice-print-btn" class="hidden"></button>
    <div class="hidden">
        <div id="invoice-print-area" style="width: 80mm; font-family: sans-serif; padding: 10px; background: white; color: black;" :dir="direction">
            <div v-if="invoiceOrder" class="modal-body">
                <div style="text-align: center; padding-bottom: 14px; border-bottom: 1px dashed #000;">
                    <h3 style="font-size: 24px; font-weight: bold; margin: 0 0 4px 0;">{{ branch.name }}</h3>
                    <h4 style="font-size: 14px; font-weight: normal; margin: 0 0 4px 0;">{{ branch.address }}</h4>
                    <h5 style="font-size: 14px; font-weight: normal; margin: 0;">Tel: {{ branch.phone }}</h5>
                </div>

                <table style="width: 100%; margin: 6px 0;">
                    <tbody>
                        <tr>
                            <td style="font-size: 12px; text-align: left; padding: 2px 0;">
                                {{ $t("button.order") }} #{{ invoiceOrder.order_serial_no }}
                            </td>
                        </tr>
                        <tr>
                            <td style="font-size: 12px; text-align: left; padding: 2px 0;">{{ invoiceOrder.order_date }}</td>
                            <td style="font-size: 12px; text-align: right; padding: 2px 0;">{{ invoiceOrder.order_time }}</td>
                        </tr>
                    </tbody>
                </table>

                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="border-top: 1px dashed #000; border-bottom: 1px dashed #000;">
                            <th scope="col" style="padding: 4px 0; font-weight: normal; font-size: 12px; text-align: left; width: 32px;">
                                {{ $t("label.qty") }}
                            </th>
                            <th scope="col" style="padding: 4px 0; font-weight: normal; font-size: 12px; text-align: left;">
                                <div style="display: flex; justify-content: space-between; width: 100%;">
                                    <span>{{ $t("label.item_description") }}</span>
                                    <span>{{ $t("label.price") }}</span>
                                </div>
                            </th>
                        </tr>
                    </thead>

                    <tbody style="border-bottom: 1px dashed #000;">
                        <tr v-if="invoiceOrder.order_items && invoiceOrder.order_items.length > 0" v-for="item in invoiceOrder.order_items" :key="item.id">
                            <td style="text-align: left; font-weight: normal; vertical-align: top; padding: 4px 0; font-size: 12px;">
                                {{ item.quantity }}
                            </td>
                            <td style="text-align: left; font-weight: normal; vertical-align: top; padding: 4px 0;">
                                <div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                                    <h4 style="font-size: 14px; font-weight: normal; margin: 0; text-transform: capitalize;">{{ item.item_name }}</h4>
                                    <p style="font-size: 12px; margin: 0;">
                                        {{ item.total_without_tax_currency_price }}
                                    </p>
                                </div>
                                <p v-if="item.item_variations && Object.keys(item.item_variations).length !== 0"
                                    style="font-size: 12px; font-weight: normal; margin: 2px 0 0 0; max-width: 200px; color: #666;">
                                    <span v-for="(variation, index) in item.item_variations">
                                        {{ variation.variation_name }}: {{ variation.name }}
                                        <span v-if="index + 1 < Object.keys(item.item_variations).length">, </span>
                                    </span>
                                </p>
                                <p v-if="item.item_extras && item.item_extras.length > 0"
                                    style="font-size: 12px; font-weight: normal; margin: 2px 0 0 0; max-width: 200px; color: #666;">
                                    {{ $t("label.extras") }}:
                                    <span v-for="(extra, index) in item.item_extras">
                                        {{ extra.name }}
                                        <span v-if="index + 1 < item.item_extras.length">, </span>
                                    </span>
                                </p>
                                <p v-if="item.instruction"
                                    style="font-size: 12px; font-weight: normal; margin: 2px 0 0 0; max-width: 200px; color: #666; font-style: italic;">
                                    {{ $t("label.instruction") }}: {{ item.instruction }}
                                </p>

                                <div v-if="item.tax_rate > 0" style="display: flex; justify-content: space-between; align-items: center; width: 100%; margin-top: 2px;">
                                    <p style="font-size: 12px; font-weight: normal; margin: 0; color: #666;">
                                        {{ item.tax_name }} ({{ item.tax_currency_rate }} {{ item.tax_type }})
                                    </p>
                                    <p style="font-size: 12px; font-weight: normal; margin: 0; color: #666;">
                                        {{ item.tax_currency_amount }}
                                    </p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div style="padding: 8px 0 8px 28px;">
                    <table style="width: 100%;">
                        <tbody>
                            <tr>
                                <td style="font-size: 12px; text-align: left; padding: 2px 0; text-transform: uppercase;">
                                    {{ $t("label.subtotal") }}:
                                </td>
                                <td style="font-size: 12px; text-align: right; padding: 2px 0;">
                                    {{ invoiceOrder.subtotal_without_tax_currency_price }}
                                </td>
                            </tr>
                            <tr>
                                <td style="font-size: 12px; text-align: left; padding: 2px 0; text-transform: uppercase;">
                                    {{ $t("label.total_tax") }}:
                                </td>
                                <td style="font-size: 12px; text-align: right; padding: 2px 0;">
                                    {{ invoiceOrder.total_tax_currency_price }}
                                </td>
                            </tr>

                            <tr>
                                <td style="font-size: 12px; text-align: left; padding: 2px 0; font-weight: bold; text-transform: uppercase;">
                                    {{ $t("label.total") }}:
                                </td>
                                <td style="font-size: 12px; text-align: right; padding: 2px 0; font-weight: bold;">
                                    {{ invoiceOrder.total_currency_price }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div style="font-size: 12px; padding: 4px 0; border-top: 1px dashed #000; border-bottom: 1px dashed #000;">
                    <table style="width: 100%;">
                        <tbody>
                            <tr>
                                <td style="padding: 2px 0; width: 100px;"> {{ $t('label.order_type') }}:</td>
                                <td style="padding: 2px 0;">{{ enums.orderTypeEnumArray[invoiceOrder.order_type] }}</td>
                            </tr>
                            <tr>
                                <td style="padding: 2px 0; width: 100px;">{{ $t("label.payment_type") }}:</td>
                                <td v-if="invoiceOrder.transaction" style="padding: 2px 0;">
                                    {{ invoiceOrder.transaction.payment_method }}
                                </td>
                                <td v-else-if="invoiceOrder.pos_payment_method === 1" style="padding: 2px 0;">Cash</td>
                                <td v-else-if="invoiceOrder.pos_payment_method === 2" style="padding: 2px 0;">Card</td>
                                <td v-else-if="invoiceOrder.pos_payment_method === 3" style="padding: 2px 0;">UPI/QR</td>
                                <td v-else-if="invoiceOrder.pos_payment_method === 4" style="padding: 2px 0;">Other</td>
                                <td v-else style="padding: 2px 0;">
                                    {{ enums.paymentTypeEnumArray[invoiceOrder.payment_method] }}
                                </td>
                            </tr>
                            <tr>
                                <td style="padding: 2px 0; width: 100px;">{{ $t('label.delivery_time') }}:</td>
                                <td style="padding: 2px 0;">{{ invoiceOrder.delivery_date }} {{ invoiceOrder.delivery_time }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <h4 v-if="invoiceOrder.token"
                    style="padding: 8px 0; text-transform: capitalize; font-size: 20px; font-weight: bold; text-align: center; border-bottom: 1px dashed #000; margin: 0;">
                    {{ $t('label.token') }} #{{ invoiceOrder.token }}
                </h4>

                <div style="text-align: center; padding-top: 8px; padding-bottom: 16px;">
                    <p style="font-size: 11px; margin: 0; text-transform: capitalize;">
                        {{ $t("message.thank_you") }}
                    </p>
                </div>

                <div style="display: flex; flex-direction: column; align-items: flex-end;">
                    <h5 style="font-size: 8px; font-weight: normal; text-align: left; width: 46px; margin: 0; line-height: 10px;">
                        {{ $t("label.powered_by") }}
                    </h5>
                    <h6 style="font-size: 12px; font-weight: normal; margin: 0; line-height: 16px;">{{ branch.name }}</h6>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
import LoadingComponent from "../components/LoadingComponent";
import alertService from "../../../services/alertService";
import PaginationTextComponent from "../components/pagination/PaginationTextComponent";
import PaginationBox from "../components/pagination/PaginationBox";
import PaginationSMBox from "../components/pagination/PaginationSMBox";
import appService from "../../../services/appService";
import RawBTService from "../../../services/RawBTService";
import orderStatusEnum from "../../../enums/modules/orderStatusEnum";
import orderTypeEnum from "../../../enums/modules/orderTypeEnum";
import TableLimitComponent from "../components/TableLimitComponent";
import SmIconDeleteComponent from "../components/buttons/SmIconDeleteComponent";
import SmIconViewComponent from "../components/buttons/SmIconViewComponent";
import FilterComponent from "../components/buttons/collapse/FilterComponent";
import ExportComponent from "../components/buttons/export/ExportComponent";
import PrintComponent from "../components/buttons/export/PrintComponent";
import ExcelComponent from "../components/buttons/export/ExcelComponent";
import Datepicker from "@vuepic/vue-datepicker";
import "@vuepic/vue-datepicker/dist/main.css";
import { ref } from "vue";
import { endOfMonth, endOfYear, startOfMonth, startOfYear, subMonths } from "date-fns";
import statusEnum from "../../../enums/modules/statusEnum";
import isAdvanceOrderEnum from "../../../enums/modules/isAdvanceOrderEnum";
import displayModeEnum from "../../../enums/modules/displayModeEnum";
import sourceEnum from "../../../enums/modules/sourceEnum";
import paymentStatusEnum from "../../../enums/modules/paymentStatusEnum";
import ENV from '../../../config/env';
import paymentTypeEnum from "../../../enums/modules/paymentTypeEnum";
import print from "vue3-print-nb";
import OrderStatusTabs from "./OrderStatusTabs.vue";
import OrderCard from "./OrderCard.vue";
import OrderActionButtons from "./OrderActionButtons.vue";
import OrderBadge from "./OrderBadge.vue";
import OrderItemSummary from "./OrderItemSummary.vue";

export default {
    name: "TableOrderListComponent",
    components: {
        TableLimitComponent,
        PaginationSMBox,
        PaginationBox,
        PaginationTextComponent,
        LoadingComponent,
        SmIconDeleteComponent,
        SmIconViewComponent,
        FilterComponent,
        ExportComponent,
        PrintComponent,
        ExcelComponent,
        Datepicker,
        OrderStatusTabs,
        OrderCard,
        OrderActionButtons,
        OrderBadge,
        OrderItemSummary,
    },
    directives: {
        print,
    },
    setup() {
        const date = ref();

        const presetRanges = ref([
            { label: "Today", range: [new Date(), new Date()] },
            { label: "This month", range: [startOfMonth(new Date()), endOfMonth(new Date())] },
            {
                label: "Last month",
                range: [
                    startOfMonth(subMonths(new Date(), 1)),
                    endOfMonth(subMonths(new Date(), 1)),
                ],
            },
            { label: "This year", range: [startOfYear(new Date()), endOfYear(new Date())] },
            {
                label: "This year (slot)",
                range: [startOfYear(new Date()), endOfYear(new Date())],
                slot: "yearly",
            },
        ]);

        return {
            date,
            presetRanges,
        };
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            enums: {
                orderStatusEnum: orderStatusEnum,
                orderTypeEnum: orderTypeEnum,
                isAdvanceOrderEnum: isAdvanceOrderEnum,
                paymentStatusEnum: paymentStatusEnum,
                paymentTypeEnum: paymentTypeEnum,
                orderStatusEnumArray: {
                    [orderStatusEnum.PENDING]: this.$t("label.pending"),
                    [orderStatusEnum.ACCEPT]: this.$t("label.accept"),
                    [orderStatusEnum.PREPARING]: this.$t("label.preparing"),
                    [orderStatusEnum.PREPARED]: this.$t("label.prepared"),
                    [orderStatusEnum.OUT_FOR_DELIVERY]: this.$t("label.out_for_delivery"),
                    [orderStatusEnum.DELIVERED]: this.$t("label.delivered"),
                    [orderStatusEnum.CANCELED]: this.$t("label.canceled"),
                    [orderStatusEnum.REJECTED]: this.$t("label.rejected"),
                    [orderStatusEnum.RETURNED]: this.$t("label.returned"),
                },
                orderTypeEnumArray: {
                    [orderTypeEnum.DELIVERY]: this.$t("label.delivery"),
                    [orderTypeEnum.TAKEAWAY]: this.$t("label.takeaway"),
                    [orderTypeEnum.DINING_TABLE]: this.$t("label.dining_table"),
                },
                paymentTypeEnumArray: {
                    [paymentTypeEnum.CASH_ON_DELIVERY]: this.$t("label.cash_on_delivery"),
                },
            },
            printLoading: true,
            printObj: {
                id: "print",
                popTitle: this.$t("menu.table_orders"),
            },
            props: {
                form: {
                    date: null,
                },
                search: {
                    paginate: 1,
                    page: 1,
                    per_page: 10,
                    order_column: "order_datetime",
                    order_by: "desc",
                    order_serial_no: "",
                    user_id: null,
                    order_type: orderTypeEnum.DINING_TABLE,
                    exceptSource: sourceEnum.POS,
                    status: null,
                    from_date: "",
                    to_date: "",
                },
            },
            ENV: ENV,
            kdsOrder: null,
            invoiceOrder: null,
            printKdsObj: {
                id: "kds-print-area",
                popTitle: "KDS Receipt",
            },
            printInvoiceObj: {
                id: "invoice-print-area",
                popTitle: "Order Invoice",
            },
            newlyReceivedOrderIds: [],
            knownOrderIds: [],
            pollingTimer: null,
            orderDetailsMap: {},
        };
    },
    mounted() {
        this.list().then(() => {
            if (this.orders && this.orders.length > 0) {
                this.knownOrderIds = this.orders.map(o => o.id);
            }
        });
        this.$store.dispatch("user/lists", {
            order_column: "id",
            order_type: "asc",
            status: statusEnum.ACTIVE,
        });
        this.pollingTimer = setInterval(() => {
            this.pollOrders();
        }, 10000);
    },
    beforeUnmount() {
        if (this.pollingTimer) {
            clearInterval(this.pollingTimer);
        }
    },
    computed: {
        orders: function () {
            return this.$store.getters["tableOrder/lists"];
        },
        customers: function () {
            return this.$store.getters["user/lists"];
        },
        pagination: function () {
            return this.$store.getters["tableOrder/pagination"];
        },
        paginationPage: function () {
            return this.$store.getters["tableOrder/page"];
        },
        direction: function () {
            return this.$store.getters['frontendLanguage/show'].display_mode === displayModeEnum.RTL ? 'rtl' : 'ltr';
        },
        branch: function () {
            return this.$store.getters["backendGlobalState/branchShow"];
        },
    },
    methods: {
        permissionChecker(e) {
            return appService.permissionChecker(e);
        },
        statusClass: function (status) {
            return appService.statusClass(status);
        },
        orderStatusClass: function (status) {
            return appService.orderStatusClass(status);
        },
        textShortener: function (text, number = 30) {
            return appService.textShortener(text, number);
        },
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
                this.props.form.date = null;
                this.props.search.from_date = null;
                this.props.search.to_date = null;
            }
        },
        clear: function () {
            this.props.search.paginate = 1;
            this.props.search.page = 1;
            this.props.search.order_by = "desc";
            this.props.search.order_serial_no = "";
            this.props.search.status = null;
            this.props.search.order_type = orderTypeEnum.DINING_TABLE;
            this.props.search.from_date = "";
            this.props.search.to_date = "";
            this.props.search.user_id = null;
            this.props.form.date = null;
            this.list();
        },
        list: function (page = 1) {
            this.loading.isActive = true;
            this.props.search.page = page;
            return new Promise((resolve, reject) => {
                this.$store
                    .dispatch("tableOrder/lists", this.props.search)
                    .then((res) => {
                        this.loading.isActive = false;
                        if (this.orders && this.orders.length > 0) {
                            this.knownOrderIds = this.orders.map(o => o.id);
                            this.orders.forEach(order => {
                                if (!this.orderDetailsMap[order.id]) {
                                    this.$store.dispatch("tableOrder/show", order.id).then(detailRes => {
                                        this.orderDetailsMap[order.id] = detailRes.data.data;
                                    }).catch(err => console.error("Error fetching detail:", err));
                                }
                            });
                        }
                        resolve(res);
                    })
                    .catch((err) => {
                        this.loading.isActive = false;
                        reject(err);
                    });
            });
        },
        pollOrders: function () {
            if (this.props.search.page === 1 && !this.loading.isActive) {
                this.$store
                    .dispatch("tableOrder/lists", this.props.search)
                    .then((res) => {
                        if (this.orders && this.orders.length > 0) {
                            const currentIds = this.orders.map(o => o.id);
                            currentIds.forEach(id => {
                                if (!this.knownOrderIds.includes(id)) {
                                    this.newlyReceivedOrderIds.push(id);
                                    this.knownOrderIds.push(id);
                                    setTimeout(() => {
                                        this.newlyReceivedOrderIds = this.newlyReceivedOrderIds.filter(x => x !== id);
                                    }, 20000);
                                }
                                if (!this.orderDetailsMap[id]) {
                                    this.$store.dispatch("tableOrder/show", id).then(detailRes => {
                                        this.orderDetailsMap[id] = detailRes.data.data;
                                    }).catch(err => console.error("Error fetching detail:", err));
                                }
                            });
                        }
                    })
                    .catch((err) => {
                        console.error("Polling error:", err);
                    });
            }
        },
        xls: function () {
            this.loading.isActive = true;
            this.$store
                .dispatch("tableOrder/export", this.props.search)
                .then((res) => {
                    this.loading.isActive = false;
                    const blob = new Blob([res.data], {
                        type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
                    });
                    const link = document.createElement("a");
                    link.href = URL.createObjectURL(blob);
                    link.download = this.$t("menu.table_orders");
                    link.click();
                    URL.revokeObjectURL(link.href);
                })
                .catch((err) => {
                    this.loading.isActive = false;
                    alertService.error(err.response.data.message);
                });
        },
        tableMenuLink: function (order) {
            if (!order.branch_name || !order.table_name) return '#';
            let branchSlug = order.branch_name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)+/g, '');
            let tableSlug = order.table_name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)+/g, '');
            let baseUrl = (ENV.API_URL || '').replace(/\/$/, '');
            return baseUrl + '/menu/' + branchSlug + '-' + tableSlug;
        },
        changeStatus: function (order, status) {
            try {
                this.loading.isActive = true;
                this.$store
                    .dispatch("tableOrder/changeStatus", {
                        id: order.id,
                        status: status,
                    })
                    .then((res) => {
                        this.loading.isActive = false;
                        alertService.successFlip(1, this.$t("label.status"));
                        if ((status === this.enums.orderStatusEnum.CANCELED || status === this.enums.orderStatusEnum.REJECTED) && order.table_session_id) {
                            this.tableSessionStatusChange(order.table_session_id, 'closed');
                        }
                        this.list(this.props.search.page);
                    })
                    .catch((err) => {
                        this.loading.isActive = false;
                        alertService.error(err.response.data.message);
                    });
            } catch (err) {
                this.loading.isActive = false;
                alertService.error(err.response.data.message);
            }
        },
        changePaymentStatus: function (order, status) {
            try {
                let actualStatus = status;
                let closeTable = false;
                if (status === 'paid_and_close') {
                    actualStatus = this.enums.paymentStatusEnum.PAID;
                    closeTable = true;
                }
                
                this.loading.isActive = true;
                this.$store
                    .dispatch("tableOrder/changePaymentStatus", {
                        id: order.id,
                        payment_status: actualStatus,
                    })
                    .then((res) => {
                        this.loading.isActive = false;
                        alertService.successFlip(1, this.$t("label.status"));
                        if (closeTable && order.table_session_id) {
                            this.tableSessionStatusChange(order.table_session_id, 'closed');
                        }
                        this.list(this.props.search.page);
                    })
                    .catch((err) => {
                        this.loading.isActive = false;
                        alertService.error(err.response.data.message);
                    });
            } catch (err) {
                this.loading.isActive = false;
                alertService.error(err.response.data.message);
            }
        },
        tableSessionStatusChange: function (sessionId, status) {
            try {
                this.$store
                    .dispatch("tableSession/changeStatus", {
                        id: sessionId,
                        status: status,
                    })
                    .then((res) => {
                        this.list(this.props.search.page);
                    })
                    .catch((err) => {
                        console.error(err);
                    });
            } catch (err) {
                console.error(err);
            }
        },
        printKDS: function (order) {
            RawBTService.printKOT(order.id, null, () => {
                this.loading.isActive = true;
                this.$store.dispatch("tableOrder/show", order.id)
                    .then((res) => {
                        this.kdsOrder = res.data.data;
                        this.loading.isActive = false;
                        this.$nextTick(() => {
                            setTimeout(() => {
                                const btn = document.getElementById('kds-print-btn');
                                if (btn) btn.click();
                            }, 100);
                        });
                    })
                    .catch((err) => {
                        this.loading.isActive = false;
                        alertService.error(err.response.data.message);
                    });
            });
        },
        printInvoice: function (order) {
            RawBTService.printInvoice(order.id, () => {
                this.loading.isActive = true;
                this.$store.dispatch("tableOrder/show", order.id)
                    .then((res) => {
                        this.invoiceOrder = res.data.data;
                        this.loading.isActive = false;
                        this.$nextTick(() => {
                            setTimeout(() => {
                                const btn = document.getElementById('invoice-print-btn');
                                if (btn) btn.click();
                            }, 100);
                        });
                    })
                    .catch((err) => {
                        this.loading.isActive = false;
                        alertService.error(err.response.data.message);
                    });
            });
        },
        mobileBorderClass: function(status) {
            if (status === this.enums.orderStatusEnum.PENDING) return 'border-l-custom-pending';
            if (status === this.enums.orderStatusEnum.ACCEPT) return 'border-l-custom-accept';
            if (status === this.enums.orderStatusEnum.PREPARING) return 'border-l-custom-preparing';
            if (status === this.enums.orderStatusEnum.PREPARED) return 'border-l-custom-prepared';
            if (status === this.enums.orderStatusEnum.DELIVERED) return 'border-l-custom-delivered';
            return 'border-l-custom-rejected';
        },
        mobileStatusBadgeClass: function(status) {
            if (status === this.enums.orderStatusEnum.PENDING) return 'bg-black text-white';
            if (status === this.enums.orderStatusEnum.ACCEPT) return 'bg-blue-100 text-blue-800';
            if (status === this.enums.orderStatusEnum.PREPARING) return 'bg-amber-100 text-amber-800';
            if (status === this.enums.orderStatusEnum.PREPARED) return 'bg-emerald-100 text-emerald-800';
            if (status === this.enums.orderStatusEnum.DELIVERED) return 'bg-gray-100 text-gray-800';
            return 'bg-red-100 text-red-800';
        },
        timeAgo: function(datetimeString) {
            if (!datetimeString) return '';
            try {
                const parts = datetimeString.split(' ');
                if (parts.length >= 2) {
                    const dateParts = parts[0].split('-');
                    const timeParts = parts[1].split(':');
                    let hour = parseInt(timeParts[0]);
                    const minute = parseInt(timeParts[1]);
                    const ampm = parts[2] ? parts[2].toLowerCase() : '';
                    if (ampm === 'pm' && hour < 12) hour += 12;
                    if (ampm === 'am' && hour === 12) hour = 0;
                    
                    const day = parseInt(dateParts[0]);
                    const month = parseInt(dateParts[1]) - 1;
                    const year = parseInt(dateParts[2]);
                    
                    const date = new Date(year, month, day, hour, minute);
                    const diffMs = new Date() - date;
                    const diffMins = Math.floor(diffMs / 60000);
                    if (diffMins < 1) return 'Just now';
                    if (diffMins < 60) return diffMins + 'm ago';
                    const diffHours = Math.floor(diffMins / 60);
                    if (diffHours < 24) return diffHours + 'h ago';
                    return parts[0];
                }
                return datetimeString;
            } catch (e) {
                return datetimeString;
            }
        },
        getOrderItemsString: function(orderId) {
            const details = this.orderDetailsMap[orderId];
            if (!details) return 'Loading items...';
            if (!details.order_items || details.order_items.length === 0) return 'No items';
            return details.order_items.map(item => {
                let name = `${item.quantity}x ${item.item_name}`;
                if (item.item_variations && Object.keys(item.item_variations).length > 0) {
                    const variations = Object.values(item.item_variations).map(v => v.name).join(', ');
                    name += ` (${variations})`;
                }
                return name;
            }).join(', ');
        },
        handleTabClick: function(status) {
            this.props.search.status = status;
            this.list(1);
        },
        viewOrder: function(order) {
            this.$router.push({ name: 'admin.table.order.show', params: { id: order.id } });
        }
    },
};
</script>

<style scoped>
@media print {
    .hidden-print {
        display: none !important;
    }
}
.db-table-body-tr {
    transition: background-color 0.5s ease, border-left-color 0.5s ease !important;
}
.new-order-highlight {
    background-color: #f0fdf4 !important;
    border-left: 4px solid #22c55e !important;
}
@media (min-width: 768px) {
    .mobile-only {
        display: none !important;
    }
    .desktop-only {
        display: block !important;
    }
}
@media (max-width: 767px) {
    .mobile-only {
        display: block !important;
    }
    .desktop-only {
        display: none !important;
    }
}
.scrollbar-none::-webkit-scrollbar {
    display: none;
}
.scrollbar-none {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
.border-l-custom-pending {
    border-left: 6px solid #000000 !important;
}
.border-l-custom-accept {
    border-left: 6px solid #3b82f6 !important;
}
.border-l-custom-preparing {
    border-left: 6px solid #f59e0b !important;
}
.border-l-custom-prepared {
    border-left: 6px solid #10b981 !important;
}
.border-l-custom-delivered {
    border-left: 6px solid #9ca3af !important;
}
.border-l-custom-rejected {
    border-left: 6px solid #ef4444 !important;
}
.sticky-top-header {
    position: sticky;
    top: 56px;
    z-index: 30;
}
</style>