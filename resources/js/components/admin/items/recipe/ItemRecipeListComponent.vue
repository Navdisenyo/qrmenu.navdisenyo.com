<template>
    <LoadingComponent :props="loading" />

    <div class="db-card mb-5">
        <div class="db-card-header border-none flex flex-wrap justify-between items-center gap-4">
            <div>
                <h3 class="db-card-title text-xl font-semibold">{{ $t("label.recipe") }}</h3>
                <p class="text-sm text-gray-500 mt-1">Configure ingredients and calculate recipe cost dynamically.</p>
            </div>
            <div class="flex items-center gap-4" v-if="variations.length > 0">
                <label for="recipe_variation" class="db-field-title font-medium !mb-0">Select Variation:</label>
                <vue-select class="db-field-control w-64" id="recipe_variation"
                    v-model="selectedVariationId" :options="variationOptions" label-by="name" value-by="id"
                    :closeOnSelect="true" :searchable="true" @update:modelValue="loadRecipe" />
            </div>
        </div>

        <div class="db-table-responsive p-4 sm:p-5">
            <!-- Dynamic Costing Summary Card -->
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 mb-6 flex flex-wrap justify-between items-center gap-4">
                <div>
                    <span class="text-sm text-gray-500 block">Total Calculated Cost</span>
                    <span class="text-2xl font-bold text-slate-800">{{ currencyFormat(totalCost) }}</span>
                </div>
                <div class="text-right">
                    <span class="text-sm text-gray-500 block">Selling Price</span>
                    <span class="text-xl font-semibold text-primary">{{ currencyFormat(itemPrice) }}</span>
                </div>
                <div class="bg-white px-4 py-2 rounded-lg border border-slate-100 shadow-sm">
                    <span class="text-xs text-gray-400 block uppercase tracking-wider font-semibold">Margin</span>
                    <span class="text-lg font-bold" :class="marginClass">{{ marginPercentage }}%</span>
                </div>
            </div>

            <table class="db-table stripe table-auto sm:table-fixed">
                <thead class="db-table-head">
                    <tr class="db-table-head-tr">
                        <th class="db-table-head-th w-2/5">{{ $t("label.name") }}</th>
                        <th class="db-table-head-th w-1/5">Qty</th>
                        <th class="db-table-head-th w-1/5">{{ $t("label.unit") }}</th>
                        <th class="db-table-head-th w-1/5">Est. Cost</th>
                        <th class="db-table-head-th w-[60px]"></th>
                    </tr>
                </thead>
                <tbody class="db-table-body" v-if="ingredients.length > 0">
                    <tr class="db-table-body-tr" v-for="(ingredient, index) in ingredients" :key="index">
                        <td class="db-table-body-td">
                            <vue-select class="db-field-control w-full"
                                v-model="ingredient.inventory_id" :options="inventories" label-by="name" value-by="id"
                                :closeOnSelect="true" :searchable="true" placeholder="Choose Ingredient..."
                                @update:modelValue="onIngredientChange(index)" />
                        </td>
                        <td class="db-table-body-td">
                            <input type="text" v-model="ingredient.quantity" v-on:keypress="numberOnly($event)"
                                class="db-field-control w-full text-right" placeholder="0.00" />
                        </td>
                        <td class="db-table-body-td">
                            <vue-select class="db-field-control w-full"
                                v-model="ingredient.unit" :options="unitOptions" label-by="name" value-by="id"
                                :closeOnSelect="true" :searchable="false" />
                        </td>
                        <td class="db-table-body-td font-medium text-slate-600">
                            {{ currencyFormat(calculateRowCost(ingredient)) }}
                        </td>
                        <td class="db-table-body-td text-center">
                            <button type="button" @click="removeIngredient(index)" class="text-red-500 hover:text-red-700 transition">
                                <i class="lab lab-trash-line-2 text-xl"></i>
                            </button>
                        </td>
                    </tr>
                </tbody>
                <tbody class="db-table-body" v-else>
                    <tr>
                        <td colspan="5" class="text-center py-8 text-gray-400">
                            No ingredients added yet. Click "+ Add Ingredient" below to build your Recipe BOM.
                        </td>
                    </tr>
                </tbody>
            </table>

            <div class="flex flex-wrap gap-4 mt-6 justify-between">
                <button type="button" @click="addIngredient" class="db-btn-outline py-2 text-primary border-primary">
                    <i class="lab lab-add-circle-1 text-lg"></i>
                    <span>Add Ingredient</span>
                </button>

                <button type="button" @click="saveRecipe" class="db-btn py-2 text-white bg-primary">
                    <i class="lab lab-save text-lg"></i>
                    <span>Save Recipe</span>
                </button>
            </div>
        </div>
    </div>
</template>

<script>
import LoadingComponent from "../../components/LoadingComponent";
import alertService from "../../../../services/alertService";
import appService from "../../../../services/appService";

export default {
    name: "ItemRecipeListComponent",
    components: { LoadingComponent },
    props: {
        item: { type: Number, required: true }
    },
    data() {
        return {
            loading: { isActive: false },
            selectedVariationId: null,
            variations: [],
            ingredients: [],
            unitOptions: [
                { id: "KG", name: "KG" },
                { id: "Gram", name: "Gram" },
                { id: "Liter", name: "Liter" },
                { id: "ML", name: "ML" },
                { id: "PCS", name: "PCS" }
            ]
        };
    },
    computed: {
        inventories() {
            return this.$store.getters["inventory/lists"];
        },
        variationOptions() {
            return this.variations.map(v => ({ id: v.id, name: v.name }));
        },
        itemDetails() {
            return this.$store.getters['item/show'];
        },
        itemPrice() {
            if (this.selectedVariationId) {
                const found = this.variations.find(v => v.id === this.selectedVariationId);
                return found ? parseFloat(found.price) : 0;
            }
            return this.itemDetails ? parseFloat(this.itemDetails.price) : 0;
        },
        totalCost() {
            return this.ingredients.reduce((sum, item) => sum + this.calculateRowCost(item), 0);
        },
        marginPercentage() {
            if (this.itemPrice <= 0) return 0;
            const margin = this.itemPrice - this.totalCost;
            return Math.max(0, Math.round((margin / this.itemPrice) * 100));
        },
        marginClass() {
            if (this.marginPercentage >= 40) return "text-emerald-600";
            if (this.marginPercentage >= 15) return "text-amber-600";
            return "text-rose-600";
        }
    },
    mounted() {
        this.initialize();
    },
    methods: {
        numberOnly(e) {
            return appService.floatNumber(e);
        },
        currencyFormat(value) {
            const setting = this.$store.getters['frontendSetting/lists'];
            if (!setting) return `$${parseFloat(value || 0).toFixed(2)}`;
            return appService.currencyFormat(value, setting.site_digit_after_decimal_point, setting.site_default_currency_symbol, setting.site_currency_position);
        },
        initialize() {
            this.loading.isActive = true;
            // Load inventories for ingredients dropdown
            this.$store.dispatch("inventory/lists", { paginate: 0 }).then(() => {
                // Fetch item details & variations
                this.$store.dispatch("item/show", this.item).then((res) => {
                    const itemData = res.data.data;
                    // Check if variations exist (nested in the response)
                    if (itemData.variations && itemData.variations.length > 0) {
                        // The variations in backend response are grouped or listed. Let's flatten or extract them.
                        // Let's get them from variations store as well to be sure
                        this.$store.dispatch("itemVariation/listGroupByAttributes", { id: this.item, paginate: 0 }).then((vRes) => {
                            // Collect children of grouped variations
                            const flatVariations = [];
                            vRes.data.data.forEach(group => {
                                if (group.children) {
                                    group.children.forEach(child => {
                                        flatVariations.push(child);
                                    });
                                }
                            });
                            this.variations = flatVariations;
                            if (this.variations.length > 0) {
                                this.selectedVariationId = this.variations[0].id;
                            }
                            this.loadRecipe();
                        }).catch(() => {
                            this.loadRecipe();
                        });
                    } else {
                        this.loadRecipe();
                    }
                }).catch(() => {
                    this.loading.isActive = false;
                });
            }).catch(() => {
                this.loading.isActive = false;
            });
        },
        loadRecipe() {
            this.loading.isActive = true;
            this.$store.dispatch("itemRecipe/lists", {
                item_id: this.item,
                item_variation_id: this.selectedVariationId
            }).then((res) => {
                this.ingredients = res.data.data.map(ingredient => ({
                    inventory_id: ingredient.inventory_id,
                    quantity: ingredient.quantity,
                    unit: ingredient.unit
                }));
                this.loading.isActive = false;
            }).catch(() => {
                this.loading.isActive = false;
            });
        },
        onIngredientChange(index) {
            const ingredient = this.ingredients[index];
            const inv = this.inventories.find(i => i.id === ingredient.inventory_id);
            if (inv) {
                // Autopopulate matching unit if possible
                ingredient.unit = inv.unit || "PCS";
            }
        },
        addIngredient() {
            this.ingredients.push({
                inventory_id: null,
                quantity: "",
                unit: "Gram"
            });
        },
        removeIngredient(index) {
            this.ingredients.splice(index, 1);
        },
        calculateRowCost(ingredient) {
            if (!ingredient.inventory_id || !ingredient.quantity) return 0;
            const inv = this.inventories.find(i => i.id === ingredient.inventory_id);
            if (!inv) return 0;

            const qty = parseFloat(ingredient.quantity);
            if (isNaN(qty) || qty <= 0) return 0;

            const purchasePrice = parseFloat(inv.purchase_price) || 0;
            const purchaseQty = parseFloat(inv.purchase_quantity) || 1;
            if (purchaseQty <= 0) return 0;

            // Unit Conversions
            const invUnit = (inv.unit || "").toLowerCase();
            const recUnit = (ingredient.unit || "").toLowerCase();

            let factor = 1;

            if (invUnit === "kg" && recUnit === "gram") {
                factor = 1 / 1000;
            } else if (invUnit === "gram" && recUnit === "kg") {
                factor = 1000;
            } else if (invUnit === "liter" && recUnit === "ml") {
                factor = 1 / 1000;
            } else if (invUnit === "ml" && recUnit === "liter") {
                factor = 1000;
            }

            return (qty * factor * purchasePrice) / purchaseQty;
        },
        saveRecipe() {
            // Validate ingredients
            const validIngredients = this.ingredients.filter(i => i.inventory_id && parseFloat(i.quantity) > 0);
            if (validIngredients.length === 0 && this.ingredients.length > 0) {
                alertService.error("Please fill in valid ingredient details.");
                return;
            }

            this.loading.isActive = true;
            this.$store.dispatch("itemRecipe/save", {
                item_id: this.item,
                form: {
                    item_variation_id: this.selectedVariationId,
                    ingredients: validIngredients
                }
            }).then((res) => {
                this.loading.isActive = false;
                alertService.success("Recipe BOM saved successfully!");
                this.loadRecipe();
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err.response?.data?.message || "Failed to save recipe.");
            });
        }
    }
};
</script>
