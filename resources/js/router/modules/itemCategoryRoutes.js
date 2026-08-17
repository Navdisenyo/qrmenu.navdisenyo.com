import ItemCategoryListComponent from "../../components/admin/settings/ItemCategory/ItemCateogryListComponent";
import ItemCategoryComponent from "../../components/admin/settings/ItemCategory/ItemCategoryComponent";
import ItemCategoryShowComponent from "../../components/admin/settings/ItemCategory/ItemCategoryShowComponent";

export default [
    {
        path: "/admin/settings/item-categories",
        component: ItemCategoryComponent,
        name: "admin.settings.itemCategory",
        redirect: { name: "admin.settings.itemCategory.list" },
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "item_categories",
            breadcrumb: "item_categories",
        },
        children: [
            {
                path: "list",
                component: ItemCategoryListComponent,
                name: "admin.settings.itemCategory.list",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "item_categories",
                    breadcrumb: "",
                },
            },
            {
                path: "show/:id",
                component: ItemCategoryShowComponent,
                name: "admin.settings.itemCategory.show",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "item_categories",
                    breadcrumb: "view",
                },
            },
        ],
    }
];
