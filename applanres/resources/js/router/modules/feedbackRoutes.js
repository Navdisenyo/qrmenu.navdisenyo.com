import FeedbackComponent from "../../components/admin/feedback/FeedbackComponent";
import FeedbackListComponent from "../../components/admin/feedback/FeedbackListComponent";

export default [
    {
        path: "/admin/customer-feedbacks",
        component: FeedbackComponent,
        name: "admin.feedback",
        redirect: { name: "admin.feedback.list" },
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "dashboard",
            breadcrumb: "customer_feedbacks",
        },
        children: [
            {
                path: "list",
                component: FeedbackListComponent,
                name: "admin.feedback.list",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "dashboard",
                    breadcrumb: "",
                },
            },
        ],
    },
]
