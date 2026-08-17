import ExpenseComponent from "../../components/admin/expense/ExpenseComponent.vue";
import ExpenseListComponent from "../../components/admin/expense/ExpenseListComponent.vue";

export default [
    {
        path: "/admin/expenses",
        component: ExpenseComponent,
        name: "admin.expenses",
        redirect: { name: "admin.expenses.list" },
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "expenses",
            breadcrumb: "expenses",
        },
        children: [
            {
                path: "",
                component: ExpenseListComponent,
                name: "admin.expenses.list",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "expenses",
                    breadcrumb: "",
                },
            },
        ],
    },
];
