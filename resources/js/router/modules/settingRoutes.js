const SettingsComponent = () => import("../../components/admin/settings/SettingsComponent");
const CompanyComponent = () => import("../../components/admin/settings/Company/CompanyComponent");
const SiteComponent = () => import("../../components/admin/settings/Site/SiteComponent");
const ItemCategoryListComponent = () => import("../../components/admin/settings/ItemCategory/ItemCateogryListComponent");
const ItemCategoryComponent = () => import("../../components/admin/settings/ItemCategory/ItemCategoryComponent");
const ItemCategoryShowComponent = () => import("../../components/admin/settings/ItemCategory/ItemCategoryShowComponent");
const ItemAttributeComponent = () => import("../../components/admin/settings/ItemAttribute/ItemAttributeComponent");
const ItemAttributeListComponent = () => import("../../components/admin/settings/ItemAttribute/ItemAttributeListComponent");
const BranchComponent = () => import("../../components/admin/settings/Branch/BranchComponent");
const BranchListComponent = () => import("../../components/admin/settings/Branch/BranchListComponent");
const BranchShowComponent = () => import("../../components/admin/settings/Branch/BranchShowComponent");
const TaxComponent = () => import("../../components/admin/settings/Tax/TaxComponent");
const TaxListComponent = () => import("../../components/admin/settings/Tax/TaxListComponent");
const CurrencyComponent = () => import("../../components/admin/settings/Currency/CurrencyComponent");
const CurrencyListComponent = () => import("../../components/admin/settings/Currency/CurrencyListComponent");
const MailComponent = () => import("../../components/admin/settings/Mail/MailComponent");
const PageComponent = () => import("../../components/admin/settings/Page/PageComponent");
const PageListComponent = () => import("../../components/admin/settings/Page/PageListComponent");
const PageShowComponent = () => import("../../components/admin/settings/Page/PageShowComponent");
const OtpComponent = () => import("../../components/admin/settings/Otp/OtpComponent");
const LicenseComponent = () => import("../../components/admin/settings/License/LicenseComponent");
const AnalyticComponent = () => import("../../components/admin/settings/analytics/AnalyticComponent");
const AnalyticListComponent = () => import("../../components/admin/settings/analytics/AnalyticListComponent");
const AnalyticShowComponent = () => import("../../components/admin/settings/analytics/AnalyticShowComponent");
const RoleComponent = () => import("../../components/admin/settings/Role/RoleComponent");
const RoleListComponent = () => import("../../components/admin/settings/Role/RoleListComponent");
const RoleShowComponent = () => import("../../components/admin/settings/Role/RoleShowComponent");
const ThemeComponent = () => import("../../components/admin/settings/Theme/ThemeComponent");
const LanguageComponent = () => import("../../components/admin/settings/Language/LanguageComponent");
const LanguageListComponent = () => import("../../components/admin/settings/Language/LanguageListComponent");
const LanguageShowComponent = () => import("../../components/admin/settings/Language/LanguageShowComponent");
const PaymentGatewayComponent = () => import("../../components/admin/settings/PaymentGateway/PaymentGatewayComponent");
const SmsGatewayComponent = () => import("../../components/admin/settings/SmsGateway/SmsGatewayComponent");
const NotificationAlertComponent = () => import("../../components/admin/settings/NotificationAlert/NotificationAlertComponent");
const NotificationComponent = () => import("../../components/admin/settings/Notification/NotificationComponent");
const BranchPrinterComponent = () => import("../../components/admin/settings/BranchPrinter/BranchPrinterComponent");
const PrintDashboardComponent = () => import("../../components/admin/settings/PrintDashboard/PrintDashboardComponent");

export default [
    {
        path: "/admin/settings",
        component: SettingsComponent,
        name: "admin.settings",
        redirect: { name: "admin.settings.company" },
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "settings",
            breadcrumb: "settings",
        },
        children: [
            {
                path: "company",
                component: CompanyComponent,
                name: "admin.settings.company",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "settings",
                    breadcrumb: "company",
                },
            },
            {
                path: "site",
                component: SiteComponent,
                name: "admin.settings.site",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "settings",
                    breadcrumb: "site",
                },
            },
            {
                path: "branches",
                component: BranchComponent,
                name: "admin.settings.branch",
                redirect: { name: "admin.settings.branch.list" },
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "settings",
                    breadcrumb: "branches",
                },
                children: [
                    {
                        path: "list",
                        component: BranchListComponent,
                        name: "admin.settings.branch.list",
                        meta: {
                            isFrontend: false,
                            auth: true,
                            permissionUrl: "settings",
                            breadcrumb: "",
                        },
                    },
                    {
                        path: "show/:id",
                        component: BranchShowComponent,
                        name: "admin.settings.branch.show",
                        meta: {
                            isFrontend: false,
                            auth: true,
                            permissionUrl: "settings",
                            breadcrumb: "view",
                        },
                    },
                ],
            },
            {
                path: "mail",
                component: MailComponent,
                name: "admin.settings.mail",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "settings",
                    breadcrumb: "mail",
                },
            },
            {
                path: "otp",
                component: OtpComponent,
                name: "admin.settings.otp",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "settings",
                    breadcrumb: "otp",
                },
            },
            {
                path: "analytics",
                component: AnalyticComponent,
                name: "admin.settings.analytic",
                redirect: { name: "admin.settings.analytic.list" },
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "settings",
                    breadcrumb: "analytics",
                },
                children: [
                    {

                        path: "list",
                        component: AnalyticListComponent,
                        name: "admin.settings.analytic.list",
                        meta: {
                            isFrontend: false,
                            auth: true,
                            permissionUrl: "settings",
                            breadcrumb: "",
                        },
                    },
                    {
                        path: "show/:id",
                        component: AnalyticShowComponent,
                        name: "admin.settings.analytic.show",
                        meta: {
                            isFrontend: false,
                            auth: true,
                            permissionUrl: "settings",
                            breadcrumb: "view",
                        },
                    },
                ]
            },
            {
                path: "theme",
                component: ThemeComponent,
                name: "admin.settings.theme",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "settings",
                    breadcrumb: "theme",
                },
            },
            {
                path: "currencies",
                component: CurrencyComponent,
                name: "admin.settings.currency",
                redirect: { name: "admin.settings.currency.list" },
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "settings",
                    breadcrumb: "currencies",
                },
                children: [
                    {
                        path: "list",
                        component: CurrencyListComponent,
                        name: "admin.settings.currency.list",
                        meta: {
                            isFrontend: false,
                            auth: true,
                            permissionUrl: "settings",
                            breadcrumb: "",
                        },
                    },
                ],
            },

            {
                path: "item-attributes",
                component: ItemAttributeComponent,
                name: "admin.settings.itemAttribute",
                redirect: { name: "admin.settings.itemAttribute.list" },
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "settings",
                    breadcrumb: "item_attributes",
                },
                children: [
                    {
                        path: "list",
                        component: ItemAttributeListComponent,
                        name: "admin.settings.itemAttribute.list",
                        meta: {
                            isFrontend: false,
                            auth: true,
                            permissionUrl: "settings",
                            breadcrumb: "",
                        },
                    },
                ],
            },
            {
                path: "taxes",
                component: TaxComponent,
                name: "admin.settings.tax",
                redirect: { name: "admin.settings.tax.list" },
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "settings",
                    breadcrumb: "taxes",
                },
                children: [
                    {
                        path: "list",
                        component: TaxListComponent,
                        name: "admin.settings.tax.list",
                        meta: {
                            isFrontend: false,
                            auth: true,
                            permissionUrl: "settings",
                            breadcrumb: "",
                        },
                    },
                ],
            },
            {
                path: "pages",
                component: PageComponent,
                name: "admin.settings.page",
                redirect: { name: "admin.settings.page.list" },
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "settings",
                    breadcrumb: "pages",
                },
                children: [
                    {
                        path: "list",
                        component: PageListComponent,
                        name: "admin.settings.page.list",
                        meta: {
                            isFrontend: false,
                            auth: true,
                            permissionUrl: "settings",
                            breadcrumb: "",
                        },
                    },
                    {
                        path: "show/:id",
                        component: PageShowComponent,
                        name: "admin.settings.page.show",
                        meta: {
                            isFrontend: false,
                            auth: true,
                            permissionUrl: "settings",
                            breadcrumb: "view",
                        },
                    },
                ],
            },
            {
                path: "role",
                component: RoleComponent,
                name: "admin.settings.role",
                redirect: { name: "admin.settings.role.list" },
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "settings",
                    breadcrumb: "role_permissions",
                },
                children: [
                    {
                        path: "list",
                        component: RoleListComponent,
                        name: "admin.settings.role.list",
                        meta: {
                            isFrontend: false,
                            auth: true,
                            permissionUrl: "settings",
                            breadcrumb: "",
                        },
                    },
                    {
                        path: "show/:id",
                        component: RoleShowComponent,
                        name: "admin.settings.role.show",
                        meta: {
                            isFrontend: false,
                            auth: true,
                            permissionUrl: "settings",
                            breadcrumb: "view",
                        },
                    },
                ],
            },
            {
                path: "languages",
                component: LanguageComponent,
                name: "admin.settings.language",
                redirect: { name: "admin.settings.language.list" },
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "settings",
                    breadcrumb: "languages",
                },
                children: [
                    {
                        path: "list",
                        component: LanguageListComponent,
                        name: "admin.settings.language.list",
                        meta: {
                            isFrontend: false,
                            auth: true,
                            permissionUrl: "settings",
                            breadcrumb: "",
                        },
                    },
                    {
                        path: "show/:id",
                        component: LanguageShowComponent,
                        name: "admin.settings.language.show",
                        meta: {
                            isFrontend: false,
                            auth: true,
                            permissionUrl: "settings",
                            breadcrumb: "view",
                        },
                    },
                ],
            },
            {
                path: "sms-gateway",
                component: SmsGatewayComponent,
                name: "admin.settings.smsGateway",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "settings",
                    breadcrumb: "sms_gateway",
                },
            },
            {
                path: "payment-gateway",
                component: PaymentGatewayComponent,
                name: "admin.settings.paymentGateway",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "payment-gateways",
                    breadcrumb: "payment_gateway",
                },
            },
            {
                path: "license",
                component: LicenseComponent,
                name: "admin.settings.license",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "settings",
                    breadcrumb: "license",
                }
            },
            {
                path: "notification-alert",
                component: NotificationAlertComponent,
                name: "admin.settings.notificationAlert",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "settings",
                    breadcrumb: "notification_alert",
                }
            },
            {
                path: "notification",
                component: NotificationComponent,
                name: "admin.settings.notification",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "settings",
                    breadcrumb: "notification",
                },
            },
            {
                path: "branch-printers",
                component: BranchPrinterComponent,
                name: "admin.settings.branchPrinter",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "settings",
                    breadcrumb: "branch_printers",
                },
            },
            {
                path: "print-dashboard",
                component: PrintDashboardComponent,
                name: "admin.settings.printDashboard",
                meta: {
                    isFrontend: false,
                    auth: true,
                    permissionUrl: "settings",
                    breadcrumb: "print_dashboard",
                },
            },
        ],
    },
];
