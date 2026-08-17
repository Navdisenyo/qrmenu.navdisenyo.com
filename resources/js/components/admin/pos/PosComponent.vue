<template>
    <LoadingComponent :props="loading" />
    <PoscustomerComponent v-on:onCustomverCreate="onCustomverCreate" />

    <div class="pos-desktop-only">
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
                <div class="mb-4">
                    <PosSearchComponent 
                        :branch-id="checkoutProps.form.branch_id"
                        :placeholder="$t('label.search_by_menu_item')"
                        :is-mobile="false"
                        @item-selected="handleSearchItemSelected"
                    />
                </div>

                <ItemComponent ref="itemComponentRef" :items="items" v-show="items.length > 0" />

                <div class="my-12" v-show="items.length === 0 && !props.search.name">
                    <div class="max-w-[350px] mx-auto">
                        <img class="w-full mb-8" :src="setting.image_order_not_found" alt="image_order_not_found">
                    </div>
                    <span class="w-full mb-4 text-center text-black">{{ $t('message.no_data_available') }}</span>
                </div>
                <div class="my-12" v-show="items.length === 0 && props.search.name">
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
                                ]" :key="option.value" @click="selectDiscount(option.value)">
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
    </div>

    <!-- Mobile View (only visible on screen size <= 767px) -->
    <div class="pos-mobile-only">
        <div class="pos-mobile-layout">
            <!-- Header: Order Type and Table Select -->
            <div class="p-3 bg-white shadow-sm mb-3 rounded-b-xl border-b border-gray-150">
                <!-- Search Input -->
                <div class="mb-2.5">
                    <PosSearchComponent 
                        :branch-id="checkoutProps.form.branch_id"
                        placeholder="Search items..."
                        :is-mobile="true"
                        @item-selected="handleSearchItemSelected"
                    />
                </div>

                <!-- Table Select and Quick Table Pills -->
                <div class="flex items-center gap-2 overflow-hidden">
                    <!-- Dropdown Select Table -->
                    <div class="relative flex-shrink-0 w-28">
                        <button type="button" @click="toggleTableDropdown"
                            class="flex items-center justify-between w-full h-9 px-2 text-xs font-semibold rounded-lg bg-[#F1F5F9] text-gray-700 border border-gray-200">
                            <div class="flex items-center gap-1 overflow-hidden truncate">
                                <i class="fa-solid fa-chair text-[10px] text-gray-500"></i>
                                <span class="truncate">{{ selectedTableName }}</span>
                            </div>
                            <i class="fa-solid fa-chevron-down text-[8px] text-gray-400 ml-1"></i>
                        </button>
                        
                        <!-- Table Dropdown List -->
                        <div v-if="isTableDropdownOpen" class="absolute left-0 mt-1 w-44 bg-white border border-gray-200 rounded-lg shadow-lg z-50 max-h-60 overflow-y-auto py-1">
                            <!-- Non-Dine In options first -->
                            <button type="button" @click="selectOrderTypeOnly(orderTypeEnums.delivery)"
                                class="w-full text-left px-3 py-2 text-xs text-gray-700 hover:bg-gray-50 flex items-center gap-1.5">
                                <i class="fa-solid fa-truck text-[10px]"></i> Delivery
                            </button>
                            <button type="button" @click="selectOrderTypeOnly(orderTypeEnums.takeAway)"
                                class="w-full text-left px-3 py-2 text-xs text-gray-700 hover:bg-gray-50 flex items-center gap-1.5">
                                <i class="fa-solid fa-bag-shopping text-[10px]"></i> Takeaway
                            </button>
                            <hr class="border-gray-100 my-1" />
                            
                            <!-- Tables -->
                            <button type="button" v-for="table in diningtables" :key="table.id"
                                @click="selectQuickTable(table)"
                                class="w-full text-left px-3 py-2 text-xs text-gray-700 hover:bg-gray-50 flex items-center justify-between"
                                :class="{ 'bg-blue-50 text-blue-600 font-semibold': checkoutProps.form.dining_table_id === table.id && checkoutProps.form.order_type === orderTypeEnums.dineIn }">
                                <span>{{ table.name }}</span>
                                <span v-if="checkoutProps.form.dining_table_id === table.id && checkoutProps.form.order_type === orderTypeEnums.dineIn" class="w-1.5 h-1.5 bg-blue-600 rounded-full"></span>
                            </button>
                        </div>
                    </div>

                    <!-- Quick Table Pills Horizontal Scroll -->
                    <div class="flex-grow flex gap-2 overflow-x-auto no-scrollbar py-0.5">
                        <button type="button" v-for="table in diningtables" :key="table.id"
                            @click="selectQuickTable(table)"
                            :class="checkoutProps.form.dining_table_id === table.id && checkoutProps.form.order_type === orderTypeEnums.dineIn ? 'border-2 border-blue-600 bg-blue-50/50 text-blue-600 font-bold' : 'border border-gray-250 bg-white text-gray-700'"
                            class="px-3 h-9 text-xs font-semibold rounded-lg whitespace-nowrap transition-all shadow-xs flex items-center justify-center min-w-[48px]">
                            {{ getShortTableName(table.name) }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Horizontal Categories Pills -->
            <div class="px-3 mb-3 flex gap-2 no-scrollbar" 
                style="display: flex !important; flex-direction: row !important; flex-wrap: nowrap !important; overflow-x: auto !important; overflow-y: hidden !important; -webkit-overflow-scrolling: touch !important;"
                v-if="categories.length > 0">
                <button type="button"
                    v-for="(category, index) in categories" :key="category.id"
                    @click.prevent="index === 0 ? allCategory() : setCategory(category.id)"
                    class="px-4 py-1.5 text-xs rounded-full whitespace-nowrap transition-all shadow-sm"
                    :style="(index === 0 && props.search.item_category_id === '') || category.id === props.search.item_category_id
                        ? 'background-color: #1772FF !important; color: #ffffff !important; flex-shrink: 0 !important;'
                        : 'background-color: #F1F5F9 !important; color: #0F172A !important; flex-shrink: 0 !important;'">
                    {{ category.name }}
                </button>
            </div>

            <!-- Items Grid -->
            <div class="flex-grow overflow-y-auto px-3 pb-36">
                <ItemComponent ref="itemComponentRefMobile" :items="items" v-show="items.length > 0" />
                <div class="my-12 text-center" v-show="items.length === 0 && !props.search.name">
                    <div class="max-w-[200px] mx-auto mb-4">
                        <img class="w-full" :src="setting.image_order_not_found" alt="image_order_not_found">
                    </div>
                    <span class="text-xs text-gray-500">{{ $t('message.no_data_available') }}</span>
                </div>
                <div class="my-12 text-center" v-show="items.length === 0 && props.search.name">
                    <div class="max-w-[150px] mx-auto mb-4">
                        <img class="w-full" :src="setting.item_not_found" alt="item_not_found">
                    </div>
                    <span class="text-xs text-gray-500">{{ $t('message.no_items_found') }}</span>
                </div>
            </div>

            <!-- Bottom Floating bar with Cart details & Proceed button (Image 1 design) -->
            <div class="fixed left-0 right-0 px-4 py-3 bg-white border-t border-gray-200 flex items-center justify-between shadow-lg" 
                style="bottom: 65px !important; z-index: 99 !important;"
                v-if="carts.length > 0">
                <div class="flex items-center gap-3">
                    <!-- Shopping Cart Icon with blue badge -->
                    <div class="relative">
                        <div class="w-11 h-11 bg-[#F1F5F9] rounded-full flex items-center justify-center border border-gray-250 shadow-xs">
                            <i class="fa-solid fa-cart-shopping text-gray-755 text-base"></i>
                        </div>
                        <span class="absolute -top-1.5 -right-1.5 bg-blue-600 text-white text-[10px] font-bold w-5 h-5 rounded-full flex items-center justify-center border-2 border-white shadow-sm">
                            {{ totalItems() }}
                        </span>
                    </div>
                    <!-- Item count and price -->
                    <div class="flex flex-col">
                        <span class="text-xs font-bold text-gray-800">{{ totalItems() }} Items</span>
                        <span class="text-sm font-bold text-blue-600">
                            {{
                                currencyFormat(mobileTotalAmount, setting.site_digit_after_decimal_point,
                                    setting.site_default_currency_symbol, setting.site_currency_position)
                            }}
                        </span>
                    </div>
                </div>
                
                <!-- Proceed button -->
                <button @click.prevent="openMobileProceedPopup"
                    class="h-11 px-6 rounded-2xl text-white flex items-center justify-center gap-2 font-bold text-sm shadow-md active:scale-95 transition-all"
                    style="background: linear-gradient(135deg, #1772FF 0%, #0052D4 100%) !important; color: #ffffff !important; border: none !important;">
                    <span style="color: #ffffff !important;">Proceed</span>
                    <i class="fa-solid fa-chevron-right text-[10px]" style="color: #ffffff !important;"></i>
                </button>
            </div>

        </div>

        <!-- Checkout Popup overlay and slide up container (Image 2 design) -->
        <div class="mobile-proceed-overlay" :class="{ 'active': isMobileProceedOpen }" @click="closeMobileProceedPopup">
            <div class="mobile-proceed-popup !rounded-t-[32px] !p-6" :class="{ 'active': isMobileProceedOpen }" @click.stop>
                <!-- Drag Handle -->
                <div class="w-12 h-1 bg-gray-200 rounded-full mx-auto mb-5"></div>

                <!-- Header -->
                <div class="flex items-center justify-between pb-3 mb-4">
                    <h3 class="text-xl font-extrabold text-gray-900">Review Order</h3>
                    <button @click="closeMobileProceedPopup" class="text-gray-600 hover:text-gray-900 transition-colors">
                        <i class="fa-solid fa-xmark text-xl"></i>
                    </button>
                </div>

                <!-- Scrollable Popup Content -->
                <div class="mobile-popup-content overflow-y-auto max-h-[55vh] pr-1 no-scrollbar flex flex-col gap-4">
                    <!-- Customer & Token Select (minimalist, neat) -->
                    <div class="flex gap-2.5 p-3 rounded-2xl bg-gray-50 border border-gray-150">
                        <div class="flex-grow">
                            <vue-select
                                class="db-field-control w-full text-xs rounded-xl border-gray-200 bg-white"
                                id="mobile_popup_customer" v-model="checkoutProps.form.customer_id" :options="customers" label-by="name"
                                value-by="id" :closeOnSelect="true" :searchable="true" :clearOnClose="true"
                                :placeholder="$t('label.select_customer')" :search-placeholder="$t('label.search_customer')" />
                        </div>
                        <div class="w-24">
                            <input v-on:keypress="onlyNumber($event)"
                                class="db-field-control text-xs rounded-xl border-gray-200 bg-white h-9 px-2.5 w-full" id="mobile_popup_token"
                                v-model="checkoutProps.form.token" :placeholder="$t('label.token_no')" />
                        </div>
                    </div>

                    <!-- Items List (Image 2 style) -->
                    <div class="flex flex-col gap-4">
                        <div v-for="(cart, index) in carts" :key="index" class="flex justify-between items-center gap-3 border-b border-gray-100 pb-4">
                            <div class="flex-grow">
                                <h4 class="text-sm font-bold text-gray-800 leading-snug">{{ cart.name }}</h4>
                                <p class="text-xs text-gray-500 mt-0.5" v-if="Object.keys(cart.item_variations.variations).length !== 0 || cart.item_extras.extras.length > 0 || cart.instruction">
                                    <span v-for="(variation, variationName, vIdx) in cart.item_variations.names" :key="variationName">
                                        {{ variation }}<span v-if="vIdx + 1 < Object.keys(cart.item_variations.names).length">, </span>
                                    </span>
                                    <span v-if="cart.item_extras.extras.length > 0 && Object.keys(cart.item_variations.names).length > 0">, </span>
                                    <span v-for="(extra, eIdx) in cart.item_extras.names" :key="eIdx">
                                        {{ extra }}<span v-if="eIdx + 1 < cart.item_extras.extras.length">, </span>
                                    </span>
                                    <span v-if="cart.instruction" class="italic text-gray-400"> ({{ cart.instruction }})</span>
                                </p>
                            </div>
                            
                            <!-- Qty selector and total price -->
                            <div class="flex items-center gap-4 flex-shrink-0">
                                <!-- Qty increment/decrement (pills shape) -->
                                <div class="flex items-center bg-[#F1F5F9] rounded-lg px-2.5 py-1 gap-3">
                                    <button @click.prevent="cartQuantityDecrement(index)"
                                        class="text-gray-500 hover:text-gray-800 active:scale-90 transition-all">
                                        <i class="fa-solid fa-minus text-[10px]"></i>
                                    </button>
                                    <span class="text-xs font-bold text-gray-800 w-4 text-center">{{ cart.quantity }}</span>
                                    <button @click.prevent="cartQuantityIncrement(index)"
                                        class="text-gray-500 hover:text-gray-800 active:scale-90 transition-all">
                                        <i class="fa-solid fa-plus text-[10px]"></i>
                                    </button>
                                </div>
                                
                                <!-- Price -->
                                <span class="text-sm font-bold text-gray-800 w-16 text-right">
                                    {{
                                        currencyFormat(cart.total, setting.site_digit_after_decimal_point,
                                            setting.site_default_currency_symbol, setting.site_currency_position)
                                    }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Bill Summary (Image 2 style) -->
                    <div class="bg-[#F8FAFC] rounded-2xl p-4 text-xs flex flex-col gap-2.5 border border-gray-100">
                        <div class="flex justify-between">
                            <span class="text-sm font-semibold text-gray-500">Subtotal</span>
                            <span class="text-sm font-semibold text-gray-700">{{ currencyFormat(subtotal, setting.site_digit_after_decimal_point, setting.site_default_currency_symbol, setting.site_currency_position) }}</span>
                        </div>
                        <div class="flex justify-between" v-if="posDiscount > 0">
                            <span class="text-sm font-semibold text-gray-500">Discount</span>
                            <span class="text-sm font-semibold text-gray-700">-{{ currencyFormat(posDiscount, setting.site_digit_after_decimal_point, setting.site_default_currency_symbol, setting.site_currency_position) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm font-semibold text-gray-500">Tax</span>
                            <span class="text-sm font-semibold text-gray-700">{{ currencyFormat(totalTax, setting.site_digit_after_decimal_point, setting.site_default_currency_symbol, setting.site_currency_position) }}</span>
                        </div>
                        <div class="flex justify-between" v-if="checkoutProps.form.order_type === orderTypeEnums.delivery">
                            <span class="text-sm font-semibold text-gray-500">Delivery Charge</span>
                            <span class="text-sm font-semibold text-gray-700">+{{ currencyFormat(checkoutProps.form.delivery_charge || 0, setting.site_digit_after_decimal_point, setting.site_default_currency_symbol, setting.site_currency_position) }}</span>
                        </div>
                        <div class="flex justify-between" v-if="Number(checkoutProps.form.extra_charge || 0) > 0">
                            <span class="text-sm font-semibold text-gray-500">Extra Charge</span>
                            <span class="text-sm font-semibold text-gray-700">+{{ currencyFormat(checkoutProps.form.extra_charge || 0, setting.site_digit_after_decimal_point, setting.site_default_currency_symbol, setting.site_currency_position) }}</span>
                        </div>
                        <div class="flex justify-between text-gray-800 border-t border-gray-250/60 pt-3 mt-1">
                            <span class="text-base font-bold text-gray-800">Total Amount</span>
                            <span class="text-lg font-bold text-gray-900">
                                {{ currencyFormat(mobileTotalAmount, setting.site_digit_after_decimal_point, setting.site_default_currency_symbol, setting.site_currency_position) }}
                            </span>
                        </div>
                    </div>

                    <!-- Payment Mode (Image 2 style, Cash / Card / UPI in 3 columns) -->
                    <div class="bg-white">
                        <div style="display: grid !important; grid-template-columns: repeat(3, minmax(0, 1fr)) !important; gap: 12px !important; margin-bottom: 4px !important;">
                            <button type="button" 
                                    @click="setMobilePaymentMethod(posPaymentMethodEnum.CASH)"
                                    :style="checkoutProps.form.pos_payment_method === posPaymentMethodEnum.CASH ? 'border: 2px solid #1772FF !important; background-color: #EEF4FF !important; color: #1772FF !important;' : 'border: 1px solid #E2E8F0 !important; background-color: #ffffff !important; color: #64748B !important;'"
                                    class="flex flex-col items-center justify-center gap-2 py-3 rounded-2xl border transition-all active:scale-95">
                                <i class="fa-solid fa-money-bill-wave text-lg"></i>
                                <span class="text-xs font-semibold">Cash</span>
                            </button>
                            <button type="button" 
                                    @click="setMobilePaymentMethod(posPaymentMethodEnum.CARD)"
                                    :style="checkoutProps.form.pos_payment_method === posPaymentMethodEnum.CARD ? 'border: 2px solid #1772FF !important; background-color: #EEF4FF !important; color: #1772FF !important;' : 'border: 1px solid #E2E8F0 !important; background-color: #ffffff !important; color: #64748B !important;'"
                                    class="flex flex-col items-center justify-center gap-2 py-3 rounded-2xl border transition-all active:scale-95">
                                <i class="fa-solid fa-credit-card text-lg"></i>
                                <span class="text-xs font-semibold">Card</span>
                            </button>
                            <button type="button" 
                                    @click="setMobilePaymentMethod(posPaymentMethodEnum.MOBILE_BANKING)"
                                    :style="checkoutProps.form.pos_payment_method === posPaymentMethodEnum.MOBILE_BANKING ? 'border: 2px solid #1772FF !important; background-color: #EEF4FF !important; color: #1772FF !important;' : 'border: 1px solid #E2E8F0 !important; background-color: #ffffff !important; color: #64748B !important;'"
                                    class="flex flex-col items-center justify-center gap-2 py-3 rounded-2xl border transition-all active:scale-95">
                                <i class="fa-solid fa-qrcode text-lg"></i>
                                <span class="text-xs font-semibold">UPI</span>
                            </button>
                        </div>

                        <!-- Cash Received and Change -->
                        <div v-if="checkoutProps.form.pos_payment_method === posPaymentMethodEnum.CASH" class="mt-3 bg-gray-50 p-3 rounded-2xl border border-gray-150">
                            <label class="block text-xs font-bold text-gray-600 mb-1">Cash Received</label>
                            <input type="number" v-model="mobileReceivedAmount"
                                class="w-full h-10 px-3 text-xs border border-gray-200 rounded-xl focus:outline-none focus:border-blue-600 text-gray-800 bg-white">
                            <div class="flex justify-between items-center mt-2.5 text-xs font-bold">
                                <span class="text-gray-500">Change:</span>
                                <span class="text-green-600 text-sm">
                                    {{ currencyFormat(mobileChangeAmount, setting.site_digit_after_decimal_point, setting.site_default_currency_symbol, setting.site_currency_position) }}
                                </span>
                            </div>
                        </div>

                        <!-- Note / Ref for Card or Mobile Banking -->
                        <div v-if="checkoutProps.form.pos_payment_method !== posPaymentMethodEnum.CASH" class="mt-3">
                            <label class="block text-xs font-bold text-gray-600 mb-1">Transaction Ref / Note</label>
                            <input type="text" v-model="mobilePaymentNote" placeholder="Enter last 4 digits or txn ref"
                                class="w-full h-10 px-3 text-xs border border-gray-200 rounded-xl focus:outline-none focus:border-blue-600 text-gray-800 bg-white">
                        </div>
                    </div>
                </div>

                <!-- Bottom Button Area -->
                <div class="pt-4 border-t border-gray-100 mt-4">
                    <button @click="completeMobilePayment" 
                        class="w-full py-4 text-sm font-bold text-white rounded-2xl shadow-lg shadow-blue-600/20 active:scale-95 transition-all flex items-center justify-center gap-2"
                        style="background: linear-gradient(135deg, #1772FF 0%, #0052D4 100%) !important; color: #ffffff !important; border: none !important;">
                        <span style="color: #ffffff !important;">Complete Payment</span>
                        <i class="fa-regular fa-circle-check text-base" style="color: #ffffff !important;"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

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
import PosSearchComponent from "./PosSearchComponent";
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
        PaymentComponent,
        PosSearchComponent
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
            isMobileProceedOpen: false,
            mobileReceivedAmount: null,
            mobilePaymentNote: '',
            isTableDropdownOpen: false,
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
        mobileTotalAmount: function () {
            let deliveryCharge = this.checkoutProps.form.order_type === this.orderTypeEnums.delivery ? Number(this.checkoutProps.form.delivery_charge || 0) : 0;
            let extraCharge = (this.checkoutProps.form.order_type === this.orderTypeEnums.delivery || this.checkoutProps.form.order_type === this.orderTypeEnums.takeAway) ? Number(this.checkoutProps.form.extra_charge || 0) : 0;
            return Math.max(0, this.subtotal - this.posDiscount + this.totalTax + deliveryCharge + extraCharge);
        },
        mobileChangeAmount: function () {
            if (!this.mobileReceivedAmount) return 0;
            let received = parseFloat(this.mobileReceivedAmount) || 0;
            let change = received - this.mobileTotalAmount;
            return Math.max(0, change);
        },
        selectedTableName: function() {
            if (this.checkoutProps.form.order_type === this.orderTypeEnums.dineIn) {
                if (this.checkoutProps.form.dining_table_id) {
                    const table = this.diningtables.find(t => t.id === this.checkoutProps.form.dining_table_id);
                    return table ? table.name : 'Select Table';
                }
                return 'Select Table';
            } else if (this.checkoutProps.form.order_type === this.orderTypeEnums.delivery) {
                return 'Delivery';
            } else if (this.checkoutProps.form.order_type === this.orderTypeEnums.takeAway) {
                return 'Takeaway';
            }
            return 'Select Table';
        }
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
        handleSearchItemSelected: function (item) {
            if (window.innerWidth <= 767) {
                if (this.$refs.itemComponentRefMobile) {
                    this.$refs.itemComponentRefMobile.handleAddToCart(item);
                } else if (this.$refs.itemComponentRef) {
                    this.$refs.itemComponentRef.handleAddToCart(item);
                }
            } else {
                if (this.$refs.itemComponentRef) {
                    this.$refs.itemComponentRef.handleAddToCart(item);
                } else if (this.$refs.itemComponentRefMobile) {
                    this.$refs.itemComponentRefMobile.handleAddToCart(item);
                }
            }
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
            if (this.$refs.dineIn) this.$refs.dineIn.classList.add('active');
            if (this.$refs.takeAway) this.$refs.takeAway.classList.remove('active');
            if (this.$refs.dineInTable) this.$refs.dineInTable.classList.remove('active');
        },
        takeAwayOrder: function () {
            this.checkoutProps.form.order_type = this.orderTypeEnums.takeAway;
            this.checkoutProps.form.dining_table_id = null;
            this.checkoutProps.form.delivery_charge = 0;
            if (this.$refs.takeAway) this.$refs.takeAway.classList.add('active');
            if (this.$refs.dineIn) this.$refs.dineIn.classList.remove('active');
            if (this.$refs.dineInTable) this.$refs.dineInTable.classList.remove('active');
        },
        dineInTableOrder: function () {
            this.checkoutProps.form.order_type = this.orderTypeEnums.dineIn;
            this.checkoutProps.form.delivery_charge = 0;
            this.checkoutProps.form.extra_charge = 0;
            if (this.$refs.dineInTable) this.$refs.dineInTable.classList.add('active');
            if (this.$refs.takeAway) this.$refs.takeAway.classList.remove('active');
            if (this.$refs.dineIn) this.$refs.dineIn.classList.remove('active');
        },
        changeDeliveryProvider: function () {
            this.$store.dispatch('posCart/updateProvider', this.checkoutProps.form.delivery_provider).then().catch();
        },
        openMobileProceedPopup: function () {
            this.isMobileProceedOpen = true;
            this.mobileReceivedAmount = Math.round(this.mobileTotalAmount);
            this.mobilePaymentNote = '';
        },
        closeMobileProceedPopup: function () {
            this.isMobileProceedOpen = false;
        },
        setMobileOrderType: function (type) {
            if (type === this.orderTypeEnums.delivery) {
                this.dineInOrder();
            } else if (type === this.orderTypeEnums.takeAway) {
                this.takeAwayOrder();
            } else if (type === this.orderTypeEnums.dineIn) {
                this.dineInTableOrder();
            }
        },
        setMobilePaymentMethod: function (method) {
            this.checkoutProps.form.pos_payment_method = method;
        },
        toggleTableDropdown: function () {
            this.isTableDropdownOpen = !this.isTableDropdownOpen;
        },
        selectQuickTable: function (table) {
            this.dineInTableOrder();
            this.checkoutProps.form.dining_table_id = table.id;
            this.isTableDropdownOpen = false;
        },
        selectOrderTypeOnly: function (type) {
            if (type === this.orderTypeEnums.delivery) {
                this.dineInOrder();
            } else if (type === this.orderTypeEnums.takeAway) {
                this.takeAwayOrder();
            }
            this.checkoutProps.form.dining_table_id = null;
            this.isTableDropdownOpen = false;
        },
        getShortTableName: function (name) {
            if (!name) return '';
            return name.replace(/Table\s*/i, 'T');
        },
        completeMobilePayment: function () {
            if (this.checkoutProps.form.order_type === this.orderTypeEnums.dineIn && this.checkoutProps.form.dining_table_id) {
                this.syncTableSession(true);
                this.closeMobileProceedPopup();
            } else {
                this.loading.isActive = true;
                this.checkoutProps.form.subtotal = this.subtotal;
                let deliveryCharge = this.checkoutProps.form.order_type === this.orderTypeEnums.delivery ? Number(this.checkoutProps.form.delivery_charge || 0) : 0;
                this.checkoutProps.form.delivery_charge = deliveryCharge;
                let extraCharge = (this.checkoutProps.form.order_type === this.orderTypeEnums.delivery || this.checkoutProps.form.order_type === this.orderTypeEnums.takeAway) ? Number(this.checkoutProps.form.extra_charge || 0) : 0;
                this.checkoutProps.form.extra_charge = extraCharge;
                
                let totalAmount = this.mobileTotalAmount;
                this.checkoutProps.form.total = parseFloat(totalAmount).toFixed(this.setting.site_digit_after_decimal_point);
                
                if (this.checkoutProps.form.pos_payment_method === this.posPaymentMethodEnum.CASH) {
                    this.checkoutProps.form.pos_received_amount = this.mobileReceivedAmount ? parseFloat(this.mobileReceivedAmount) : totalAmount;
                    let roundedTotal = Math.round(totalAmount);
                    this.checkoutProps.form.round_off = parseFloat(roundedTotal - totalAmount).toFixed(this.setting.site_digit_after_decimal_point);
                    this.checkoutProps.form.pos_payment_note = null;
                } else {
                    this.checkoutProps.form.pos_received_amount = null;
                    this.checkoutProps.form.round_off = null;
                    this.checkoutProps.form.pos_payment_note = this.mobilePaymentNote || '';
                }
                
                this.formatItems();
                this.loading.isActive = false;
                
                if (this.$refs.paymentComponent) {
                    this.$refs.paymentComponent.isPrintPlusKot = true;
                    this.$refs.paymentComponent.confirmOrder(true);
                }
                this.closeMobileProceedPopup();
            }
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

<style scoped>
@media (min-width: 768px) {
  .pos-desktop-only {
    display: block;
  }
  .pos-mobile-only {
    display: none;
  }
}

@media (max-width: 767px) {
  .pos-desktop-only {
    display: none;
  }
  .pos-mobile-only {
    display: block;
  }
}

/* Hide scrollbar for Chrome, Safari and Opera */
.no-scrollbar::-webkit-scrollbar {
  display: none;
}

/* Hide scrollbar for IE, Edge and Firefox */
.no-scrollbar {
  -ms-overflow-style: none;  /* IE and Edge */
  scrollbar-width: none;  /* Firefox */
}

.mobile-proceed-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: rgba(0, 0, 0, 0.5);
  z-index: 9999;
  opacity: 0;
  pointer-events: none;
  transition: opacity 0.3s ease;
}

.mobile-proceed-overlay.active {
  opacity: 1;
  pointer-events: auto;
}

.mobile-proceed-popup {
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  background: #ffffff;
  border-radius: 16px 16px 0 0;
  padding: 16px;
  max-height: 85vh;
  z-index: 10000;
  transform: translateY(100%);
  transition: transform 0.3s cubic-bezier(0.25, 1, 0.5, 1);
  display: flex;
  flex-direction: column;
  box-shadow: 0 -10px 25px rgba(0, 0, 0, 0.15);
}

.mobile-proceed-popup.active {
  transform: translateY(0);
}

.mobile-popup-content {
  overflow-y: auto;
  flex: 1;
  padding-bottom: 20px;
}

.animate-fade-in {
  animation: fadeIn 0.2s ease-out forwards;
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(5px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
</style>

<style>
/* Global rules for scrollbar hiding (applies correctly to webkit scrollbars) */
.no-scrollbar::-webkit-scrollbar {
  display: none !important;
  width: 0 !important;
  height: 0 !important;
}
.no-scrollbar {
  -ms-overflow-style: none !important;  /* IE and Edge */
  scrollbar-width: none !important;  /* Firefox */
}
</style>