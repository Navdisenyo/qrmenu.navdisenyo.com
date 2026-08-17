import _ from "lodash";
import activityEnum from "../../enums/modules/activityEnum";
import orderTypeEnum from "../../enums/modules/orderTypeEnum";


export const posCart = {
    namespaced: true,
    state: {
        lists: [],
        subtotal: 0,
        discount: 0,
        totalTax: 0,
        orderType: null,
        deliveryProvider: 'customer'
    },
    getters: {
        lists: function (state) {
            return state.lists;
        },
        subtotal: function (state) {
            return state.subtotal;
        },
        discount: function (state) {
            return state.discount;
        },
        totalTax: function (state) {
            return state.totalTax || 0;
        },
        orderType: function (state) {
            return state.orderType;
        },
        deliveryProvider: function (state) {
            return state.deliveryProvider;
        }
    },
    actions: {
        lists: function (context, payload) {
            context.commit("lists", payload);
            context.commit("subtotal");
        },
        quantity: function (context, payload) {
            context.commit("quantity", payload);
            context.commit("subtotal");
            context.commit("discount",0);
        },
        deleteCartItem: function (context, payload) {
            context.commit("deleteCartItem", payload);
            context.commit("subtotal");
            context.commit("discount",0);
        },
        discount: function (context, payload) {
            context.commit("discount", payload);
            context.commit("subtotal");
        },
        destroyDiscount: function (context) {
            context.commit('discount', 0);
            context.commit("subtotal");
        },
        resetCart: function (context) {
            context.commit('resetCart');
        },
        updateProvider: function (context, payload) {
            context.commit("updateProvider", payload);
            context.commit("subtotal");
        },
    },
    mutations: {
        lists: function (state, payload) {
            if (payload.length > 0) {
                let isNew = false;
                let newChecker = [];
                let variationAndExtraChecker = [];
                _.forEach(payload, (pay) => {
                    if (state.lists.length === 0) {
                        isNew = true;
                    } else {
                        isNew = true;
                        _.forEach(state.lists, (list, listKey) => {
                            if (list.item_id === pay.item_id) {

                                if (state.lists[listKey].item_variations.variations !== "undefined") {
                                    if (Object.keys(state.lists[listKey].item_variations.variations).length !== 0) {
                                        _.forEach(state.lists[listKey].item_variations.variations, (variationId, variationKey) => {
                                            if (pay.item_variations.variations[variationKey] !== "undefined" && pay.item_variations.variations[variationKey] === variationId) {
                                                variationAndExtraChecker.push(true);
                                            } else {
                                                variationAndExtraChecker.push(false);
                                            }
                                        });
                                    }
                                }

                                if (pay.item_extras.extras.length !== 0 && state.lists[listKey].item_extras.extras.length !== 0) {
                                    _.forEach(pay.item_extras.extras, (payExtra) => {
                                        if (state.lists[listKey].item_extras.extras.includes(payExtra) && state.lists[listKey].item_extras.extras.length === pay.item_extras.extras.length) {
                                            variationAndExtraChecker.push(true);
                                        } else {
                                            variationAndExtraChecker.push(false);
                                        }
                                    });
                                } else {
                                    if (pay.item_extras.extras.length === state.lists[listKey].item_extras.extras.length) {
                                        variationAndExtraChecker.push(true);
                                    } else {
                                        variationAndExtraChecker.push(false);
                                    }
                                }

                                if (variationAndExtraChecker.includes(false)) {
                                    newChecker.push(false);
                                } else {
                                    newChecker.push(true);
                                    state.lists[listKey].quantity += pay.quantity;
                                }
                                variationAndExtraChecker = [];
                            } else {
                                newChecker.push(false);
                            }
                        });

                        _.forEach(newChecker, (check) => {
                            if (check) {
                                isNew = false;
                            }
                        });
                        newChecker = [];
                    }

                    if (isNew) {
                        state.lists.push({
                            discount: pay.discount,
                            image: pay.image,
                            instruction: pay.instruction,
                            item_extra_total: pay.item_extra_total,
                            item_extras: pay.item_extras,
                            item_id: pay.item_id,
                            item_variation_total: pay.item_variation_total,
                            item_variations: pay.item_variations,
                            name: pay.name,
                            base_currency_price: pay.base_currency_price,
                            base_convert_price: pay.base_convert_price,
                            base_currency_online_price: pay.base_currency_online_price,
                            base_convert_online_price: pay.base_convert_online_price,
                            online_price: pay.online_price,
                            currency_price: pay.currency_price,
                            convert_price: pay.convert_price,
                            tax_id: pay.tax_id,
                            tax_name: pay.tax_name,
                            tax_rate: pay.tax_rate,
                            tax_type: pay.tax_type,
                            quantity: pay.quantity
                        });
                        isNew = false;
                    }
                });
            }
        },
        subtotal: function (state) {
            if (state.lists.length > 0) {
                let subtotal = 0;
                _.forEach(state.lists, (list, listKey) => {
                    state.lists[listKey].total = ((list.convert_price + list.item_variation_total + list.item_extra_total) * list.quantity);
                    subtotal += state.lists[listKey].total;
                });
                state.subtotal = subtotal;

                let totalTax = 0;
                _.forEach(state.lists, (list) => {
                    let itemDiscount = 0;
                    if (subtotal > 0 && state.discount > 0) {
                        let itemProportion = list.total / subtotal;
                        itemDiscount = state.discount * itemProportion;
                    }
                    let itemBaseAfterDiscount = list.total - itemDiscount;
                    let itemTaxRate = Number(list.tax_rate) || 0;
                    let taxPrice = 0;
                    if (itemTaxRate > 0) {
                        if (list.tax_type === 5) { // TaxType::FIXED is 5
                            taxPrice = itemTaxRate;
                        } else { // PERCENTAGE
                            taxPrice = (itemBaseAfterDiscount * itemTaxRate) / 100;
                        }
                    }
                    totalTax += taxPrice;
                });
                state.totalTax = totalTax;
            } else {
                state.subtotal = 0;
                state.totalTax = 0;
            }
        },
        quantity: function (state, payload) {
            if (payload.status === "increment") {
                state.lists[payload.id].quantity++;
            } else if (payload.status === "decrement") {
                if (state.lists[payload.id].quantity === 1) {
                    state.lists.splice(payload.id, 1);
                    state.discount = 0;
                } else {
                    state.lists[payload.id].quantity--;
                }
            } else {
                state.lists[payload.id].quantity = payload.status;
            }
        },
        deleteCartItem: function (state, payload) {
            if (payload.status === "decrement") {
                state.lists.splice(payload.id,1);
            }
        },
        discount: function (state, payload) {
            state.discount = payload;
        },
        resetCart: function (state) {
            state.lists = [];
            state.subtotal = 0;
            state.discount = 0;
            state.totalTax = 0;
            state.deliveryProvider = 'customer';
        },
        updateProvider: function (state, payload) {
            state.deliveryProvider = payload;
            let useOnlinePrice = (payload === 'zomato' || payload === 'swiggy' || payload === 'Zomato' || payload === 'Swiggy');
            
            if (state.lists.length > 0) {
                _.forEach(state.lists, (list, listKey) => {
                    if (useOnlinePrice && Number(state.lists[listKey].online_price) > 0) {
                        state.lists[listKey].convert_price = state.lists[listKey].base_convert_online_price;
                        state.lists[listKey].currency_price = state.lists[listKey].base_currency_online_price;
                    } else {
                        state.lists[listKey].convert_price = state.lists[listKey].base_convert_price;
                        state.lists[listKey].currency_price = state.lists[listKey].base_currency_price;
                    }
                });
            }
        }
    },
};
