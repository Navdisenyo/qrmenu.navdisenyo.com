import WastageReportComponent from "../../components/admin/wastageReport/WastageReportComponent.vue";

export default [
    {
        path: "/admin/wastage-report",
        component: WastageReportComponent,
        name: "admin.wastageReport",
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "wastage-report",
            breadcrumb: "wastage_report",
        },
    }
];
