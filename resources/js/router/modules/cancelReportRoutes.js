import CancelReportComponent from "../../components/admin/cancelReport/CancelReportComponent.vue";

export default [
    {
        path: "/admin/cancel-report",
        component: CancelReportComponent,
        name: "admin.cancelReport",
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "cancel-report",
            breadcrumb: "cancel_report",
        },
    }
];
