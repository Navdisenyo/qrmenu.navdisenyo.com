import InventoryComponent from "../../components/admin/inventory/InventoryComponent.vue";
import InventoryListComponent from "../../components/admin/inventory/InventoryListComponent.vue";

export default [
    {
        path: "/admin/inventory",
        component: InventoryComponent,
        name: "admin.inventory",
        redirect: { name: "admin.inventory.list" },
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "inventory",
            breadcrumb: "inventory",
        },
        children: [
            {
                path: "",
                component: InventoryListComponent,
                name: "admin.inventory.list",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "inventory",
                    breadcrumb: "",
                },
            },
        ],
    },
];

