<template>
    <LoadingComponent :props="loading" />
    <PoscustomerComponent v-on:onCustomverCreate="onCustomverCreate" />

    <div class="md:w-[calc(100%-340px)] lg:w-[calc(100%-320px)] xl:w-[calc(100%-377px)] flex gap-4 h-[calc(100vh-85px)]">
        
        <!-- Vertical Categories Sidebar -->
        <div class="w-40 flex-shrink-0 flex flex-col rounded-lg overflow-y-auto thin-scrolling h-full" style="background-color: #6c757d;" v-if="categories.length > 1">
            <a href="#" v-for="(category, index) in categories" :key="category.id"
                @click.prevent="index === 0 ? allCategory() : setCategory(category.id)"
                class="w-full text-left py-4 px-3 text-xs font-medium transition border-b border-gray-500 hover:opacity-80"
                :style="category.id === props.search.item_category_id || (category.id === 0 && props.search.item_category_id === '') ? 'background-color: #48c774; color: #ffffff;' : 'color: #ffffff;'">
                {{ category.name }}
            </a>
        </div>

        <div class="flex-grow flex flex-col h-full overflow-y-auto thin-scrolling pb-4 pr-1">
            <form @submit.prevent="search"
                class="flex flex-shrink-0 items-center w-full h-[38px] leading-[38px] mb-4 rounded-lg bg-white border-[#EFF0F6] border-t border-l border-b">
                <input type="text" v-model="props.search.name" :placeholder="$t('label.search_by_menu_item')"
                    class="w-full px-5 rounded-tl-lg rounded-bl-lg placeholder:text-xs placeholder:font-rubik placeholder:text-[#A0A3BD]">
                <button @click="resetName" type="button" v-if="props.search.name"
                    class="text-sm text-red-500 fa-regular fa-circle-xmark mr-4"></button>
                <button type="submit"
                    class="flex-shrink-0 w-[38px] h-full text-center ltr:rounded-tr-lg ltr:rounded-br-lg rtl:rounded-tl-lg rtl:rounded-bl-lg bg-primary">
                    <i class="lab lab-search-normal text-white"></i>
                </button>
            </form>

            <ItemComponent :items="items" v-if="items.length > 0" />

            <div class="my-12" v-else-if="items.length === 0 && !props.search.name">
                <div class="max-w-[350px] mx-auto">
                    <img class="w-full mb-8" :src="setting.image_order_not_found" alt="image_order_not_found">
                </div>
                <span class="w-full mb-4 text-center text-black">{{ $t('message.no_data_available') }}</span>
            </div>
            <div class="my-12" v-else-if="items.length === 0 && props.search.name">
                <div class="max-w-[250px] mx-auto">
                    <img class="w-full mb-8" :src="setting.item_not_found" alt="item_not_found">
                </div>
                <span class="w-full mb-4 text-center text-black">{{ $t('message.no_items_found') }}</span>
            </div>
        </div>
    </div>

    <div id="pos-cart"
        class="db-pos-cartDiv fixed top-0 ltr:right-0 rtl:left-0 w-full h-screen rounded-none z-50 md:z-10 md:top-[85px] ltr:md:right-5 rtl:md:left-5 md:w-[322px] lg:w-[305px] xl:w-[360px] md:h-[calc(100vh-85px)] md:rounded-lg overflow-y-auto thin-scrolling bg-white">
        <div class="p-4">
            <div class="md:hidden text-right mb-3">
                <button class="db-pos-cartCls" @click="closePosCart('pos-cart')">
                    <i class="lab-close-circle-line font-fill-danger lab-font-size-24"></i>
                </button>
            </div>
            <div class="flex gap-2  mb-3">
                <vue-select
                    class="db-field-control w-full flex-auto text-sm rounded-lg appearance-none text-heading border-[#D9DBE9]"
                    id="customer" v-model="checkoutProps.form.customer_id" :options="customers" label-by="name"
                    value-by="id" :closeOnSelect="true" :searchable="true" :clearOnClose="true"
                    :placeholder="$t('label.select_customer')" :search-placeholder="$t('label.search_customer')" />

                <button data-modal="#customerModal" @click.prevent="addCustomer" type="button"
                    class="flex items-center justify-center gap-1.5 px-3 h-10 rounded-lg text-white bg-primary">
                    <i class="lab lab-add-circle-line"></i>
                    <span class="capitalize text-sm font-bold">{{ $t('button.add') }}</span>
                </button>
            </div>
            <div class="db-field mb-3">
                <input v-on:keypress="onlyNumber($event)"
                    class="db-field-control text-sm rounded-lg appearance-none text-heading border-[#D9DBE9]" id="token"
                    v-model="checkoutProps.form.token" :placeholder="$t('label.token_no')" />
            </div>

            <div class="p-3 pt-2 rounded-lg border border-[#D9DBE9]">
                <h4 class="text-sm font-medium mb-3">{{ $t('label.select_order_type') }}</h4>

                <div class="db-field-radio-group gap-1 active-group">

                    <label @click="dineInOrder" ref="dineIn" for="dinein" data-dine="#dine"
                        class="!w-fit db-field-radio px-2.5 py-2 rounded-lg border border-[#F7F7FC] bg-[#F7F7FC] active">
                        <div class="custom-radio sm">
                            <input ref="dineInInput" type="radio" id="dinein" name="orderType"
                                :value="orderTypeEnums.delivery" v-model="checkoutProps.form.order_type"
                                class="custom-radio-field" />
                            <span class="custom-radio-span"></span>
                        </div>
                        <h3 class="db-field-label text-sm text-heading">
                            Delivery
                        </h3>
                    </label>
                    <label ref="takeAway" @click="takeAwayOrder" for="takeway"
                        class="!w-fit db-field-radio px-2.5 py-2 rounded-lg border border-[#F7F7FC] bg-[#F7F7FC]">
                        <div class="custom-radio sm">
                            <input ref="takeAwayInput" type="radio" id="takeway" name="orderType"
                                :value="orderTypeEnums.takeAway" v-model="checkoutProps.form.order_type"
                                class="custom-radio-field" />
                            <span class="custom-radio-span"></span>
                        </div>
                        <h3 class="db-field-label text-sm text-heading">
                            {{ $t('label.takeaway') }}
                        </h3>
                    </label>
                    <label ref="dineInTable" @click="dineInTableOrder" for="dineintable"
                        class="!w-fit db-field-radio px-2.5 py-2 rounded-lg border border-[#F7F7FC] bg-[#F7F7FC]">
                        <div class="custom-radio sm">
                            <input ref="dineInTableInput" type="radio" id="dineintable" name="orderType"
                                :value="orderTypeEnums.dineIn" v-model="checkoutProps.form.order_type"
                                class="custom-radio-field" />
                            <span class="custom-radio-span"></span>
                        </div>
                        <h3 class="db-field-label text-sm text-heading">
                            Dine In
                        </h3>
                    </label>
                </div>

                <div v-if="checkoutProps.form.order_type === orderTypeEnums.dineIn" class="mt-3 flex flex-col gap-3">
                    <div class="db-field">
                        <label for="dining_table_id" class="db-field-title text-sm">Select Table</label>
                        <vue-select
                            class="db-field-control w-full text-sm rounded-lg appearance-none text-heading border-[#D9DBE9]"
                            id="dining_table_id" v-model="checkoutProps.form.dining_table_id" :options="diningtables" label-by="name"
                            value-by="id" :closeOnSelect="true" :searchable="true" :clearOnClose="true"
                            placeholder="Select Table" search-placeholder="Search Table" />
                    </div>
                </div>

                <div v-if="checkoutProps.form.order_type === orderTypeEnums.delivery" class="mt-3 flex flex-col gap-3">
                    <!-- <div class="db-field hidden">
                        <label for="customer_name" class="db-field-title text-sm">Customer Name</label>
                        <input type="text" id="customer_name" v-model="checkoutProps.form.customer_name" class="db-field-control text-sm rounded-lg border-[#D9DBE9]" placeholder="Enter Customer Name">
                    </div> -->
                    <div class="db-field">
                        <label for="delivery_location" class="db-field-title text-sm">Delivery Location</label>
                        <input type="text" id="delivery_location" v-model="checkoutProps.form.delivery_location" class="db-field-control text-sm rounded-lg border-[#D9DBE9]" placeholder="Enter Delivery Location">
                    </div>
                    <!-- <div class="db-field hidden">
                        <label for="delivery_time" class="db-field-title text-sm">Estimated Delivery Time</label>
                        <input type="text" id="delivery_time" v-model="checkoutProps.form.delivery_time" class="db-field-control text-sm rounded-lg border-[#D9DBE9]" placeholder="e.g. 14:00 - 14:30 or 45 mins">
                    </div> -->
                    <div class="db-field">
                        <label for="delivery_charge" class="db-field-title text-sm">Delivery Charge</label>
                        <input type="number" id="delivery_charge" v-model="checkoutProps.form.delivery_charge" class="db-field-control text-sm rounded-lg border-[#D9DBE9]" placeholder="Enter Delivery Charge">
                    </div>
                    <div class="db-field">
                        <label for="delivery_extra_charge" class="db-field-title text-sm">Extra Charge</label>
                        <input type="number" id="delivery_extra_charge" v-model="checkoutProps.form.extra_charge" class="db-field-control text-sm rounded-lg border-[#D9DBE9]" placeholder="Enter Extra Charge">
                    </div>
                    <div class="db-field">
                        <label class="db-field-title text-sm">Delivery Provider</label>
                        <div class="flex items-center gap-4 mt-2">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" v-model="checkoutProps.form.delivery_provider" @change="changeDeliveryProvider" value="customer" class="w-4 h-4 text-primary border-gray-300 focus:ring-primary">
                                <span class="text-sm">Delivery Boy</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" v-model="checkoutProps.form.delivery_provider" @change="changeDeliveryProvider" value="zomato" class="w-4 h-4 text-primary border-gray-300 focus:ring-primary">
                                <span class="text-sm">Zomato</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" v-model="checkoutProps.form.delivery_provider" @change="changeDeliveryProvider" value="swiggy" class="w-4 h-4 text-primary border-gray-300 focus:ring-primary">
                                <span class="text-sm">Swiggy</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div v-if="checkoutProps.form.order_type === orderTypeEnums.takeAway" class="mt-3 flex flex-col gap-3">
                    <div class="db-field">
                        <label for="takeaway_extra_charge" class="db-field-title text-sm">Extra Charge</label>
                        <input type="number" id="takeaway_extra_charge" v-model="checkoutProps.form.extra_charge" class="db-field-control text-sm rounded-lg border-[#D9DBE9]" placeholder="Enter Extra Charge">
                    </div>
                </div>

            </div>
        </div>
        <table class="w-full">
            <thead class="bg-primary-light">
                <tr class="h-9">
                    <th class="capitalize text-xs font-normal font-rubik text-left pl-3 text-heading"></th>
                    <th class="capitalize text-xs font-normal font-rubik text-left px-3 text-heading">
                        {{ $t('label.item') }}
                    </th>
                    <th class="capitalize text-xs font-normal font-rubik text-left px-3 text-heading">
                        {{ $t('label.qty') }}
                    </th>
                    <th class="capitalize text-xs font-normal font-rubik text-left px-3 text-heading">
                        {{ $t('label.price') }}
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(cart, index) in carts">
                    <td class="pl-3 py-3 last:pr-3 align-top border-b border-[#EFF0F6] rtl:pr-3">
                        <button @click.prevent="deleteCartItem(index)">
                            <i class="lab lab-trash-line-2 font-fill-danger"></i>
                        </button>
                    </td>
                    <td class="pl-3 py-3 last:pr-3 align-top border-b border-[#EFF0F6]">
                        <h3 class="capitalize text-xs font-rubik text-[#2E2F38]">{{ cart.name }}</h3>
                        <p v-if="Object.keys(cart.item_variations.variations).length !== 0">
                            <span v-for="(variation, variationName, index) in cart.item_variations.names">
                                <span class="capitalize text-[10px] leading-4 font-rubik text-heading">{{
                                    variationName
                                    }}:
                                    &nbsp;</span>
                                <span class="capitalize text-[10px] leading-4 font-rubik">{{ variation }}
                                    <span v-if="index + 1 < cart.item_variations.names">, &nbsp;</span>
                                </span>
                            </span>
                        </p>
                        <ul v-if="cart.item_extras.extras.length > 0 || cart.instruction !== ''">
                            <li v-if="cart.item_extras.extras.length > 0" class="leading-4">
                                <span class="capitalize text-[10px] leading-4 font-rubik text-heading">
                                    {{ $t('label.extras') }}:
                                </span>
                                <p class="capitalize text-[10px] leading-4 font-rubik">
                                    <span v-for="(extra, index) in cart.item_extras.names">
                                        {{ extra }}
                                        <span v-if="index + 1 < cart.item_extras.extras.length">, &nbsp;</span>
                                    </span>
                                </p>
                            </li>
                            <li v-if="cart.instruction !== ''" class="leading-4">
                                <span class="capitalize text-[10px] leading-4 font-rubik text-heading">
                                    {{ $t('label.instruction') }}:
                                </span>
                                <span class="capitalize text-[10px] leading-4 font-rubik">
                                    {{ cart.instruction }}
                                </span>
                            </li>
                        </ul>
                    </td>
                    <td class="pl-3 py-3 last:pr-3 align-top border-b border-[#EFF0F6]">
                        <div class="flex items-center indec-group">
                            <button @click.prevent="cartQuantityDecrement(index)"
                                :class="cart.quantity === 1 ? 'fa-trash-can' : 'fa-minus'"
                                class="fa-solid text-[10px] w-[18px] h-[18px] leading-4 text-center rounded-full border transition text-primary border-primary hover:bg-primary hover:text-white indec-minus"></button>
                            <input v-on:keypress="onlyNumber($event)" v-on:keyup="cartQuantityUp(index, $event)"
                                type="number" :value="cart.quantity"
                                class="text-center w-7 text-xs font-semibold text-heading indec-value">
                            <button @click.prevent="cartQuantityIncrement(index)"
                                class="fa-solid fa-plus text-[10px] w-[18px] h-[18px] leading4 text-center rounded-full border transition text-primary border-primary hover:bg-primary hover:text-white indec-plus"></button>
                        </div>
                    </td>
                    <td class="pl-3 py-3 last:pr-3 align-top border-b border-[#EFF0F6] text-xs font-rubik text-heading">
                        {{
                            currencyFormat(cart.total, setting.site_digit_after_decimal_point,
                                setting.site_default_currency_symbol, setting.site_currency_position)
                        }}
                    </td>
                </tr>
            </tbody>
        </table>
        <div class="p-4">
            <div class="flex h-[38px]" v-if="carts.length > 0">
                <div class="dropdown-group">
                    <button
                        class="flex items-center justify-start w-[120px] h-full text-sm font-rubik rounded-tl rounded-bl appearance-none border pl-3 text-heading border-[#EFF0F6] dropdown-btn">
                        <span class="flex-1 text-start" v-if="discountType === discountTypeEnum.PERCENTAGE">{{
                            $t("label.percentage") }}</span>
                        <span class="flex-1 text-start" v-else>{{ $t("label.fixed") }}</span>
                        <i class="lab lab-arrow-down-2 lab-font-size-17 mx-1"></i>
                    </button>
                    <ul
                        class="p-2 rounded-lg shadow-xl absolute top-10 ltr:right-0 rtl:left-0 z-10 bg-white transition-all duration-300 origin-top scale-y-0 dropdown-list w-full">
                        <li class="flex items-center gap-2 py-1 px-2.5 rounded-md cursor-pointer hover:bg-gray-100"
                            v-for="option in [
                                { name: $t('label.percentage'), value: discountTypeEnum.PERCENTAGE },
                                { name: $t('label.fixed'), value: discountTypeEnum.FIXED }
                            ]" :key="option" @click="selectDiscount(option.value)">
                            <span class="text-heading capitalize text-sm">{{ option.name }}</span>

                        </li>
                    </ul>
                </div>
                <input v-on:keypress="floatNumber($event)" v-model="discount" type="text"
                    :placeholder="$t('label.add_discount')"
                    class="w-full h-full border-t border-b px-3 border-[#EFF0F6]">
                <button @click.prevent="applyDiscount" type="submit"
                    class="flex-shrink-0 w-16 h-full text-sm font-medium font-rubik capitalize ltr:rounded-tr-lg ltr:rounded-br-lg rtl:rounded-tl-lg rtl:rounded-bl-lg  text-white bg-[#008BBA]">
                    {{ $t('button.apply') }}
                </button>
            </div>
            <ul class="flex flex-col gap-1.5 mb-4 mt-4">
                <li class="flex items-center justify-between">
                    <span class="text-sm font-rubik capitalize leading-6 text-[#2E2F38]">
                        {{ $t("label.sub_total") }}
                    </span>
                    <span class="text-sm font-rubik capitalize leading-6 text-[#2E2F38]">
                        {{
                            currencyFormat(subtotal, setting.site_digit_after_decimal_point,
                                setting.site_default_currency_symbol, setting.site_currency_position)
                        }}
                    </span>
                </li>
                <li class="flex items-center justify-between">
                    <span class="text-sm font-rubik capitalize leading-6">{{ $t("label.discount") }}</span>
                    <span class="text-sm font-rubik capitalize leading-6">{{
                        currencyFormat(posDiscount,
                            setting.site_digit_after_decimal_point, setting.site_default_currency_symbol,
                            setting.site_currency_position)
                    }}</span>
                </li>
                <li class="flex items-center justify-between" v-if="totalTax > 0">
                    <span class="text-sm font-rubik capitalize leading-6 text-[#2E2F38]">Taxes (exclusive)</span>
                    <span class="text-sm font-rubik capitalize leading-6 text-[#2E2F38]">+{{
                        currencyFormat(totalTax, setting.site_digit_after_decimal_point,
                            setting.site_default_currency_symbol, setting.site_currency_position)
                    }}</span>
                </li>
                <li class="flex items-center justify-between" v-if="checkoutProps.form.order_type === orderTypeEnums.delivery">
                    <span class="text-sm font-rubik capitalize leading-6">Delivery Charge</span>
                    <span class="text-sm font-rubik capitalize leading-6">{{
                        currencyFormat(checkoutProps.form.delivery_charge || 0,
                            setting.site_digit_after_decimal_point, setting.site_default_currency_symbol,
                            setting.site_currency_position)
                    }}</span>
                </li>
                <li class="flex items-center justify-between" v-if="Number(checkoutProps.form.extra_charge || 0) > 0">
                    <span class="text-sm font-rubik capitalize leading-6">Extra Charge</span>
                    <span class="text-sm font-rubik capitalize leading-6">{{
                        currencyFormat(checkoutProps.form.extra_charge || 0,
                            setting.site_digit_after_decimal_point, setting.site_default_currency_symbol,
                            setting.site_currency_position)
                    }}</span>
                </li>
                <li class="flex items-center justify-between">
                    <span class="text-sm font-medium font-rubik capitalize leading-6 text-[#2E2F38]">
                        {{ $t("label.total") }}
                    </span>
                    <span class="text-sm font-medium font-rubik capitalize leading-6 text-[#2E2F38]">
                        {{
                            currencyFormat(subtotal - posDiscount + totalTax + (checkoutProps.form.order_type === orderTypeEnums.delivery ? Number(checkoutProps.form.delivery_charge || 0) : 0) + Number(checkoutProps.form.extra_charge || 0),
                                setting.site_digit_after_decimal_point, setting.site_default_currency_symbol,
                                setting.site_currency_position)
                        }}
                    </span>
                </li>
            </ul>
            <div class="flex items-center justify-center gap-6" v-if="carts.length > 0">
                <button @click.prevent="resetCart"
                    class="capitalize text-sm font-medium leading-6 font-rubik w-full text-center rounded-3xl py-2 text-white bg-[#FB4E4E]">
                    {{ $t('button.cancel') }}
                </button>
                <button v-if="checkoutProps.form.order_type === orderTypeEnums.dineIn && checkoutProps.form.dining_table_id" @click.prevent="syncTableSession(false)"
                    class="capitalize text-sm font-medium leading-6 font-rubik w-full text-center rounded-3xl py-2 text-white bg-orange-500">
                    Save
                </button>
                <button @click.prevent="checkoutProps.form.order_type === orderTypeEnums.dineIn && checkoutProps.form.dining_table_id ? syncTableSession(true) : orderSubmit()"
                    class="capitalize text-sm font-medium leading-6 font-rubik w-full text-center rounded-3xl py-2 text-white bg-[#1AB759]">
                    {{ checkoutProps.form.order_type === orderTypeEnums.dineIn && checkoutProps.form.dining_table_id ? 'Print' : $t('button.order') }}
                </button>
            </div>
        </div>
    </div>

    <button @click="openPosCart('pos-cart')" type="button"
        class="db-pos-cartBtn fixed md:hidden bottom-0 z-10 left-0 w-full h-14 py-4 text-center flex items-center justify-center shadow-xl-top gap-3 bg-primary">
        <i class="lab lab-bag-2 lab-font-size-13 text-white"></i>
        <span class="text-base font-medium font-rubik text-white">
            {{ totalItems() }} {{ $t('label.items') }} - {{
                currencyFormat(subtotal - posDiscount + totalTax + (checkoutProps.form.order_type === orderTypeEnums.delivery ? Number(checkoutProps.form.delivery_charge || 0) : 0) + Number(checkoutProps.form.extra_charge || 0),
                    setting.site_digit_after_decimal_point, setting.site_default_currency_symbol,
                    setting.site_currency_position)
            }}
        </span>
    </button>

    <!--====================================
      PAYMENT MODAL PART START
  =====================================-->
    <PaymentComponent ref="paymentComponent" :props="checkoutProps" />
    <!--====================================
          PAYMENT MODAL PART END
      =====================================-->

    <!-- Hidden KOT Print Area -->
    <button v-print="printKotObj" id="pos-kot-print-btn" class="hidden"></button>
    <div class="hidden">
        <div id="pos-print-kot-area">
            <div v-if="kotPrintItems && kotPrintItems.length" class="kot-print-layout text-heading" style="width: 80mm; font-family: monospace; padding: 10px; background: white; color: black;">
                <div style="text-align: center; border-bottom: 1px dashed #000; padding-bottom: 8px; margin-bottom: 8px;">
                    <span style="font-size: 18px; font-weight: bold; text-transform: uppercase; display: inline-block;">K.O.T</span>
                    <span v-if="checkoutProps.form.token" style="font-size: 14px; font-weight: 600; display: inline-block;">
                        &nbsp;|&nbsp;Token No: {{ checkoutProps.form.token }}
                    </span>
                    <span style="font-size: 14px; font-weight: 600; display: inline-block;">
                        &nbsp;|&nbsp;Type: 
                        <span v-if="checkoutProps.form.order_type === orderTypeEnums.delivery">Delivery</span>
                        <span v-else-if="checkoutProps.form.order_type === orderTypeEnums.takeAway">Takeaway</span>
                        <span v-else-if="checkoutProps.form.order_type === orderTypeEnums.dineIn">Dine In</span>
                    </span>
                    <div style="font-size: 14px; margin-top: 4px; font-weight: 600;">
                        <span v-if="kotTableInfo.name">Table: {{ kotTableInfo.name }}</span>
                        &nbsp;&nbsp;<span>Date: {{ kotTableInfo.date }}</span>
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
                        <tr v-for="item in kotPrintItems" :key="item.item_id" style="border-bottom: 1px dashed #eee;">
                            <td style="padding: 6px 0; vertical-align: top; font-weight: bold;">{{ item.quantity }}</td>
                            <td style="padding: 6px 0; vertical-align: top;">
                                <span style="font-weight: bold;">{{ item.item_name }}</span>
                                <div v-if="item.item_variations && item.item_variations.length" style="font-size: 12px; color: #555; margin-top: 2px;">
                                    <span v-for="(v, index) in item.item_variations" :key="v.id">
                                        {{ v.variation_name }}: {{ v.name }}<span v-if="index + 1 < item.item_variations.length">, </span>
                                    </span>
                                </div>
                                <div v-if="item.item_extras && item.item_extras.length" style="font-size: 12px; color: #555; margin-top: 2px;">
                                    Extras: <span v-for="(e, index) in item.item_extras" :key="e.id">
                                        {{ e.name }}<span v-if="index + 1 < item.item_extras.length">, </span>
                                    </span>
                                </div>
                                <div v-if="item.instruction" style="font-size: 12px; font-style: italic; color: #777; margin-top: 2px;">
                                    Note: {{ item.instruction }}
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
                                    <span v-if="checkoutProps.form.pos_payment_method === posPaymentMethodEnum.CASH">Cash</span>
                                    <span v-else-if="checkoutProps.form.pos_payment_method === posPaymentMethodEnum.CARD">Card</span>
                                    <span v-else-if="checkoutProps.form.pos_payment_method === posPaymentMethodEnum.MOBILE_BANKING">Mobile Banking</span>
                                    <span v-else-if="checkoutProps.form.pos_payment_method === posPaymentMethodEnum.OTHER">Other</span>
                                    <span v-else>Cash</span>
                                </td>
                            </tr>
                            <tr>
                                <td style="text-align: left; padding: 2px 0; font-weight: bold; text-transform: uppercase; font-size: 12px;">Total Amount:</td>
                                <td style="text-align: right; padding: 2px 0; font-weight: bold; font-size: 12px;">
                                    {{
                                        currencyFormat(checkoutProps.form.total, setting.site_digit_after_decimal_point,
                                            setting.site_default_currency_symbol, setting.site_currency_position)
                                    }}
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
import print from "vue3-print-nb";
import 'vue3-carousel/dist/carousel.css';
import ItemComponent from "./ItemComponent";
import sourceEnum from "../../../enums/modules/sourceEnum";
import orderTypeEnum from "../../../enums/modules/orderTypeEnum";
import isAdvanceOrderEnum from "../../../enums/modules/isAdvanceOrderEnum";
import statusEnum from "../../../enums/modules/statusEnum";
import roleEnum from "../../../enums/modules/roleEnum";
import appService from "../../../services/appService";
import RawBTService from "../../../services/RawBTService";
import discountTypeEnum from "../../../enums/modules/discountTypeEnum";
import alertService from "../../../services/alertService";
import PaymentComponent from "./PaymentComponent";
import PoscustomerComponent from './PosCustomerComponent';
import posPaymentMethodEnum from "../../../enums/modules/posPaymentMethodEnum";
import { Swiper, SwiperSlide } from 'swiper/vue';
import _ from "lodash";
import axios from 'axios';
import 'swiper/css';

export default {
    name: "PosComponent",
    components: {
        LoadingComponent,
        ItemComponent,
        PoscustomerComponent,
        Swiper,
        SwiperSlide,
        PaymentComponent
    },
    directives: {
        print
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            order: {},
            discount: null,
            checkoutProps: {
                form: {
                    branch_id: null,
                    subtotal: 0,
                    token: "",
                    customer_id: null,
                    discount: 0,
                    discount_type: null,
                    discount_value: null,
                    delivery_charge: 0,
                    extra_charge: 0,
                    delivery_time: null,
                    total: 0,
                    order_type: orderTypeEnum.DELIVERY,
                    is_advance_order: isAdvanceOrderEnum.NO,
                    pos_payment_method: posPaymentMethodEnum.CASH,
                    pos_payment_note: '',
                    source: sourceEnum.POS,
                    address_id: null,
                    items: [],
                    dining_table_id: null,
                    pos_received_amount: null,
                    customer_name: null,
                    delivery_location: null,
                    delivery_provider: 'customer'
                }
            },
            props: {
                search: {
                    paginate: 0,
                    order_column: "id",
                    order_type: "asc",
                    name: "",
                    item_category_id: "",
                    status: statusEnum.ACTIVE
                },
            },
            categoryProps: {
                paginate: 0,
                order_column: "sort",
                order_type: "asc",
                status: statusEnum.ACTIVE
            },
            settings: {
                itemsToShow: 6.2,
                wrapAround: false,
                snapAlign: "start"
            },
            breakpoints: {
                200: {
                    itemsToShow: 1.4,
                    wrapAround: false,
                    snapAlign: 'start',
                },
                250: {
                    itemsToShow: 1.9,
                    wrapAround: false,
                    snapAlign: 'start',
                },
                300: {
                    itemsToShow: 2.3,
                    wrapAround: false,
                    snapAlign: 'start',
                },
                375: {
                    itemsToShow: 3,
                    wrapAround: true,
                    snapAlign: 'start',
                },
                540: {
                    itemsToShow: 4.3,
                    wrapAround: false,
                    snapAlign: 'start',
                },
                700: {
                    itemsToShow: 5.2,
                    wrapAround: false,
                    snapAlign: 'start',
                },
                768: {
                    itemsToShow: 3.2,
                    wrapAround: false,
                    snapAlign: 'start',
                },
                830: {
                    itemsToShow: 3.6,
                    wrapAround: false,
                    snapAlign: 'start',
                },
                900: {
                    itemsToShow: 4.3,
                    wrapAround: false,
                    snapAlign: 'start',
                },
                960: {
                    itemsToShow: 5.3,
                    wrapAround: false,
                    snapAlign: 'start',
                },
                1024: {
                    snapAlign: 'start',
                    itemsToShow: 3.5,
                    wrapAround: false,
                },
                1100: {
                    snapAlign: 'start',
                    itemsToShow: 4.1,
                    wrapAround: false,
                },
                1180: {
                    snapAlign: 'start',
                    itemsToShow: 4.8,
                    wrapAround: false,
                },
                1280: {
                    snapAlign: 'start',
                    itemsToShow: 5.2,
                    wrapAround: false,
                },
                1400: {
                    snapAlign: 'start',
                    itemsToShow: 5.8,
                    wrapAround: false,
                },
                1600: {
                    snapAlign: 'start',
                    itemsToShow: 6.8,
                    wrapAround: false,
                },
                1700: {
                    snapAlign: 'start',
                    itemsToShow: 7.8,
                    wrapAround: false,
                },
                1800: {
                    snapAlign: 'start',
                    itemsToShow: 8.8,
                    wrapAround: false,
                },
                1920: {
                    snapAlign: 'start',
                    itemsToShow: 9.8,
                    wrapAround: false,
                },
                2000: {
                    snapAlign: 'start',
                    itemsToShow: 10.8,
                    wrapAround: false,
                },
                2100: {
                    snapAlign: 'start',
                    itemsToShow: 11.8,
                    wrapAround: false,
                }
            },
            statusEnum: statusEnum,
            discountTypeEnum: discountTypeEnum,
            posPaymentMethodEnum: posPaymentMethodEnum,
            discountType: discountTypeEnum.PERCENTAGE,
            orderTypeEnums: {
                delivery: orderTypeEnum.DELIVERY,
                takeAway: orderTypeEnum.TAKEAWAY,
                dineIn: orderTypeEnum.DINING_TABLE
            },
            kotPrintItems: [],
            kotTableInfo: {
                name: '',
                date: ''
            },
            printKotObj: {
                id: "pos-print-kot-area",
                popTitle: "K.O.T"
            },
        }
    },
    computed: {
        setting: function () {
            return this.$store.getters['frontendSetting/lists'];
        },
        categories: function () {
            return this.$store.getters["posCategory/lists"];
        },
        items: function () {
            return this.$store.getters["item/lists"];
        },
        customers: function () {
            return this.$store.getters['user/lists'];
        },
        carts: function () {
            return this.$store.getters['posCart/lists'];
        },
        subtotal: function () {
            return this.$store.getters['posCart/subtotal'];
        },
        posDiscount: function () {
            return this.$store.getters['posCart/discount'];
        },
        totalTax: function () {
            return this.$store.getters['posCart/totalTax'];
        },
        diningtables: function () {
            return this.$store.getters["diningTable/lists"];
        },
    },
    mounted() {
        this.closeSidebar();
        if (this.$route.query.table_id) {
            this.$nextTick(() => {
                if (this.$refs.dineInTable) {
                    this.$refs.dineInTable.click();
                } else {
                    this.dineInTableOrder();
                }
                this.checkoutProps.form.dining_table_id = parseInt(this.$route.query.table_id);
            });
        } else {
            this.$refs.dineIn.click();
        }
        this.itemCategories();
        this.itemList();
        try {
            this.loading.isActive = true;
            this.$store.dispatch("defaultAccess/show").then((res) => {
                this.checkoutProps.form.branch_id = res.data.data.branch_id;
                import('../../../services/SyncService').then(({ default: SyncService }) => {
                    SyncService.cacheMasterData(this.checkoutProps.form.branch_id);
                    SyncService.syncOfflineOrders();
                });
            }).catch((err) => {
                this.loading.isActive = false;
            });

            this.customerList();

            this.loading.isActive = true;
            this.$store.dispatch("company/lists").then((res) => {
                this.company.name = res.data.data.company_name;
                this.company.email = res.data.data.company_email;
                this.company.phone = res.data.data.company_phone;
                this.company.address = res.data.data.company_address;
                this.loading.isActive = false;
            }).catch((err) => {
                this.loading.isActive = false;
            });
            this.loading.isActive = true;
            this.$store.dispatch("diningTable/lists", {
                order_column: 'id',
                order_type: 'desc',
                status: statusEnum.ACTIVE,
            }).then((res) => {
                this.loading.isActive = false;
                if (this.$route.query.table_id) {
                    const tableId = parseInt(this.$route.query.table_id);
                    this.checkoutProps.form.dining_table_id = null;
                    this.$nextTick(() => {
                        this.checkoutProps.form.dining_table_id = tableId;
                    });
                }
            }).catch((err) => {
                this.loading.isActive = false;
            });
        } catch (err) {
            this.loading.isActive = false;
        }
    },
    methods: {
        onlyNumber: function (e) {
            return appService.onlyNumber(e);
        },
        floatNumber: function (e) {
            return appService.floatNumber(e);
        },
        currencyFormat: function (amount, decimal, currency, position) {
            return appService.currencyFormat(amount, decimal, currency, position);
        },
        openPosCart: function (id) {
            return appService.openPosCart(id);
        },
        closePosCart: function (id) {
            return appService.closePosCart(id);
        },
        resetName: function () {
            this.props.search.name = "";
            this.itemList();
        },
        selectDiscount(value) {
            this.discountType = value;
        },
        search: function () {
            this.itemList();
        },
        customerList: function (id = null) {
            this.loading.isActive = true;
            this.$store.dispatch('user/lists', {
                order_column: 'id',
                order_type: 'asc',
                status: statusEnum.ACTIVE,
            }).then((res) => {
                this.checkoutProps.form.customer_id = id === null ? res.data.data[1].id : id;
                this.loading.isActive = false;
            }).catch((err) => {
                this.loading.isActive = false;
            });
        },
        allCategory: function () {
            this.props.search.name = "";
            this.props.search.item_category_id = "";
            this.itemList();
        },
        itemCategories: function (page = 1) {
            this.loading.isActive = true;
            this.props.search.page = page;
            this.$store.dispatch("posCategory/lists", this.categoryProps).then((res) => {
                this.loading.isActive = false;
            }).catch((err) => {
                this.loading.isActive = false;
            });
        },
        itemList: function (page = 1) {
            this.loading.isActive = true;
            this.props.search.page = page;
            this.$store.dispatch("item/lists", this.props.search).then((res) => {
                this.loading.isActive = false;
            }).catch((err) => {
                this.loading.isActive = false;
            });
        },
        setCategory: function (id) {
            this.props.search.item_category_id = id;
            this.itemList();
        },
        cartQuantityUp: function (id, e) {
            if (e.target.value > 0) {
                this.$store.dispatch('posCart/quantity', { id: id, status: e.target.value }).then().catch();
            }
        },
        cartQuantityIncrement: function (id) {
            this.$store.dispatch('posCart/quantity', { id: id, status: "increment" }).then().catch();
        },
        cartQuantityDecrement: function (id) {
            this.$store.dispatch('posCart/quantity', { id: id, status: "decrement" }).then().catch();
        },
        deleteCartItem: function (id) {
            this.$store.dispatch('posCart/deleteCartItem', { id: id, status: "decrement" }).then().catch();
        },
        applyDiscount: function () {
            if (this.discountType == discountTypeEnum.FIXED) {
                if (this.subtotal < this.discount) {
                    return alertService.error(this.$t('message.discount_fixed_error_message'));
                } else {
                    this.checkoutProps.form.discount = parseFloat(+this.discount).toFixed(this.setting.site_digit_after_decimal_point);
                    this.checkoutProps.form.discount_type = 'fixed';
                    this.checkoutProps.form.discount_value = parseFloat(+this.discount).toFixed(this.setting.site_digit_after_decimal_point);
                    this.$store.dispatch('posCart/discount', this.checkoutProps.form.discount).then().catch();
                }

            } else {
                if (this.discount > 100) {
                    return alertService.error(this.$t('message.discount_error_message'));
                } else {

                    this.checkoutProps.form.discount = parseFloat((this.subtotal * this.discount) / 100).toFixed(this.setting.site_digit_after_decimal_point);
                    this.checkoutProps.form.discount_type = 'percentage';
                    this.checkoutProps.form.discount_value = parseFloat(+this.discount).toFixed(this.setting.site_digit_after_decimal_point);
                    this.$store.dispatch('posCart/discount', this.checkoutProps.form.discount).then().catch();

                }
            }
        },
        resetCart: function () {
            this.$store.dispatch('posCart/resetCart').then(res => {
            }).catch();
        },
        formatItems: function () {
            this.checkoutProps.form.items = [];
            _.forEach(this.carts, (item, index) => {
                let item_variations = [];
                if (Object.keys(item.item_variations.variations).length > 0) {
                    _.forEach(item.item_variations.variations, (value, index) => {
                        item_variations.push({
                            "id": value,
                            "item_id": item.item_id,
                            "item_attribute_id": index,
                        });
                    });
                }

                if (Object.keys(item.item_variations.names).length > 0) {
                    let i = 0;
                    _.forEach(item.item_variations.names, (value, index) => {
                        item_variations[i].variation_name = index;
                        item_variations[i].name = value;
                        i++;
                    });
                }

                let item_extras = [];
                if (item.item_extras.extras.length) {
                    _.forEach(item.item_extras.extras, (value) => {
                        item_extras.push({
                            id: value,
                            item_id: item.item_id,
                        });
                    });
                }

                if (item.item_extras.names.length) {
                    let i = 0;
                    _.forEach(item.item_extras.names, (value) => {
                        item_extras[i].name = value;
                        i++;
                    });
                }

                this.checkoutProps.form.items.push({
                    item_id: item.item_id,
                    item_name: item.name,
                    item_price: item.convert_price,
                    branch_id: this.checkoutProps.form.branch_id,
                    instruction: item.instruction,
                    quantity: item.quantity,
                    discount: item.discount,
                    total_price: item.total,
                    item_variation_total: item.item_variation_total,
                    item_extra_total: item.item_extra_total,
                    item_variations: item_variations,
                    item_extras: item_extras
                });
            });
            this.checkoutProps.form.items = JSON.stringify(this.checkoutProps.form.items);
        },
        syncTableSession: function (triggerPrint = false) {
            this.loading.isActive = true;
            this.checkoutProps.form.subtotal = this.subtotal;
            this.checkoutProps.form.total = parseFloat(this.subtotal - this.checkoutProps.form.discount + (this.totalTax || 0)).toFixed(this.setting.site_digit_after_decimal_point);
            this.checkoutProps.form.pos_payment_note = this.checkoutProps.form.pos_payment_method === posPaymentMethodEnum.CASH ?
                null : this.checkoutProps.form.pos_payment_note;
            this.formatItems();

            axios.post('table/session/' + this.checkoutProps.form.dining_table_id + '/add-items', this.checkoutProps.form)
            .then(res => {
                if (triggerPrint === true) {
                    this.printKot(res.data.data);
                }
                this.$store.dispatch('posCart/resetCart');
                this.loading.isActive = false;
                alertService.successFlip(1, this.$t('message.items_added_to_session') || 'Items added to your table session!');
            }).catch(err => {
                this.loading.isActive = false;
                if (err.response && err.response.data && typeof err.response.data.errors === 'object') {
                    _.forEach(err.response.data.errors, (error) => {
                        alertService.error(error[0]);
                    });
                } else if (err.response && err.response.data && err.response.data.message) {
                    alertService.error(err.response.data.message);
                } else {
                    alertService.error(err.message || 'Error occurred');
                }
            });
        },
        printKot: function (sessionData = null) {
            let orderId = null;
            if (sessionData) {
                const items = sessionData.order_items || sessionData.orderItems || [];
                const firstItem = items.find(item => item.order_id);
                if (firstItem) {
                    orderId = firstItem.order_id;
                }
            }

            if (orderId) {
                RawBTService.printKOT(orderId, null, () => {
                    const selectedTable = this.diningtables.find(t => t.id === this.checkoutProps.form.dining_table_id);
                    this.kotTableInfo = {
                        name: selectedTable ? selectedTable.name : '',
                        date: new Date().toLocaleString()
                    };
                    this.kotPrintItems = JSON.parse(this.checkoutProps.form.items);

                    this.$nextTick(() => {
                        setTimeout(() => {
                            const btn = document.getElementById('pos-kot-print-btn');
                            if (btn) btn.click();
                        }, 100);
                    });
                });
            } else {
                const selectedTable = this.diningtables.find(t => t.id === this.checkoutProps.form.dining_table_id);
                this.kotTableInfo = {
                    name: selectedTable ? selectedTable.name : '',
                    date: new Date().toLocaleString()
                };
                this.kotPrintItems = JSON.parse(this.checkoutProps.form.items);

                this.$nextTick(() => {
                    setTimeout(() => {
                        const btn = document.getElementById('pos-kot-print-btn');
                        if (btn) btn.click();
                    }, 100);
                });
            }
        },
        orderSubmit: function () {
            this.loading.isActive = true;
            this.checkoutProps.form.subtotal = this.subtotal;
            let deliveryCharge = this.checkoutProps.form.order_type === this.orderTypeEnums.delivery ? Number(this.checkoutProps.form.delivery_charge || 0) : 0;
            this.checkoutProps.form.delivery_charge = deliveryCharge;
            let extraCharge = (this.checkoutProps.form.order_type === this.orderTypeEnums.delivery || this.checkoutProps.form.order_type === this.orderTypeEnums.takeAway) ? Number(this.checkoutProps.form.extra_charge || 0) : 0;
            this.checkoutProps.form.extra_charge = extraCharge;
            this.checkoutProps.form.total = parseFloat(this.subtotal - this.checkoutProps.form.discount + deliveryCharge + extraCharge + (this.totalTax || 0)).toFixed(this.setting.site_digit_after_decimal_point);
            this.checkoutProps.form.pos_payment_note = this.checkoutProps.form.pos_payment_method === posPaymentMethodEnum.CASH ?
                null : this.checkoutProps.form.pos_payment_note;
            this.formatItems();

            this.loading.isActive = false;

            if (this.checkoutProps.form.order_type === this.orderTypeEnums.delivery && 
                (this.checkoutProps.form.delivery_provider === 'zomato' || this.checkoutProps.form.delivery_provider === 'swiggy')) {
                this.checkoutProps.form.pos_payment_method = posPaymentMethodEnum.OTHER;
                this.checkoutProps.form.pos_payment_note = this.checkoutProps.form.delivery_provider;
                this.$refs.paymentComponent.confirmOrder(true);
            } else {
                appService.modalShow('#orderpayment');
            }
        },
        orderSubmitWithPrintPlusKot: function () {
            this.loading.isActive = true;
            this.checkoutProps.form.subtotal = this.subtotal;
            let deliveryCharge = this.checkoutProps.form.order_type === this.orderTypeEnums.delivery ? Number(this.checkoutProps.form.delivery_charge || 0) : 0;
            this.checkoutProps.form.delivery_charge = deliveryCharge;
            let extraCharge = (this.checkoutProps.form.order_type === this.orderTypeEnums.delivery || this.checkoutProps.form.order_type === this.orderTypeEnums.takeAway) ? Number(this.checkoutProps.form.extra_charge || 0) : 0;
            this.checkoutProps.form.extra_charge = extraCharge;
            let totalAmount = parseFloat(this.subtotal - this.checkoutProps.form.discount + deliveryCharge + extraCharge + (this.totalTax || 0));
            this.checkoutProps.form.total = totalAmount.toFixed(this.setting.site_digit_after_decimal_point);
            
            if (this.checkoutProps.form.order_type === this.orderTypeEnums.delivery && 
                (this.checkoutProps.form.delivery_provider === 'zomato' || this.checkoutProps.form.delivery_provider === 'swiggy')) {
                this.checkoutProps.form.pos_payment_method = posPaymentMethodEnum.OTHER;
                this.checkoutProps.form.pos_payment_note = this.checkoutProps.form.delivery_provider;
                this.checkoutProps.form.pos_received_amount = null;
                this.checkoutProps.form.round_off = null;
            } else {
                this.checkoutProps.form.pos_payment_method = posPaymentMethodEnum.CASH;
                let roundedTotal = Math.round(totalAmount);
                this.checkoutProps.form.pos_received_amount = roundedTotal;
                this.checkoutProps.form.round_off = parseFloat(roundedTotal - totalAmount).toFixed(this.setting.site_digit_after_decimal_point);
            }
            this.formatItems();

            this.loading.isActive = false;

            this.$refs.paymentComponent.confirmOrder(true);
        },
        totalItems: function () {
            if (this.carts.length > 0) {
                let totalItem = 0;
                this.carts.forEach(cart => {
                    totalItem += cart.quantity;
                });
                return totalItem;
            }
        },
        addCustomer: function () {
            appService.modalShow("#customerModal");
        },
        onCustomverCreate: function (customerId) {
            appService.modalHide();
            this.customerList(customerId);
        },
        closeSidebar: function () {
            this.$store.dispatch("globalState/set", { topSidebar: false });
            document?.querySelector(".db-sidebar")?.classList?.add("active");
            document?.querySelector(".db-main")?.classList?.add("expand");
        },
        dineInOrder: function () {
            this.checkoutProps.form.order_type = this.orderTypeEnums.delivery;
            this.$refs.dineIn.classList.add('active');
            this.$refs.takeAway.classList.remove('active');
            if(this.$refs.dineInTable) this.$refs.dineInTable.classList.remove('active');
        },
        takeAwayOrder: function () {
            this.checkoutProps.form.order_type = this.orderTypeEnums.takeAway;
            this.checkoutProps.form.dining_table_id = null;
            this.checkoutProps.form.delivery_charge = 0;
            this.$refs.takeAway.classList.add('active');
            this.$refs.dineIn.classList.remove('active');
            if(this.$refs.dineInTable) this.$refs.dineInTable.classList.remove('active');
        },
        dineInTableOrder: function () {
            this.checkoutProps.form.order_type = this.orderTypeEnums.dineIn;
            this.checkoutProps.form.delivery_charge = 0;
            this.checkoutProps.form.extra_charge = 0;
            this.$refs.dineInTable.classList.add('active');
            this.$refs.takeAway.classList.remove('active');
            this.$refs.dineIn.classList.remove('active');
        },
        changeDeliveryProvider: function () {
            this.$store.dispatch('posCart/updateProvider', this.checkoutProps.form.delivery_provider).then().catch();
        },
    },
    watch: {
        carts: {
            handler(newCarts) {
                if (!newCarts || newCarts.length === 0) {
                    this.discount = null;
                    this.discountType = discountTypeEnum.PERCENTAGE;
                    this.checkoutProps.form.customer_id = "";
                    this.checkoutProps.form.discount = 0;
                    this.checkoutProps.form.delivery_charge = 0;
                    this.checkoutProps.form.extra_charge = 0;
                }
            },
            deep: true,
            immediate: true
        },
        'checkoutProps.form.delivery_provider': function(newProvider) {
            this.$store.dispatch('posCart/updateProvider', newProvider).then().catch();
        }
    },
}
</script>