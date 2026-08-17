import axios from "axios";

export const onlineSaleReportService = {
    lists: function (page, paginate, search) {
        return axios.get("/admin/online-sale-report", {
            params: {
                page: page,
                paginate: paginate,
                search: search.search,
                branch_id: search.branch_id,
                from_date: search.from_date,
                to_date: search.to_date,
                partner: search.partner,
            },
        });
    },
    export: function (search) {
        return axios.get("/admin/online-sale-report/export", {
            responseType: 'blob',
            params: {
                search: search.search,
                branch_id: search.branch_id,
                from_date: search.from_date,
                to_date: search.to_date,
                partner: search.partner,
            },
        });
    },
    pdf: function (search) {
        return axios.get("/admin/online-sale-report/pdf", {
            responseType: 'blob',
            params: {
                search: search.search,
                branch_id: search.branch_id,
                from_date: search.from_date,
                to_date: search.to_date,
                partner: search.partner,
            },
        });
    },
    overview: function (search) {
        return axios.get("/admin/online-sale-report/overview", {
            params: {
                search: search.search,
                branch_id: search.branch_id,
                from_date: search.from_date,
                to_date: search.to_date,
                partner: search.partner,
            },
        });
    },
    destroy: function (id, reason) {
        return axios.delete(`/admin/online-sale-report/${id}`, {
            data: { reason: reason }
        });
    },
};
