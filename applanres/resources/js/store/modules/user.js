import axios from 'axios'
import appService from "../../services/appService";


export const user = {
    namespaced: true,
    state: {
        lists: [],
        page: {},
        pagination: [],
    },
    getters: {
        lists: function (state) {
            return state.lists;
        },

        pagination: function (state) {
            return state.pagination
        },
        page: function(state) {
            return state.page;
        },
    },
    actions: {
        lists: function (context, payload) {
            return new Promise((resolve, reject) => {
                const fetchFromDexie = () => {
                    import('../../services/db').then(({ default: db }) => {
                        db.customers.toArray().then(customers => {
                            const mockRes = { data: { data: customers, meta: { total: customers.length } } };
                            if (typeof payload === 'undefined' || typeof payload.vuex === "undefined" || payload.vuex === true) {
                                context.commit('lists', mockRes.data.data);
                                context.commit('page', mockRes.data.meta);
                                context.commit('pagination', mockRes.data);
                            }
                            resolve(mockRes);
                        });
                    });
                };

                if (!navigator.onLine) {
                    fetchFromDexie();
                    return;
                }

                let url = 'admin/users';
                if (payload) {
                    url = url + appService.requestHandler(payload);
                }
                axios.get(url).then((res) => {
                    if(typeof payload === 'undefined' || typeof payload.vuex === "undefined" || payload.vuex === true) {
                        context.commit('lists', res.data.data);
                        context.commit('page', res.data.meta);
                        context.commit('pagination', res.data);
                    }

                    resolve(res);
                }).catch((err) => {
                    fetchFromDexie();
                });
            });
        },
    },
    mutations: {
        lists: function (state, payload) {
            state.lists = payload
        },
        pagination: function (state, payload) {
            state.pagination = payload;
        },
        page: function (state, payload) {
            if(typeof payload !== "undefined" && payload !== null) {
                state.page = {
                    from: payload.from,
                    to: payload.to,
                    total: payload.total
                }
            }
        },
    },
}
