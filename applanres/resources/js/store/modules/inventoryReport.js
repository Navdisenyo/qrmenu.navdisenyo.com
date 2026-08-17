import axios from "axios";
import appService from "../../services/appService";

export const inventoryReport = {
    namespaced: true,
    state: {
        profitLoss: {},
        foodCost: [],
        lowStock: [],
        inventoryValuation: { items: [], total_items: 0, total_stock_value: 0 },
        purchaseReport: { items: [], total_items: 0, total_purchase_value: 0 }
    },
    getters: {
        profitLoss: function (state) {
            return state.profitLoss;
        },
        foodCost: function (state) {
            return state.foodCost;
        },
        lowStock: function (state) {
            return state.lowStock;
        },
        inventoryValuation: function (state) {
            return state.inventoryValuation;
        },
        purchaseReport: function (state) {
            return state.purchaseReport;
        }
    },
    actions: {
        profitLoss: function (context, payload) {
            return new Promise((resolve, reject) => {
                let url = "admin/inventory-reports/profit-loss";
                if (payload) {
                    url = url + appService.requestHandler(payload);
                }
                axios.get(url).then((res) => {
                    context.commit("profitLoss", res.data.data);
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        foodCost: function (context, payload) {
            return new Promise((resolve, reject) => {
                let url = "admin/inventory-reports/food-cost";
                if (payload) {
                    url = url + appService.requestHandler(payload);
                }
                axios.get(url).then((res) => {
                    context.commit("foodCost", res.data.data);
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        lowStock: function (context, payload) {
            return new Promise((resolve, reject) => {
                let url = "admin/inventory-reports/low-stock";
                if (payload) {
                    url = url + appService.requestHandler(payload);
                }
                axios.get(url).then((res) => {
                    context.commit("lowStock", res.data.data);
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        inventoryValuation: function (context, payload) {
            return new Promise((resolve, reject) => {
                let url = "admin/inventory-reports/inventory";
                if (payload) {
                    url = url + appService.requestHandler(payload);
                }
                axios.get(url).then((res) => {
                    context.commit("inventoryValuation", res.data.data);
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        },
        purchaseReport: function (context, payload) {
            return new Promise((resolve, reject) => {
                let url = "admin/inventory-reports/purchase";
                if (payload) {
                    url = url + appService.requestHandler(payload);
                }
                axios.get(url).then((res) => {
                    context.commit("purchaseReport", res.data.data);
                    resolve(res);
                }).catch((err) => {
                    reject(err);
                });
            });
        }
    },
    mutations: {
        profitLoss: function (state, payload) {
            state.profitLoss = payload;
        },
        foodCost: function (state, payload) {
            state.foodCost = payload;
        },
        lowStock: function (state, payload) {
            state.lowStock = payload;
        },
        inventoryValuation: function (state, payload) {
            state.inventoryValuation = payload;
        },
        purchaseReport: function (state, payload) {
            state.purchaseReport = payload;
        }
    }
};
