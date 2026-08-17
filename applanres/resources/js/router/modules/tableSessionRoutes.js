export default [
    {
        path: '/admin/table-sessions',
        component: () => import("../../components/admin/tableSessions/TableSessionListComponent.vue"),
        name: 'admin.tableSession.list',
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: 'table-orders',
            breadcrumb: 'table_sessions'
        }
    },
    {
        path: '/admin/table-sessions/show/:id',
        component: () => import("../../components/admin/tableSessions/TableSessionShowComponent.vue"),
        name: 'admin.tableSession.show',
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: 'table-orders',
            breadcrumb: 'table_sessions'
        }
    }
]
