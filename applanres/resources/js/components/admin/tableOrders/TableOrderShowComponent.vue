<template>
    <LoadingComponent :props="loading" />
    <TableOrderItemEditModal 
        v-if="showItemEditModal" 
        :orderItem="selectedOrderItem" 
        @close="showItemEditModal = false" 
        @saved="onItemEditSaved" 
    />
    <div class="col-12">
        <div class="db-card p-4">
            <div class="flex flex-wrap gap-y-5 items-end justify-between">
                <div>
                    <div class="flex flex-wrap items-start gap-y-2 gap-x-6 mb-5">
                        <p class="text-2xl font-medium">
                            {{ $t("label.order_id") }}:
                            <span class="text-heading"> #{{ order.order_serial_no }} </span>
                        </p>
                        <div class="flex items-center gap-2 mt-1.5">
                            <span :class="'text-xs capitalize h-5 leading-5 px-2 rounded-3xl text-[#FB4E4E] bg-[#FFDADA]' +
                                statusClass(order.payment_status)
                                ">
                                {{ paymentStatusEnumArray[order.payment_status] }}
                            </span>
                            <span :class="'text-xs capitalize px-2 rounded-3xl ' + orderStatusClass(order.status)
                                ">
                                {{ orderStatusEnumArray[order.status] }}
                            </span>

                            <span v-if="order.table_session_id" :class="'text-xs capitalize px-2 h-5 leading-5 rounded-3xl ' + (order.table_session_status === 'closed' ? 'text-white bg-[#FB4E4E]' : 'text-white bg-[#2AC769]')">
                                Status: {{ order.table_session_status ? order.table_session_status.replace('_', ' ') : 'Open' }}
                            </span>

                            <span v-if="order.is_advance_order === enums.isAdvanceOrderEnum.YES"
                                class="text-xs px-2 rounded-3xl advance-order py-0.5 px-2 rounded-full text-[10px] font-rubik leading-4 first-letter:capitalize whitespace-nowrap">
                                {{ $t("label.advance") }}
                            </span>
                        </div>
                    </div>
                    <ul class="flex flex-col gap-2">
                        <li class="flex items-center gap-2">
                            <i class="lab lab-calendar-line lab-font-size-16"></i>
                            <span class="text-xs">{{ order.order_datetime }}</span>
                        </li>
                        <li class="text-xs">
                            {{ $t("label.payment_type") }}:
                            <span v-if="order.transaction"
                                class="text-heading">
                                {{ order.transaction.payment_method }}
                            </span>
                            <span v-else-if="order.pos_payment_method === 1" class="text-heading">Cash</span>
                            <span v-else-if="order.pos_payment_method === 2" class="text-heading">Card</span>
                            <span v-else-if="order.pos_payment_method === 3" class="text-heading">UPI/QR</span>
                            <span v-else-if="order.pos_payment_method === 4" class="text-heading">Other</span>
                            <span v-else class="text-heading">
                                {{ paymentTypeEnumArray[order.payment_method] }}
                            </span>
                        </li>
                        <li class="text-xs">
                            {{ $t("label.order_type") }}:
                            <span class="text-heading">
                                {{ orderTypeEnumArray[order.order_type] }}
                            </span>
                        </li>

                        <li class="text-xs" v-if="order.table_name">
                            {{ $t("label.table_name") }}:
                            <span class="text-heading">
                                {{ order.table_name }}
                            </span>
                        </li>
                        <li class="text-xs" v-if="order.token">
                            {{ $t("label.token_no") }}:
                            <span class="text-heading">
                                #{{ order.token }}
                            </span>
                        </li>
                    </ul>
                </div>

                <div class="flex flex-wrap gap-3" v-if="order.status === enums.orderStatusEnum.PENDING">
                    <TableOrderReasonComponent />
                    <button type="button" @click="changeStatus(enums.orderStatusEnum.ACCEPT)"
                        class="flex items-center justify-center text-white gap-2 px-4 h-[38px] rounded shadow-db-card bg-[#2AC769]">
                        <i class="lab lab-save"></i>
                        <span class="text-sm capitalize text-white">{{ $t("button.accept") }}</span>
                    </button>
                </div>

                <div class="flex flex-wrap gap-3" v-else-if="order.status !== enums.orderStatusEnum.REJECTED &&
                    order.status !== enums.orderStatusEnum.CANCELED
                ">
                    <div class="relative" v-if="!order.token">
                        <TableOrderTokenComponent />
                    </div>

                    <!-- <a v-if="order.table_name" target="_blank" :href="'/menu/' + order.table_slug" 
                       style="background-color: #1672ff;" 
                       class="flex items-center justify-center text-white gap-2 px-4 h-[38px] rounded shadow-db-card">
                        <i class="lab lab-order lab-font-size-16 text-white"></i>
                        <span class="text-sm capitalize text-white">Add Items</span>
                    </a> -->

                    <!-- New dropdown for choosing Table -->
                    <div class="dropdown-group" v-if="order.table_name">
                        <button
                            class="min-w-[130px] flex items-center gap-4 justify-start text-sm capitalize appearance-none pl-2 h-[38px] rounded border border-primary bg-white text-primary dropdown-btn">
                            <span class="flex-1 text-start">
                                {{ order.table_name || 'Select Table' }}
                            </span>
                            <i class="lab lab-arrow-down-2 lab-font-size-17 mx-1"></i>
                        </button>
                        <ul
                            class="p-2 rounded-lg shadow-xl absolute top-10 ltr:right-0 rtl:left-0 z-10 bg-white transition-all duration-300 origin-top scale-y-0 dropdown-list w-[180px] max-h-[220px] overflow-y-auto">
                            <li class="active flex items-center gap-2 py-1 px-2.5 rounded-md cursor-pointer hover:bg-gray-100"
                                v-for="table in diningTables" :key="table.id"
                                @click="changeTable(table.id)">
                                <span class="text-heading capitalize text-sm"
                                    :class="order.dining_table_id === table.id ? 'text-primary' : ''">
                                    {{ table.name }}
                                </span>
                            </li>
                        </ul>
                    </div>

                    <!-- New dropdown for choosing Payment Type -->
                    <div class="dropdown-group" v-if="order.transaction === null">
                        <button
                            class="min-w-[120px] flex items-center gap-4 justify-start text-sm capitalize appearance-none pl-2 h-[38px] rounded border border-primary bg-white text-primary dropdown-btn">
                            <span class="flex-1 text-start">
                                {{ isSplitTableMode ? 'Split' : getPosPaymentMethodName(order.pos_payment_method) }}
                            </span>
                            <i class="lab lab-arrow-down-2 lab-font-size-17 mx-1"></i>
                        </button>
                        <ul
                            class="p-2 rounded-lg shadow-xl absolute top-10 ltr:right-0 rtl:left-0 z-10 bg-white transition-all duration-300 origin-top scale-y-0 dropdown-list w-full">
                            <li class="active flex items-center gap-2 py-1 px-2.5 rounded-md cursor-pointer hover:bg-gray-100"
                                v-for="method in posPaymentMethods" :key="method.value"
                                @click="method.value === 'split' ? openTableSplitModal() : changePosPaymentMethod(method.value)">
                                <span class="text-heading capitalize text-sm"
                                    :class="(method.value === 'split' ? isSplitTableMode : order.pos_payment_method === method.value) ? 'text-primary' : ''">
                                    {{ method.name }}
                                </span>
                            </li>
                        </ul>
                    </div>

                    <div class="dropdown-group" v-if="order.transaction === null">
                        <button
                            class="min-w-[97px] flex items-center gap-4 justify-start text-sm capitalize appearance-none pl-2 h-[38px] rounded border border-primary bg-white text-primary dropdown-btn">
                            <span class="flex-1 text-start">{{ paymentStatusEnumArray[order.payment_status]
                            }}</span>
                            <i class="lab lab-arrow-down-2 lab-font-size-17 mx-1"></i>
                        </button>
                        <ul
                            class="p-2 rounded-lg shadow-xl absolute top-10 ltr:right-0 rtl:left-0 z-10 bg-white transition-all duration-300 origin-top scale-y-0 dropdown-list w-full">
                            <li class="active flex items-center gap-2 py-1 px-2.5 rounded-md cursor-pointer hover:bg-gray-100"
                                v-for="paymentStatus in paymentStatusObject" :key="paymentStatus.value"
                                @click="changePaymentStatus(paymentStatus.value)">
                                <span class="text-heading capitalize text-sm"
                                    :class="isPaymentStatusActive(paymentStatus.value) ? 'text-primary' : ''">{{
                                        paymentStatus.name
                                    }}</span>

                            </li>
                        </ul>
                    </div>

                    <div class="dropdown-group">
                        <button
                            class="min-w-[150px] flex items-center justify-start text-sm capitalize appearance-none pl-2 h-[38px] rounded border border-primary bg-white text-primary dropdown-btn">
                            <span class="flex-1 text-start">{{ orderStatusEnumArray[order.status] }}</span>
                            <i class="lab lab-arrow-down-2 lab-font-size-17 mx-1"></i>
                        </button>
                        <ul
                            class="p-2 rounded-lg shadow-xl absolute top-10 ltr:right-0 rtl:left-0 z-10 bg-white transition-all duration-300 origin-top scale-y-0 dropdown-list w-full">
                            <li class="active flex items-center gap-2 py-1 px-2.5 rounded-md cursor-pointer hover:bg-gray-100"
                                v-for="status in orderStatusObject" :key="status.value"
                                @click="orderStatus(status.value)">
                                <span class="text-heading capitalize text-sm"
                                    :class="order.status === status.value ? 'text-primary' : ''">{{ status.name
                                    }}</span>

                            </li>
                        </ul>
                    </div>

                    <div class="dropdown-group hidden" v-if="order.table_session_id">
                        <button
                            class="min-w-[150px] flex items-center justify-start text-sm capitalize appearance-none pl-2 h-[38px] rounded border border-primary bg-white text-primary dropdown-btn"
                        >
                            <span class="flex-1 text-start"
                                >Table Session: {{ order.table_session_status ? order.table_session_status.replace('_', ' ') : 'Open' }}</span
                            >
                            <i class="lab lab-arrow-down-2 lab-font-size-17 mx-1"></i>
                        </button>
                        <ul
                            class="p-2 rounded-lg shadow-xl absolute top-10 ltr:right-0 rtl:left-0 z-10 bg-white transition-all duration-300 origin-top scale-y-0 dropdown-list w-full"
                        >
                            <li
                                class="active flex items-center gap-2 py-1 px-2.5 rounded-md cursor-pointer hover:bg-gray-100"
                                v-for="status in tableSessionStatusObject"
                                :key="status.value"
                                @click="tableSessionStatusChange(status.value)"
                            >
                                <span
                                    class="text-heading capitalize text-sm"
                                    :class="
                                        order.table_session_status === status.value
                                            ? 'text-primary'
                                            : ''
                                    "
                                    >{{ status.name }}</span
                                >
                            </li>
                        </ul>
                    </div>


                    <TableOrderReceiptComponent :order="order" :orderItems="orderItems" :orderUser="orderUser" />
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 sm:col-6">
        <div class="row">
            <div class="col-12">
                <div class="db-card">
                    <div class="db-card-header">
                        <h3 class="db-card-title">{{ $t("label.order_details") }}</h3>
                    </div>
                    <div class="db-card-body">
                        <div class="pl-3">
                            <!-- Grouped order batches (KOT rounds) -->
                            <template v-if="groupedOrderItems.length > 0">
                                <div
                                    v-for="(batch, batchIndex) in groupedOrderItems"
                                    :key="batch.batch_key"
                                    class="mb-4 last:mb-0"
                                >
                                    <!-- Batch / KOT header -->
                                    <div class="flex items-center gap-2 mb-3">
                                        <span
                                            class="inline-flex items-center justify-center text-[10px] font-semibold text-white bg-heading rounded-full w-5 h-5 shrink-0"
                                        >
                                            {{ batchIndex + 1 }}
                                        </span>
                                        <span class="text-xs font-semibold text-heading">
                                            {{ $t('label.order_time') }}:
                                            <span class="font-bold text-primary">{{ batch.batch_time }}</span>
                                        </span>
                                        <button type="button" @click="printKotBatch(batchIndex)"
                                            class="flex items-center justify-center gap-1.5 px-3 h-[28px] rounded text-xs text-white bg-primary hover:bg-primary-hover transition shrink-0 ml-auto">
                                            <i class="lab lab-printer-line text-sm"></i>
                                            <span>K.O.T</span>
                                        </button>
                                    </div>

                                    <!-- Items in this batch -->
                                    <div
                                        v-for="item in batch.items"
                                        :key="item.id"
                                        class="mb-3 pb-3 border-b last:mb-0 last:pb-0 last:border-b-0 border-gray-2"
                                    >
                                        <div class="flex items-center gap-3 relative pr-16">
                                            <span class="text-sm font-bold text-heading flex-shrink-0">
                                                {{ item.quantity }}x
                                            </span>
                                            <div class="w-full">
                                                <a
                                                    href="#"
                                                    class="text-sm font-medium capitalize transition text-heading hover:underline"
                                                >
                                                    {{ item.item_name }}
                                                </a>
                                                <p
                                                    v-if="item.item_variations && item.item_variations.length !== 0"
                                                    class="capitalize text-xs mb-1.5"
                                                >
                                                    <span v-for="(variation, index) in item.item_variations" :key="index">
                                                        {{ variation.variation_name }}: {{ variation.name
                                                        }}<span v-if="index + 1 < item.item_variations.length">,&nbsp;</span>
                                                    </span>
                                                </p>
                                                <h3 class="text-xs font-semibold">{{ item.total_currency_price }}</h3>
                                            </div>
                                            <!-- Edit button -->
                                            <button 
                                                v-if="canEditItems"
                                                @click.prevent="editItem(item)"
                                                class="absolute right-0 top-1/2 -translate-y-1/2 text-primary p-2 hover:bg-gray-100 rounded"
                                                title="Edit or Remove Item"
                                            >
                                                <i class="lab lab-edit"></i> Edit
                                            </button>
                                        </div>

                                        <ul
                                            v-if="(item.item_extras && item.item_extras.length > 0) || item.instruction"
                                            class="flex flex-col gap-1.5 mt-2"
                                        >
                                            <li class="flex gap-1" v-if="item.item_extras && item.item_extras.length > 0">
                                                <h3 class="capitalize text-xs w-fit whitespace-nowrap">
                                                    {{ $t('label.extras') }}:
                                                </h3>
                                                <p class="text-xs">
                                                    <span v-for="(extra, index) in item.item_extras" :key="index">
                                                        {{ extra.name
                                                        }}<span v-if="index + 1 < item.item_extras.length">,&nbsp;</span>
                                                    </span>
                                                </p>
                                            </li>
                                            <li class="flex gap-1" v-if="item.instruction">
                                                <h3 class="capitalize text-xs w-fit whitespace-nowrap">
                                                    {{ $t('label.instruction') }}:
                                                </h3>
                                                <p class="text-xs">{{ item.instruction }}</p>
                                            </li>
                                        </ul>
                                    </div>

                                    <!-- Separator between batches (not after the last one) -->
                                    <div
                                        v-if="batchIndex < groupedOrderItems.length - 1"
                                        class="flex items-center gap-2 mt-4 mb-1"
                                    >
                                        <div class="flex-1 border-t border-dashed border-gray-300"></div>
                                        <span class="text-[10px] text-gray-400 whitespace-nowrap uppercase tracking-wide">next order</span>
                                        <div class="flex-1 border-t border-dashed border-gray-300"></div>
                                    </div>
                                </div>
                            </template>

                            <!-- Fallback: flat list when grouped data is unavailable -->
                            <template v-else>
                                <div
                                    class="mb-3 pb-3 border-b last:mb-0 last:pb-0 last:border-b-0 border-gray-2"
                                    v-if="orderItems.length > 0"
                                    v-for="item in orderItems"
                                    :key="item"
                                >
                                    <div class="flex items-center gap-3 relative pr-16">
                                        <span class="text-sm font-bold text-heading flex-shrink-0">
                                            {{ item.quantity }}x
                                        </span>
                                        <div class="w-full">
                                            <a
                                                href="#"
                                                class="text-sm font-medium capitalize transition text-heading hover:underline"
                                            >
                                                {{ item.item_name }}
                                            </a>
                                            <p
                                                v-if="item.item_variations.length !== 0"
                                                class="capitalize text-xs mb-1.5"
                                            >
                                                <span v-for="(variation, index) in item.item_variations">
                                                    {{ variation.variation_name }}: {{ variation.name
                                                    }}<span v-if="index + 1 < item.item_variations.length">,&nbsp;</span>
                                                </span>
                                            </p>
                                            <h3 class="text-xs font-semibold">{{ item.total_currency_price }}</h3>
                                        </div>
                                        <!-- Edit button -->
                                        <button 
                                            v-if="canEditItems"
                                            @click.prevent="editItem(item)"
                                            class="absolute right-0 top-1/2 -translate-y-1/2 text-primary p-2 hover:bg-gray-100 rounded"
                                            title="Edit or Remove Item"
                                        >
                                            <i class="lab lab-edit"></i> Edit
                                        </button>
                                    </div>

                                    <ul
                                        v-if="item.item_extras.length > 0 || item.instruction !== ''"
                                        class="flex flex-col gap-1.5 mt-2"
                                    >
                                        <li class="flex gap-1" v-if="item.item_extras.length > 0">
                                            <h3 class="capitalize text-xs w-fit whitespace-nowrap">
                                                {{ $t('label.extras') }}:
                                            </h3>
                                            <p class="text-xs">
                                                <span v-for="(extra, index) in item.item_extras">
                                                    {{ extra.name
                                                    }}<span v-if="index + 1 < item.item_extras.length">,&nbsp;</span>
                                                </span>
                                            </p>
                                        </li>
                                        <li class="flex gap-1" v-if="item.instruction !== ''">
                                            <h3 class="capitalize text-xs w-fit whitespace-nowrap">
                                                {{ $t('label.instruction') }}:
                                            </h3>
                                            <p class="text-xs">{{ item.instruction }}</p>
                                        </li>
                                    </ul>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12" v-if="order.status === enums.orderStatusEnum.REJECTED">
                <div class="db-card">
                    <div class="db-card-header">
                        <h3 class="db-card-title">{{ $t("label.reason") }}</h3>
                    </div>
                    <div class="db-card-body">
                        <p>{{ order.reason }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 sm:col-6">
        <div class="row">
            <div class="col-12">
                <div class="db-card p-1">
                    <ul class="flex flex-col gap-2 p-3 border-b border-dashed border-[#EFF0F6]">
                        <li class="flex items-center justify-between text-heading">
                            <span class="text-sm leading-6 capitalize">{{ $t("label.subtotal") }}</span>
                            <span class="text-sm leading-6 capitalize">{{
                                order.subtotal_currency_price
                            }}</span>
                        </li>
                        <li class="flex items-center justify-between text-heading" v-if="order.sgst > 0">
                            <span class="text-sm leading-6 capitalize">SGST</span>
                            <span class="text-sm leading-6 capitalize">{{ order.sgst_currency_price }}</span>
                        </li>
                        <li class="flex items-center justify-between text-heading" v-if="order.cgst > 0">
                            <span class="text-sm leading-6 capitalize">CGST</span>
                            <span class="text-sm leading-6 capitalize">{{ order.cgst_currency_price }}</span>
                        </li>
                        <li class="flex items-center justify-between text-heading" v-else-if="order.total_tax > 0">
                            <span class="text-sm leading-6 capitalize">{{ $t("label.tax") }}</span>
                            <span class="text-sm leading-6 capitalize">{{ order.total_tax_currency_price }}</span>
                        </li>
                        <li class="flex items-center justify-between text-heading" v-if="order.delivery_charge > 0">
                            <span class="text-sm leading-6 capitalize">{{ $t("label.delivery_charge") }}</span>
                            <span class="text-sm leading-6 capitalize">{{ order.delivery_charge_currency_price }}</span>
                        </li>
                        <li class="flex items-center justify-between text-heading" v-if="order.discount > 0">
                            <span class="text-sm leading-6 capitalize">{{ $t("label.discount") }}</span>
                            <span class="text-sm leading-6 capitalize">{{ order.discount_currency_price }}</span>
                        </li>
                    </ul>

                    <div class="p-3 border-b border-dashed border-[#EFF0F6]" v-if="order.status !== enums.orderStatusEnum.CANCELED && order.status !== enums.orderStatusEnum.REJECTED">
                        <label class="text-sm leading-6 capitalize mb-1 block">{{ $t('label.discount') }}</label>
                        <div class="flex gap-2 items-center">
                            <select v-model="discount_type" class="w-1/3 h-10 px-3 rounded-lg border border-[#D9DBE9] text-sm">
                                <option value="percentage">Percentage (%)</option>
                                <option value="fixed">Fixed</option>
                            </select>
                            <input type="number" step="0.01" v-model="discount_amount" class="w-2/3 h-10 px-3 rounded-lg border border-[#D9DBE9] text-sm" :placeholder="$t('label.discount')">
                            <button @click="applyDiscount" type="button" class="h-10 px-4 rounded-lg bg-primary text-white text-sm font-medium whitespace-nowrap">
                                {{ $t('button.apply') }}
                            </button>
                        </div>
                    </div>
                    <div class="flex items-center justify-between p-3">
                        <h4 class="text-sm leading-6 font-bold capitalize">
                            {{ $t("label.total") }}
                        </h4>
                        <h5 class="text-sm leading-6 font-bold capitalize">
                            {{ order.total_currency_price }}
                        </h5>
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="db-card">
                    <div class="db-card-header">
                        <h3 class="db-card-title">{{ $t("label.delivery_information") }}</h3>
                    </div>
                    <div class="db-card-body">
                        <div class="flex items-center gap-3 mb-4">
                            <img class="w-8 rounded-full" :src="orderUser.image" alt="avatar" />
                            <h4 class="font-semibold text-sm capitalize text-[#374151]">
                                {{ textShortener(orderUser.name, 20) }}
                            </h4>
                        </div>
                        <ul class="flex flex-col gap-3 py-4 mb-4 border-t border-[#EFF0F6]">
                            <li class="flex items-center gap-2.5">
                                <i class="lab lab-mail lab-font-size-14"></i>
                                <span class="text-xs">{{ orderUser.email }}</span>
                            </li>
                            <li class="flex items-center gap-2.5" v-if="orderUser.phone">
                                <i class="lab lab-call-calling-linear lab-font-size-14"></i>
                                <span dir="ltr" class="text-xs">{{
                                    orderUser.country_code + "" + orderUser.phone
                                }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden KOT Print Area -->
    <button v-print="printKotObj" id="kot-print-btn" class="hidden"></button>
    <div class="hidden">
        <div id="print-kot-area">
            <div v-if="activePrintBatch" class="kot-print-layout text-heading" style="width: 100%; max-width: 80mm; font-family: monospace; padding: 2px 0 10px 0; background: white; color: black; box-sizing: border-box;">
                <div style="text-align: center; border-bottom: 1px dashed #000; padding-bottom: 8px; margin-bottom: 8px;">
                    <span style="font-size: 18px; font-weight: bold; text-transform: uppercase; display: inline-block;">K.O.T</span>
                    <span v-if="order.kot_token_no || order.token" style="font-size: 14px; font-weight: 600; display: inline-block;">
                        &nbsp;|&nbsp;Token No: {{ order.kot_token_no || order.token }}
                    </span>
                    <span v-if="order.order_type" style="font-size: 14px; font-weight: 600; display: inline-block;">
                        &nbsp;|&nbsp;Type: {{ orderTypeEnumArray[order.order_type] }}
                    </span>
                    <div style="font-size: 14px; margin-top: 4px; font-weight: 600;">
                        <span v-if="order.table_name" style="display: block; margin-bottom: 2px;">Table: {{ order.table_name }}</span>
                        <span style="display: block;">Date: {{ order.order_date }} {{ activePrintBatch.batch_time }}<span v-if="activePrintBatchIndex !== undefined">&nbsp;&nbsp;KOT #{{ activePrintBatchIndex + 1 }}</span></span>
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
                        <tr v-for="item in activePrintBatch.items" :key="item.id" style="border-bottom: 1px dashed #eee;">
                            <td style="padding: 6px 0; font-size: 16px; font-weight: bold; vertical-align: top;">{{ item.quantity }}</td>
                            <td style="padding: 6px 0; font-size: 14px; vertical-align: top;">
                                <div style="font-weight: bold;">{{ item.item_name }}</div>
                                <div v-if="item.item_variations && item.item_variations.length > 0" style="font-size: 11px; margin-top: 2px;">
                                    <span v-for="(varVal, varIdx) in item.item_variations" :key="varIdx">
                                        {{ varVal.variation_name }}: {{ varVal.name }}<span v-if="varIdx + 1 < item.item_variations.length">, </span>
                                    </span>
                                </div>
                                <div v-if="item.item_extras && item.item_extras.length > 0" style="font-size: 11px; margin-top: 2px;">
                                    Extras: 
                                    <span v-for="(exVal, exIdx) in item.item_extras" :key="exIdx">
                                        {{ exVal.name }}<span v-if="exIdx + 1 < item.item_extras.length">, </span>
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
                                    <span v-if="order.transaction">
                                        {{ order.transaction.payment_method }}
                                    </span>
                                    <span v-else-if="order.pos_payment_method === 1">Cash</span>
                                    <span v-else-if="order.pos_payment_method === 2">Card</span>
                                    <span v-else-if="order.pos_payment_method === 3">UPI/QR</span>
                                    <span v-else-if="order.pos_payment_method === 4">Other</span>
                                    <span v-else>
                                        {{ paymentTypeEnumArray[order.payment_method] }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td style="text-align: left; padding: 2px 0; font-weight: bold; text-transform: uppercase; font-size: 12px;">Total Amount:</td>
                                <td style="text-align: right; padding: 2px 0; font-weight: bold; font-size: 12px;">{{ order.total_currency_price }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div style="border-top: 1px dashed #000; margin-top: 8px; padding-top: 8px; font-size: 12px; text-align: center;">
                    <div style="font-weight: bold;">Branch: {{ order.branch_name }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Split Payment Modal for Table Order View -->
    <SplitPaymentModal
        ref="tableSplitModal"
        :billAmount="parseFloat(order.total) || 0"
        :setting="setting"
        @save="onTableSplitSave"
        @cancel="onTableSplitCancel"
    />
</template>


<script>
import statusEnum from "../../../enums/modules/statusEnum";
import LoadingComponent from "../components/LoadingComponent";
import appService from "../../../services/appService";
import RawBTService from "../../../services/RawBTService";
import paymentStatusEnum from "../../../enums/modules/paymentStatusEnum";
import orderStatusEnum from "../../../enums/modules/orderStatusEnum";
import isAdvanceOrderEnum from "../../../enums/modules/isAdvanceOrderEnum";
import paymentTypeEnum from "../../../enums/modules/paymentTypeEnum";
import orderTypeEnum from "../../../enums/modules/orderTypeEnum";
import alertService from "../../../services/alertService";
import TableOrderReasonComponent from "./TableOrderReasonComponent";
import TableOrderTokenComponent from "./TableOrderTokenComponent";
import TableOrderReceiptComponent from "./TableOrderReceiptComponent";
import TableOrderItemEditModal from "./TableOrderItemEditModal.vue";
import SplitPaymentModal from "../pos/SplitPaymentModal.vue";
import axios from 'axios';
import print from "vue3-print-nb";

export default {
    name: "tableOrderShowComponent",
    components: {
        TableOrderReceiptComponent,
        LoadingComponent,
        TableOrderReasonComponent,
        TableOrderTokenComponent,
        TableOrderItemEditModal,
        SplitPaymentModal
    },
    directives: {
        print
    },
    watch: {
        order: {
            handler(newOrder) {
                if (newOrder && newOrder.branch_id) {
                    this.setupEchoListener(newOrder.branch_id);
                }
            },
            immediate: true
        },
        groupedOrderItems: {
            handler(newVal, oldVal) {
                // Guard: skip during initial page load — only auto-print
                // when a NEW batch arrives after the page has fully loaded.
                if (!this.pageInitialized) return;

                if (oldVal && newVal && newVal.length > oldVal.length) {
                    const newBatchIndex = newVal.length - 1;
                    this.$nextTick(() => {
                        setTimeout(() => {
                            this.printKotBatch(newBatchIndex);
                        }, 1000);
                    });
                }
            },
            deep: true
        }
    },
    unmounted() {
        if (this.order && this.order.branch_id && window.Echo) {
            window.Echo.leave(`branch.${this.order.branch_id}`);
        }
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            pageInitialized: false,
            showItemEditModal: false,
            selectedOrderItem: null,
            payment_status: null,
            delivery_boy: null,
            order_status: null,
            discount_type: 'percentage',
            discount_amount: null,
            delivery_time: null,
            diningTables: [],
            activePrintBatch: null,
            activePrintBatchIndex: null,
            isSplitTableMode: false,
            printKotObj: {
                id: "print-kot-area",
                popTitle: "K.O.T",
            },
            enums: {
                isAdvanceOrderEnum: isAdvanceOrderEnum,
                paymentStatusEnum: paymentStatusEnum,
                orderStatusEnum: orderStatusEnum,
                paymentTypeEnum: paymentTypeEnum,
                orderTypeEnum: orderTypeEnum,
            },
        };
    },
    computed: {
        order: function () {
            return this.$store.getters["tableOrder/show"];
        },
        orderItems: function () {
            return this.$store.getters["tableOrder/orderItems"];
        },
        groupedOrderItems: function () {
            return this.$store.getters["tableOrder/groupedOrderItems"] || [];
        },
        orderUser: function () {
            return this.$store.getters["tableOrder/orderUser"];
        },
        orderStatusObject: function () {
            return [
                { name: this.$t("label.accept"), value: orderStatusEnum.ACCEPT },
                { name: this.$t("label.preparing"), value: orderStatusEnum.PREPARING },
                { name: this.$t("label.prepared"), value: orderStatusEnum.PREPARED },
                { name: this.$t("label.delivered"), value: orderStatusEnum.DELIVERED },
                { name: this.$t("label.canceled"), value: orderStatusEnum.CANCELED },
                { name: this.$t("label.rejected"), value: orderStatusEnum.REJECTED },
            ];
        },
        orderStatusEnumArray: function () {
            return {
                [orderStatusEnum.PENDING]: this.$t("label.pending"),
                [orderStatusEnum.ACCEPT]: this.$t("label.accept"),
                [orderStatusEnum.PREPARING]: this.$t("label.preparing"),
                [orderStatusEnum.PREPARED]: this.$t("label.prepared"),
                [orderStatusEnum.DELIVERED]: this.$t("label.delivered"),
                [orderStatusEnum.REJECTED]: this.$t("label.rejected"),
            }
        },
        paymentStatusObject: function () {
            return [
                { name: this.$t("label.paid"), value: paymentStatusEnum.PAID },
                { name: this.$t("label.unpaid"), value: paymentStatusEnum.UNPAID },
                { name: "Paid & Close", value: "paid_and_close" },
            ];
        },
        posPaymentMethods: function () {
            return [
                { name: "Cash", value: 1 },
                { name: "Card", value: 2 },
                { name: "UPI/QR", value: 3 },
                { name: "Other", value: 4 },
                { name: "Split Payment", value: 'split' }
            ];
        },
        paymentStatusEnumArray: function () {
            return {
                [paymentStatusEnum.PAID]: this.$t("label.paid"),
                [paymentStatusEnum.UNPAID]: this.$t("label.unpaid")
            }
        },
        orderTypeEnumArray: function () {
            return {
                [orderTypeEnum.DINING_TABLE]: this.$t("label.dining_table"),
            }
        },
        paymentTypeEnumArray: function () {
            return {
                [paymentTypeEnum.CASH_ON_DELIVERY]: this.$t("label.cash_on_delivery"),
            }
        },
        tableSessionStatusObject: function () {
            return [
                { name: "Open", value: "open" },
                { name: "KOT Sent", value: "kot_sent" },
                { name: "Billing", value: "billing" },
                { name: "Paid", value: "paid" },
                { name: "Closed", value: "closed" },
            ];
        },
        tableSessionStatusObject: function () {
            return [
                { name: "Open", value: "open" },
                { name: "KOT Sent", value: "kot_sent" },
                { name: "Billing", value: "billing" },
                { name: "Paid", value: "paid" },
                { name: "Closed", value: "closed" },
            ];
        },
        setting: function () {
            return this.$store.getters['frontendSetting/lists'];
        },
        canEditItems: function () {
            if (!this.order) return false;
            if (this.order.payment_status === this.enums.paymentStatusEnum.PAID) return false;
            if (['paid', 'closed'].includes(this.order.table_session_status)) return false;
            if ([
                this.enums.orderStatusEnum.DELIVERED, 
                this.enums.orderStatusEnum.CANCELED, 
                this.enums.orderStatusEnum.REJECTED
            ].includes(this.order.status)) {
                return false;
            }
            return true;
        }
    },
    mounted() {
        this.loading.isActive = true;
        this.$store
            .dispatch("tableOrder/show", this.$route.params.id)
            .then((res) => {
                this.payment_status = res.data.data.payment_status;
                this.delivery_boy = res.data.data.delivery_boy
                    ? res.data.data.delivery_boy.id
                    : 0;
                this.order_status = res.data.data.status;
                this.discount_type = res.data.data.discount_type || 'percentage';
                this.discount_amount = res.data.data.discount_value > 0 ? res.data.data.discount_value : (res.data.data.discount > 0 ? res.data.data.discount : null);
                this.delivery_time = res.data.data.delivery_time;
                this.loading.isActive = false;
                // Mark the page as fully initialized AFTER the first load
                // so the groupedOrderItems watcher won't auto-print existing KOTs.
                this.$nextTick(() => {
                    this.pageInitialized = true;
                });
            })
            .catch((error) => {
                this.loading.isActive = false;
                this.pageInitialized = true;
            });
        this.$store
            .dispatch("diningTable/lists", { vuex: false })
            .then((res) => {
                this.diningTables = res.data.data;
            });
    },
    methods: {
        setupEchoListener: function(branchId) {
            if (window.Echo) {
                window.Echo.leave(`branch.${branchId}`);
                window.Echo.channel(`branch.${branchId}`)
                    .listen('.table-order-updated', (e) => {
                        if (e.table_id === this.order.dining_table_id) {
                            this.$store.dispatch("tableOrder/show", this.$route.params.id);
                        }
                    });
            }
        },
        printKotBatch: function (batchIndex) {
            RawBTService.printKOT(this.order.id, batchIndex, () => {
                this.activePrintBatch = this.groupedOrderItems[batchIndex];
                this.activePrintBatchIndex = batchIndex;
                this.$nextTick(() => {
                    setTimeout(() => {
                        const btn = document.getElementById('kot-print-btn');
                        if (btn) btn.click();
                    }, 100);
                });
            });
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
        changeTable: function (tableId) {
            try {
                this.loading.isActive = true;
                axios
                    .post(`/admin/table-order/change-table/${this.$route.params.id}`, {
                        dining_table_id: tableId,
                    })
                    .then((res) => {
                        this.loading.isActive = false;
                        alertService.successFlip(1, "Table");
                        this.$store.dispatch("tableOrder/show", this.$route.params.id);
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
        changeStatus: function (status) {
            appService
                .acceptOrder()
                .then((res) => {
                    try {
                        this.loading.isActive = true;
                        this.$store
                            .dispatch("tableOrder/changeStatus", {
                                id: this.$route.params.id,
                                status: status,
                            })
                            .then((res) => {
                                this.order_status = res.data.data.status;
                                this.loading.isActive = false;
                                alertService.successFlip(1, this.$t("label.status"));
                            })
                            .catch((err) => {
                                this.loading.isActive = false;
                                alertService.error(err.response.data.message);
                            });
                    } catch (err) {
                        this.loading.isActive = false;
                        alertService.error(err.response.data.message);
                    }
                })
                .catch((err) => {
                    this.loading.isActive = false;
                });
        },
        changePaymentStatus: function (status) {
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
                        id: this.$route.params.id,
                        payment_status: actualStatus,
                        pos_payment_method: this.order.pos_payment_method
                    })
                    .then((res) => {
                        this.loading.isActive = false;
                        alertService.successFlip(1, this.$t("label.status"));
                        // Refresh order details immediately to update display labels
                        this.$store.dispatch("tableOrder/show", this.$route.params.id).then((showRes) => {
                            this.order = showRes.data.data;
                        });
                        if (closeTable && this.order.table_session_id) {
                            this.tableSessionStatusChange('closed');
                        }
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
        getPosPaymentMethodName: function (value) {
            const methodMap = {
                1: "Cash",
                2: "Card",
                3: "UPI/QR",
                4: "Other"
            };
            return methodMap[value] || "Payment Type";
        },
        openTableSplitModal: function () {
            this.isSplitTableMode = true;
            this.$nextTick(() => {
                if (this.$refs.tableSplitModal) {
                    this.$refs.tableSplitModal.open();
                } else {
                    appService.modalShow('#split-payment-modal');
                }
            });
        },
        onTableSplitSave: function (payments) {
            // Persist split payments via the salesReport changePaymentMethod endpoint
            this.loading.isActive = true;
            this.$store.dispatch('salesReport/changePaymentMethod', {
                id: this.$route.params.id,
                splits: payments
            }).then(() => {
                this.loading.isActive = false;
                alertService.success('Split payment saved successfully');
                this.$store.dispatch('tableOrder/show', this.$route.params.id);
            }).catch(err => {
                this.loading.isActive = false;
                alertService.error(err.response?.data?.message || 'Failed to save split payment');
            });
        },
        onTableSplitCancel: function () {
            this.isSplitTableMode = false;
        },
        changePosPaymentMethod: function (value) {
            try {
                this.loading.isActive = true;
                this.$store
                    .dispatch("tableOrder/changePaymentStatus", {
                        id: this.$route.params.id,
                        payment_status: this.order.payment_status,
                        pos_payment_method: value
                    })
                    .then((res) => {
                        this.loading.isActive = false;
                        alertService.successFlip(1, this.$t("label.status"));
                        // Refresh order details immediately to update display labels
                        this.$store.dispatch("tableOrder/show", this.$route.params.id).then((showRes) => {
                            this.order = showRes.data.data;
                        });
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
        orderStatus: function (status) {
            try {
                this.loading.isActive = true;
                this.$store
                    .dispatch("tableOrder/changeStatus", {
                        id: this.$route.params.id,
                        status: status,
                    })
                    .then((res) => {
                        this.loading.isActive = false;
                        alertService.successFlip(1, this.$t("label.status"));
                        if ((status === this.enums.orderStatusEnum.CANCELED || status === this.enums.orderStatusEnum.REJECTED) && this.order.table_session_id) {
                            this.tableSessionStatusChange('closed');
                        }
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
        editItem(item) {
            this.selectedOrderItem = item;
            this.showItemEditModal = true;
        },
        onItemEditSaved() {
            this.showItemEditModal = false;
            this.selectedOrderItem = null;
            // Reload order details
            this.$store.dispatch("tableOrder/show", this.$route.params.id).then((showRes) => {
                this.order = showRes.data.data;
            });
        },
        applyDiscount: function () {
            if (this.discount_amount === null || this.discount_amount < 0) {
                alertService.error(this.$t("message.invalid_discount"));
                return;
            }
            
            let finalDiscount = 0;
            if (this.discount_type === 'percentage') {
                if (this.discount_amount > 100) {
                    return alertService.error(this.$t('message.discount_error_message'));
                }
                finalDiscount = (this.order.subtotal * this.discount_amount) / 100;
            } else {
                if (this.discount_amount > this.order.subtotal) {
                    return alertService.error(this.$t('message.discount_fixed_error_message'));
                }
                finalDiscount = this.discount_amount;
            }

            try {
                this.loading.isActive = true;
                this.$store
                    .dispatch("tableOrder/changeDiscount", {
                        id: this.$route.params.id,
                        discount: finalDiscount,
                        discount_type: this.discount_type,
                        discount_value: this.discount_amount
                    })
                    .then((res) => {
                        this.loading.isActive = false;
                        alertService.successFlip(1, this.$t("label.discount"));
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
        changeDeliveryTime: function () {
            if (!this.delivery_time) {
                return;
            }
            try {
                this.loading.isActive = true;
                this.$store
                    .dispatch("tableOrder/changeDeliveryTime", {
                        id: this.$route.params.id,
                        delivery_time: this.delivery_time,
                    })
                    .then((res) => {
                        this.loading.isActive = false;
                        alertService.successFlip(1, this.$t("label.delivery_time"));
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
        isPaymentStatusActive: function (value) {
            if (value === 'paid_and_close') {
                return false;
            }
            return this.order.payment_status === value;
        },
        tableSessionStatusChange: function (status) {
            try {
                this.loading.isActive = true;
                this.$store
                    .dispatch("tableSession/changeStatus", {
                        id: this.order.table_session_id,
                        status: status,
                    })
                    .then((res) => {
                        this.$store.dispatch("tableOrder/show", this.$route.params.id);
                        this.loading.isActive = false;
                        alertService.successFlip(1, this.$t("label.status"));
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
    },
};
</script>

<style scoped>
@media print {
    @page {
        size: 80mm auto;
        margin: 0 !important;
    }
    html, body {
        margin: 0 !important;
        padding: 0 !important;
    }
    #print-kot-area {
        margin: 0 10px !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 80mm !important;
        box-sizing: border-box !important;
    }
    /* In case inner div has inline styles, let's reset them for print if needed */
    .kot-print-layout {
        width: 100% !important;
        max-width: 80mm !important;
        padding: 2px 0 10px 0 !important;
        box-sizing: border-box !important;
    }
}
</style>