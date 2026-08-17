import InventoryReportComponent from "../../components/admin/inventoryReport/InventoryReportComponent.vue";

export default [
    {
        path: "/admin/inventory-reports",
        component: InventoryReportComponent,
        name: "admin.inventory-reports",
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "inventory-reports",
            breadcrumb: "p_l_report",
        },
    },
];
