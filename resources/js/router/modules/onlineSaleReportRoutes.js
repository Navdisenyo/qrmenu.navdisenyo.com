import OnlineSaleReportComponent from "../../components/admin/onlineSaleReport/OnlineSaleReportComponent.vue";

export default [
    {
        path: '/admin/online-sale-report',
        component: OnlineSaleReportComponent,
        name: 'admin.onlineSaleReport',
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: 'online-sale-report',
            breadcrumb: 'online_sale_report'
        }
    }
];
