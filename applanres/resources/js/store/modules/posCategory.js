import axios from 'axios'
import appService from "../../services/appService";


export const posCategory = {
    namespaced: true,
    state: {
        lists: [],
        page: {},
        pagination: [],
        temp: {
            temp_id: null,
            isEditing: false,
        },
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
        temp: function (state) {
            return state.temp;
        }
    },
    actions: {
        lists: function (context, payload) {
            return new Promise((resolve, reject) => {
                const fetchFromDexie = () => {
                    import('../../services/db').then(({ default: db }) => {
                        db.categories.toArray().then(categories => {
                            const mockRes = { data: { data: categories, meta: { total: categories.length } } };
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
                
                let url = 'admin/pos-category';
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
        reset: function (context) {
            context.commit('reset');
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
        reset: function(state) {
            state.temp.temp_id = null;
            state.temp.isEditing = false;
        }
    },
}
