<template>
    <LoadingComponent :props="loading" />

    <div class="db-card">
        <div class="db-card-header border-none flex flex-wrap justify-between items-center gap-4">
            <h3 class="db-card-title text-xl font-bold">{{ $t("menu.inventory") }}</h3>
            <!-- Tabs Menu -->
            <div class="flex border-b border-gray-200">
                <button type="button" @click="changeTab('stock')"
                    :class="['px-4 py-2 font-medium text-sm transition', activeTab === 'stock' ? 'border-b-2 border-primary text-primary font-semibold' : 'text-gray-500 hover:text-gray-700']">
                    Stock Items
                </button>
                <button type="button" @click="changeTab('recipes')"
                    :class="['px-4 py-2 font-medium text-sm transition', activeTab === 'recipes' ? 'border-b-2 border-primary text-primary font-semibold' : 'text-gray-500 hover:text-gray-700']">
                    Recipe BOM Manager
                </button>
            </div>
        </div>

        <!-- Inventory Stock Tab -->
        <div v-if="activeTab === 'stock'">
            <div class="db-card-header border-none pt-0 flex justify-end">
                <div class="db-card-filter">
                    <TableLimitComponent :method="list" :search="props.search" :page="paginationPage" />
                    <InventoryWastageModalComponent :props="props" />
                    <InventoryCreateComponent :props="props" />
                </div>
            </div>

            <div class="table-filter-div active">
                <form class="p-4 sm:p-5 mb-5" @submit.prevent="search">
                    <div class="row">
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="name" class="db-field-title after:hidden">{{ $t("label.name") }}</label>
                            <input id="name" v-model="props.search.name" type="text" class="db-field-control" />
                        </div>
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="sku" class="db-field-title after:hidden">{{ $t("label.sku") }}</label>
                            <input id="sku" v-model="props.search.sku" type="text" class="db-field-control" />
                        </div>
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="searchStatus" class="db-field-title after:hidden">{{ $t("label.status") }}</label>
                            <vue-select class="db-field-control f-b-custom-select" id="searchStatus"
                                v-model="props.search.status" :options="[
                                    { id: enums.statusEnum.ACTIVE, name: $t('label.active') },
                                    { id: enums.statusEnum.INACTIVE, name: $t('label.inactive') },
                                ]" label-by="name" value-by="id" :closeOnSelect="true" :searchable="true"
                                :clearOnClose="true" placeholder="--" search-placeholder="--" />
                        </div>

                        <div class="col-12">
                            <div class="flex flex-wrap gap-3 mt-4">
                                <button class="db-btn py-2 text-white bg-primary">
                                    <i class="lab lab-search-line lab-font-size-16"></i>
                                    <span>{{ $t("button.search") }}</span>
                                </button>
                                <button type="button" class="db-btn py-2 text-white bg-gray-600" @click="clear">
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
                            <th class="db-table-head-th">{{ $t("label.sku") }}</th>
                            <th class="db-table-head-th">{{ $t("label.unit") }}</th>
                            <th class="db-table-head-th">{{ $t("label.purchase_price") }}</th>
                            <th class="db-table-head-th">{{ $t("label.stock_quantity") }}</th>
                            <th class="db-table-head-th">{{ $t("label.alert_quantity") }}</th>
                            <th class="db-table-head-th">{{ $t("label.status") }}</th>
                            <th class="db-table-head-th" v-if="hasActionPermissions">
                                {{ $t("label.action") }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="db-table-body" v-if="inventories.length > 0">
                        <tr class="db-table-body-tr" v-for="inventory in inventories" :key="inventory.id">
                            <td class="db-table-body-td">{{ inventory.name }}</td>
                            <td class="db-table-body-td">{{ inventory.sku || "-" }}</td>
                            <td class="db-table-body-td">{{ inventory.unit || "-" }}</td>
                            <td class="db-table-body-td">{{ currencyFormat(inventory.purchase_price) }}</td>
                            <td class="db-table-body-td">
                                <span :class="inventory.is_low_stock ? 'text-red-500 font-medium' : ''">
                                    {{ inventory.stock_quantity }}
                                </span>
                            </td>
                            <td class="db-table-body-td">{{ inventory.alert_quantity }}</td>
                            <td class="db-table-body-td">
                                <span :class="statusClass(inventory.status)">
                                    {{ enums.statusEnumArray[inventory.status] }}
                                </span>
                            </td>
                            <td class="db-table-body-td" v-if="hasActionPermissions">
                                <div class="flex justify-start items-center sm:items-start sm:justify-start gap-1.5">
                                    <SmModalEditComponent v-if="permissionChecker('inventory_edit')"
                                        @click="edit(inventory)" />
                                    <button class="db-btn-outline sm warning modal-btn m-0.5"
                                        v-if="permissionChecker('inventory_stock_update') || permissionChecker('inventory_use')"
                                        @click="openStockModal(inventory)">
                                        <i class="lab lab-reload-line"></i>
                                        <span>
                                            {{ permissionChecker('inventory_stock_update') ? $t("label.update_stock") :
                                                $t("label.use_stock") }}
                                        </span>
                                    </button>
                                    <SmDeleteComponent v-if="permissionChecker('inventory_delete')"
                                        @click="destroy(inventory.id)" />
                                </div>
                            </td>
                        </tr>
                    </tbody>
                    <tbody class="db-table-body" v-else>
                        <tr class="db-table-body-tr">
                            <td class="db-table-body-td text-center" :colspan="hasActionPermissions ? 8 : 7">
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
                v-if="inventories.length > 0">
                <PaginationSMBox :pagination="pagination" :method="list" />
                <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
                    <PaginationTextComponent :props="{ page: paginationPage }" />
                    <PaginationBox :pagination="pagination" :method="list" />
                </div>
            </div>
        </div>

        <!-- Recipe BOM Manager Tab -->
        <div v-else-if="activeTab === 'recipes'">
            <div class="table-filter-div active">
                <form class="p-4 sm:p-5 mb-5" @submit.prevent="searchRecipes">
                    <div class="row">
                        <div class="col-12 sm:col-6 md:col-4 xl:col-3">
                            <label for="recipe_item_name" class="db-field-title after:hidden">Search Item</label>
                            <input id="recipe_item_name" v-model="recipeProps.search.name" type="text" class="db-field-control" placeholder="Search menu item..." />
                        </div>
                        <div class="col-12">
                            <div class="flex flex-wrap gap-3 mt-4">
                                <button class="db-btn py-2 text-white bg-primary">
                                    <i class="lab lab-search-line lab-font-size-16"></i>
                                    <span>{{ $t("button.search") }}</span>
                                </button>
                                <button type="button" class="db-btn py-2 text-white bg-gray-600" @click="clearRecipes">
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
                            <th class="db-table-head-th">Item Name</th>
                            <th class="db-table-head-th">Category</th>
                            <th class="db-table-head-th">Selling Price</th>
                            <th class="db-table-head-th">Calculated Cost (BOM)</th>
                            <th class="db-table-head-th">Margin / Profit</th>
                            <th class="db-table-head-th">Action</th>
                        </tr>
                    </thead>
                    <tbody class="db-table-body" v-if="recipeItems.length > 0">
                        <tr class="db-table-body-tr" v-for="item in recipeItems" :key="item.id">
                            <td class="db-table-body-td font-semibold">{{ item.name }}</td>
                            <td class="db-table-body-td">{{ item.category_name }}</td>
                            <td class="db-table-body-td">{{ currencyFormat(item.price) }}</td>
                            <td class="db-table-body-td text-rose-600 font-medium">
                                {{ currencyFormat(item.cost_price || 0) }}
                                <span v-if="item.cost_price > 0" class="text-xs text-green-600 ml-1">BOM</span>
                                <span v-else class="text-xs text-gray-400 ml-1">No recipe</span>
                            </td>
                            <td class="db-table-body-td font-medium">
                                <span :class="(item.price - (item.cost_price || 0)) >= 0 ? 'text-emerald-600' : 'text-rose-600'">
                                    {{ currencyFormat(Math.max(0, item.price - (item.cost_price || 0))) }}
                                </span>
                                <span class="text-xs text-gray-500 font-normal ml-1">
                                    ({{ item.price > 0 ? Math.max(0, Math.round(((item.price - (item.cost_price || 0)) / item.price) * 100)) : 0 }}%)
                                </span>
                            </td>
                            <td class="db-table-body-td">
                                <button type="button" class="db-btn-outline sm m-0.5" @click="openRecipeModal(item)">
                                    <i class="lab lab-item"></i>
                                    <span>Manage Recipe</span>
                                </button>
                            </td>
                        </tr>
                    </tbody>
                    <tbody class="db-table-body" v-else>
                        <tr class="db-table-body-tr">
                            <td class="db-table-body-td text-center" colspan="6">
                                <span class="d-block mt-3 text-lg">{{ $t("message.no_data_available") }}</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination for recipes -->
            <div class="flex items-center justify-between border-t border-gray-200 bg-white px-4 py-6"
                v-if="recipeItems.length > 0">
                <PaginationSMBox :pagination="recipePagination" :method="fetchRecipeItems" />
                <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
                    <PaginationTextComponent :props="{ page: recipePaginationPage }" />
                    <PaginationBox :pagination="recipePagination" :method="fetchRecipeItems" />
                </div>
            </div>
        </div>
    </div>

    <div id="inventoryStockModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3 class="modal-title">{{ stockModalTitle }}: {{ stockForm.inventory_name }}</h3>
                <button class="modal-close fa-solid fa-xmark text-xl text-slate-400 hover:text-red-500"
                    @click="resetStockModal"></button>
            </div>
            <div class="modal-body">
                <form @submit.prevent="submitStockUpdate">
                    <div class="form-row">
                        <div class="form-col-12 sm:form-col-6" v-if="permissionChecker('inventory_stock_update')">
                            <label for="movement_type" class="db-field-title required">{{ $t("label.movement_type") }}</label>
                            <vue-select class="db-field-control f-b-custom-select" id="movement_type"
                                v-model="stockForm.movement_type" :options="movementTypes" label-by="name" value-by="id"
                                :closeOnSelect="true" :searchable="false" :clearOnClose="true" placeholder="--"
                                search-placeholder="--" />
                            <small class="db-field-alert" v-if="stockErrors.movement_type">
                                {{ stockErrors.movement_type[0] }}
                            </small>
                        </div>
                        <div class="form-col-12 sm:form-col-6">
                            <label for="quantity" class="db-field-title required">{{ $t("label.quantity") }}</label>
                            <input id="quantity" v-model="stockForm.quantity" v-on:keypress="numberOnly($event)"
                                type="text" class="db-field-control" :class="stockErrors.quantity ? 'invalid' : ''" />
                            <small class="db-field-alert" v-if="stockErrors.quantity">{{ stockErrors.quantity[0] }}</small>
                        </div>
                        <div class="form-col-12">
                            <label for="note" class="db-field-title">{{ $t("label.note") }}</label>
                            <textarea id="note" rows="2" class="db-field-control" v-model="stockForm.note"
                                :class="stockErrors.note ? 'invalid' : ''"></textarea>
                            <small class="db-field-alert" v-if="stockErrors.note">{{ stockErrors.note[0] }}</small>
                        </div>
                        <div class="form-col-12">
                            <div class="modal-btns">
                                <button type="button" class="modal-btn-outline modal-close" @click="resetStockModal">
                                    <i class="lab lab-close"></i>
                                    <span>{{ $t("button.close") }}</span>
                                </button>
                                <button type="submit" class="db-btn py-2 text-white bg-primary">
                                    <i class="lab lab-save"></i>
                                    <span>{{ $t("button.save") }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="recipeBOMModal" class="modal">
        <div class="modal-dialog max-w-[800px] w-full">
            <div class="modal-header">
                <h3 class="modal-title font-semibold text-lg text-primary">Manage Recipe: {{ selectedItemName }}</h3>
                <button class="modal-close fa-solid fa-xmark text-xl text-slate-400 hover:text-red-500"
                    @click="closeRecipeModal"></button>
            </div>
            <div class="modal-body p-0 rounded-b-lg">
                <ItemRecipeListComponent v-if="selectedItemId" :item="selectedItemId" />
            </div>
        </div>
    </div>
</template>

<script>
import LoadingComponent from "../components/LoadingComponent";
import InventoryCreateComponent from "./InventoryCreateComponent.vue";
import InventoryWastageModalComponent from "./InventoryWastageModalComponent.vue";
import ItemRecipeListComponent from "../items/recipe/ItemRecipeListComponent";
import alertService from "../../../services/alertService";
import PaginationTextComponent from "../components/pagination/PaginationTextComponent";
import PaginationBox from "../components/pagination/PaginationBox";
import PaginationSMBox from "../components/pagination/PaginationSMBox";
import appService from "../../../services/appService";
import statusEnum from "../../../enums/modules/statusEnum";
import TableLimitComponent from "../components/TableLimitComponent";
import SmDeleteComponent from "../components/buttons/SmDeleteComponent";
import SmModalEditComponent from "../components/buttons/SmModalEditComponent";
import ENV from "../../../config/env";

export default {
    name: "InventoryListComponent",
    components: {
        TableLimitComponent,
        PaginationSMBox,
        PaginationBox,
        PaginationTextComponent,
        InventoryCreateComponent,
        InventoryWastageModalComponent,
        LoadingComponent,
        SmDeleteComponent,
        SmModalEditComponent,
        ItemRecipeListComponent,
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            activeTab: "stock",
            selectedItemId: null,
            selectedItemName: "",
            enums: {
                statusEnum: statusEnum,
                statusEnumArray: {
                    [statusEnum.ACTIVE]: this.$t("label.active"),
                    [statusEnum.INACTIVE]: this.$t("label.inactive"),
                },
            },
            props: {
                form: {
                    name: "",
                    sku: "",
                    unit: "",
                    stock_quantity: 0,
                    alert_quantity: 0,
                    purchase_price: 0,
                    purchase_quantity: 0,
                    supplier: "",
                    status: statusEnum.ACTIVE,
                },
                search: {
                    paginate: 1,
                    page: 1,
                    per_page: 10,
                    order_column: "id",
                    order_type: "desc",
                    name: "",
                    sku: "",
                    status: null,
                },
            },
            recipeProps: {
                search: {
                    paginate: 1,
                    page: 1,
                    per_page: 10,
                    name: "",
                }
            },
            stockForm: {
                id: null,
                inventory_name: "",
                movement_type: "in",
                quantity: "",
                note: "",
            },
            stockErrors: {},
            ENV: ENV,
        };
    },
    computed: {
        inventories: function () {
            return this.$store.getters["inventory/lists"];
        },
        pagination: function () {
            return this.$store.getters["inventory/pagination"];
        },
        paginationPage: function () {
            return this.$store.getters["inventory/page"];
        },
        recipeItems: function () {
            return this.$store.getters['item/lists'];
        },
        recipePagination: function () {
            return this.$store.getters['item/pagination'];
        },
        recipePaginationPage: function () {
            return this.$store.getters['item/page'];
        },
        movementTypes: function () {
            return [
                { id: "in", name: this.$t("label.stock_in") },
                { id: "out", name: this.$t("label.stock_out") },
                { id: "use", name: this.$t("label.stock_use") },
            ];
        },
        hasActionPermissions: function () {
            return this.permissionChecker("inventory_edit") ||
                this.permissionChecker("inventory_delete") ||
                this.permissionChecker("inventory_stock_update") ||
                this.permissionChecker("inventory_use");
        },
        stockModalTitle: function () {
            return this.permissionChecker("inventory_stock_update")
                ? this.$t("label.update_stock")
                : this.$t("label.use_stock");
        },
    },
    mounted() {
        this.list();
    },
    methods: {
        currencyFormat(value) {
            const setting = this.$store.getters['frontendSetting/lists'];
            if (!setting) return `$${parseFloat(value || 0).toFixed(2)}`;
            return appService.currencyFormat(value, setting.site_digit_after_decimal_point, setting.site_default_currency_symbol, setting.site_currency_position);
        },
        permissionChecker(e) {
            return appService.permissionChecker(e);
        },
        numberOnly: function (e) {
            return appService.floatNumber(e);
        },
        statusClass: function (status) {
            return appService.statusClass(status);
        },
        search: function () {
            this.list();
        },
        clear: function () {
            this.props.search.paginate = 1;
            this.props.search.page = 1;
            this.props.search.name = "";
            this.props.search.sku = "";
            this.props.search.status = null;
            this.list();
        },
        list: function (page = 1) {
            this.loading.isActive = true;
            this.props.search.page = page;
            this.$store.dispatch("inventory/lists", this.props.search).then(() => {
                this.loading.isActive = false;
            }).catch(() => {
                this.loading.isActive = false;
            });
        },
        edit: function (inventory) {
            appService.modalShow("#modal");
            this.loading.isActive = true;
            this.$store.dispatch("inventory/edit", inventory.id);
            this.props.form = {
                name: inventory.name,
                sku: inventory.sku,
                unit: inventory.unit,
                stock_quantity: inventory.stock_quantity,
                alert_quantity: inventory.alert_quantity,
                purchase_price: inventory.purchase_price,
                purchase_quantity: inventory.purchase_quantity,
                supplier: inventory.supplier,
                status: inventory.status,
            };
            this.loading.isActive = false;
        },
        destroy: function (id) {
            appService.destroyConfirmation().then(() => {
                this.loading.isActive = true;
                this.$store.dispatch("inventory/destroy", { id: id, search: this.props.search }).then(() => {
                    this.loading.isActive = false;
                    alertService.successFlip(null, this.$t("menu.inventory"));
                }).catch((err) => {
                    this.loading.isActive = false;
                    alertService.error(err.response?.data?.message);
                });
            }).catch(() => {
                this.loading.isActive = false;
            });
        },
        openStockModal: function (inventory) {
            this.stockErrors = {};
            this.stockForm.id = inventory.id;
            this.stockForm.inventory_name = inventory.name;
            this.stockForm.quantity = "";
            this.stockForm.note = "";
            this.stockForm.movement_type = this.permissionChecker("inventory_stock_update") ? "in" : "use";
            appService.modalShow("#inventoryStockModal");
        },
        resetStockModal: function () {
            this.stockErrors = {};
            this.stockForm = {
                id: null,
                inventory_name: "",
                movement_type: "in",
                quantity: "",
                note: "",
            };
            appService.modalHide("#inventoryStockModal");
        },
        submitStockUpdate: function () {
            if (!this.stockForm.id) {
                return;
            }
            this.loading.isActive = true;
            this.$store.dispatch("inventory/stockUpdate", {
                id: this.stockForm.id,
                form: {
                    movement_type: this.stockForm.movement_type,
                    quantity: this.stockForm.quantity,
                    note: this.stockForm.note,
                },
                search: this.props.search,
            }).then(() => {
                this.loading.isActive = false;
                this.resetStockModal();
                alertService.success(this.$t("message.inventory_stock_updated"));
            }).catch((err) => {
                this.loading.isActive = false;
                this.stockErrors = err.response?.data?.errors ?? {};
                if (!err.response?.data?.errors && err.response?.data?.message) {
                    alertService.error(err.response.data.message);
                }
            });
        },
        changeTab: function (tab) {
            this.activeTab = tab;
            if (tab === 'recipes') {
                this.fetchRecipeItems();
            } else {
                this.list();
            }
        },
        fetchRecipeItems: function (page = 1) {
            this.loading.isActive = true;
            this.recipeProps.search.page = page;
            // Force server fetch (bypass Dexie offline cache) so cost_price is always current
            const searchParams = Object.assign({}, this.recipeProps.search, { vuex: true });
            this.$store.dispatch("item/lists", searchParams).then(() => {
                this.loading.isActive = false;
            }).catch(() => {
                this.loading.isActive = false;
            });
        },
        searchRecipes: function () {
            this.fetchRecipeItems();
        },
        clearRecipes: function () {
            this.recipeProps.search.page = 1;
            this.recipeProps.search.name = "";
            this.fetchRecipeItems();
        },
        openRecipeModal: function (item) {
            this.selectedItemId = item.id;
            this.selectedItemName = item.name;
            appService.modalShow("#recipeBOMModal");
        },
        closeRecipeModal: function () {
            this.selectedItemId = null;
            this.selectedItemName = "";
            appService.modalHide("#recipeBOMModal");
            this.fetchRecipeItems(this.recipePaginationPage);
        },
    },
};
</script>
