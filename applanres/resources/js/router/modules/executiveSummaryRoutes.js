import ExecutiveSalesSummaryComponent from "../../components/admin/executiveSummary/ExecutiveSalesSummaryComponent";

export default [
    {
        path: "/admin/executive-summary",
        component: ExecutiveSalesSummaryComponent,
        name: "admin.executive-summary",
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "executive-summary",
            breadcrumb: "executive_sales_summary",
        }
    }
];
