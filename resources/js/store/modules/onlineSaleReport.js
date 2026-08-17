import { onlineSaleReportService } from "../../services/onlineSaleReportService";

const state = {
    lists: [],
    paginate: 1,
    page: 1,
    pagination: {},
    overview: {
        zomato: 0,
        swiggy: 0,
        total: 0
    }
};

const getters = {
    lists: function (state) {
        return state.lists;
    },
    pagination: function (state) {
        return state.pagination;
    },
    page: function (state) {
        return state.page;
    },
    overview: function (state) {
        return state.overview;
    }
};

const actions = {
    lists: function (context, payload) {
        return new Promise((resolve, reject) => {
            let page = 1;
            if (payload.page) {
                page = payload.page;
                context.commit('page', payload.page);
            }
            onlineSaleReportService.lists(page, state.paginate, payload).then((res) => {
                context.commit('lists', res.data.data);
                context.commit('pagination', res.data.meta);
                resolve(res);
            }).catch((err) => {
                reject(err);
            });
        });
    },
    overview: function (context, payload) {
        return new Promise((resolve, reject) => {
            onlineSaleReportService.overview(payload).then((res) => {
                context.commit('overview', res.data.data);
                resolve(res);
            }).catch((err) => {
                reject(err);
            });
        });
    },
    destroy: function (context, payload) {
        return new Promise((resolve, reject) => {
            onlineSaleReportService.destroy(payload.id, payload.reason).then((res) => {
                resolve(res);
            }).catch((err) => {
                reject(err);
            });
        });
    },
    export: function (context, payload) {
        return new Promise((resolve, reject) => {
            onlineSaleReportService.export(payload).then((res) => {
                resolve(res);
            }).catch((err) => {
                reject(err);
            });
        });
    },
    pdf: function (context, payload) {
        return new Promise((resolve, reject) => {
            onlineSaleReportService.pdf(payload).then((res) => {
                resolve(res);
            }).catch((err) => {
                reject(err);
            });
        });
    },
};

const mutations = {
    lists: function (state, payload) {
        state.lists = payload;
    },
    pagination: function (state, payload) {
        state.pagination = payload;
    },
    page: function (state, payload) {
        state.page = payload;
    },
    overview: function (state, payload) {
        state.overview = payload;
    }
};

export default {
    namespaced: true,
    state,
    getters,
    actions,
    mutations
};
