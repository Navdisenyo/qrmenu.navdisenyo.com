<template>
    <LoadingComponent :props="loading" />

    <div class="col-12">
        <div class="db-card">
            <!-- Header Section -->
            <div class="db-card-header border-none flex flex-wrap gap-4 items-center justify-between">
                <div>
                    <h3 class="db-card-title text-2xl font-bold mb-2">{{ $t('menu.table_map') }}</h3>
                    <!-- Status Legend Row -->
                    <div class="flex flex-wrap gap-4 items-center text-sm mt-1">
                        <div class="flex items-center gap-1.5">
                            <span class="inline-block w-3.5 h-3.5 rounded-full bg-emerald-500 shadow-sm shadow-emerald-500/50"></span>
                            <span class="font-medium text-gray-600 dark:text-gray-300">{{ $t('label.available') }}</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="inline-block w-3.5 h-3.5 rounded-full bg-rose-500 shadow-sm shadow-rose-500/50"></span>
                            <span class="font-medium text-gray-600 dark:text-gray-300">{{ $t('label.occupied') }}</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="inline-block w-3.5 h-3.5 rounded-full bg-amber-500 shadow-sm shadow-amber-500/50"></span>
                            <span class="font-medium text-gray-600 dark:text-gray-300">{{ $t('label.cleaning') }}</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="inline-block w-3.5 h-3.5 rounded-full bg-purple-500 shadow-sm shadow-purple-500/50"></span>
                            <span class="font-medium text-gray-600 dark:text-gray-300">{{ $t('label.reserved') }}</span>
                        </div>
                    </div>
                </div>
                <!-- Right Side: Add Table Button -->
                <div class="db-card-filter flex items-center gap-3">
                    <DiningTableCreateComponent :props="createProps" />
                </div>
            </div>

            <!-- Table Grid Section -->
            <div class="p-6">
                <!-- Responsive Grid: Desktop 3, Tablet 2, Mobile 1 -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6" v-if="tables.length > 0">
                    <div v-for="table in tables" :key="table.id" 
                        class="bg-white dark:bg-gray-800 rounded-2xl border transition-all duration-300 px-7 py-5 flex flex-col justify-between min-w-[310px] w-full max-w-[360px] mx-auto sm:mx-0"
                        :class="cardBorderClass(table.status)">
                        
                        <!-- Card Header & Status Banner -->
                        <div class="flex justify-between items-center mb-3">
                            <h4 class="font-serif font-bold text-2xl text-gray-900 dark:text-white">
                                {{ table.name }}
                            </h4>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold lowercase tracking-wider animate-fade-in"
                                :class="statusBadgeClass(table.status)">
                                {{ $t('label.' + table.status).toLowerCase() }}
                            </span>
                        </div>

                        <!-- Card Body Details -->
                        <div class="flex-1 flex flex-col gap-1.5 mb-4 justify-center">
                            <div class="flex items-center gap-1 text-gray-500 dark:text-gray-400 text-sm">
                                <i class="fa-solid fa-user-group text-xs text-gray-400"></i>
                                <span>{{ table.capacity }} seats</span>
                            </div>
                            <div class="text-sm font-mono mt-1 text-gray-600 dark:text-gray-300">
                                <span v-if="table.status === 'occupied' && table.active_order_serial_no">
                                    #{{ table.active_order_serial_no }}
                                </span>
                                <span v-else class="text-gray-400 dark:text-gray-500 font-sans text-xs">
                                    No active order
                                </span>
                            </div>
                        </div>

                        <!-- Card Actions Footer -->
                        <div class="flex items-center justify-between gap-2 w-full pt-3 border-t border-gray-100 dark:border-gray-700">
                            <!-- Left Group (Action Buttons) -->
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <!-- Occupied actions -->
                                <template v-if="table.status === 'occupied'">
                                    <button @click.prevent="updateStatus(table.id, 'available')"
                                        class="card-icon-btn btn-clean-table"
                                        title="Clear Table">
                                        <i class="fa-solid fa-broom text-xs"></i>
                                    </button>
                                    <router-link :to="{ name: 'admin.pos', query: { table_id: table.id } }"
                                        class="card-icon-btn btn-menu-table"
                                        title="Menu">
                                        <i class="fa-solid fa-utensils text-xs"></i>
                                    </router-link>
                                    <router-link v-if="table.active_order_id"
                                        :to="{ name: 'admin.table.order.show', params: { id: table.active_order_id } }"
                                        class="card-icon-btn btn-show-order"
                                        title="Show Order">
                                        <i class="fa-solid fa-receipt text-xs"></i>
                                    </router-link>
                                </template>

                                <!-- Available actions -->
                                <template v-if="table.status === 'available'">
                                    <button @click.prevent="bookTable(table.id)"
                                        class="card-action-btn bg-emerald-500 text-white hover:bg-emerald-600 shadow-sm shadow-emerald-500/25">
                                        <i class="fa-solid fa-bookmark text-[10px]"></i>
                                        Book Table
                                    </button>
                                </template>

                                <!-- Reserved actions -->
                                <template v-if="table.status === 'reserved'">
                                    <button @click.prevent="bookTable(table.id)"
                                        class="card-action-btn bg-[#c05a3b] text-white hover:bg-[#a04a2b] shadow-sm shadow-orange-600/25">
                                        <i class="fa-solid fa-lock text-[10px]"></i>
                                        Open
                                    </button>
                                </template>

                                <!-- Cleaning actions -->
                                <template v-if="table.status === 'cleaning'">
                                    <button @click.prevent="updateStatus(table.id, 'available')"
                                        class="card-action-btn bg-emerald-500 text-white hover:bg-emerald-600 shadow-sm shadow-emerald-500/25">
                                        <i class="fa-solid fa-circle-check text-[10px]"></i>
                                        Mark Available
                                    </button>
                                </template>
                            </div>

                            <!-- Right Group (Admin Buttons) -->
                            <div class="flex items-center gap-1">
                                <router-link v-if="permissionChecker('dining_tables_show')"
                                    :to="{ name: 'admin.diningTable.show', params: { id: table.id } }"
                                    class="card-icon-btn btn-view-qr"
                                    title="Show QR">
                                    <i class="fa-solid fa-eye text-xs"></i>
                                </router-link>
                                <button v-if="permissionChecker('dining_tables_edit')"
                                    @click.prevent="edit(table)"
                                    data-drawer="#sidebar"
                                    class="card-icon-btn btn-edit-table"
                                    title="Edit">
                                    <i class="fa-solid fa-pen-to-square text-xs"></i>
                                </button>
                                <button v-if="permissionChecker('dining_tables_delete') && demoChecker(table.id)"
                                    @click.prevent="destroy(table.id)"
                                    class="card-icon-btn btn-delete-table"
                                    title="Delete">
                                    <i class="fa-solid fa-trash text-xs"></i>
                                </button>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="text-center py-12">
                    <div class="max-w-[280px] mx-auto mb-4">
                        <img class="w-full" :src="ENV.API_URL + '/images/default/not-found.png'" alt="Not Found">
                    </div>
                    <span class="block text-gray-500 dark:text-gray-400 text-lg font-medium">{{ $t('message.no_data_available') }}</span>
                </div>
            </div>

        </div>
    </div>
</template>

<script>
import LoadingComponent from "../components/LoadingComponent";
import DiningTableCreateComponent from "../diningTable/DiningTableCreateComponent";
import statusEnum from "../../../enums/modules/statusEnum";
import alertService from "../../../services/alertService";
import appService from "../../../services/appService";
import ENV from "../../../config/env";
import axios from "axios";

export default {
    name: "TableMapComponent",
    components: {
        LoadingComponent,
        DiningTableCreateComponent
    },
    data() {
        return {
            loading: {
                isActive: false
            },
            branch_id: null,
            tables: [],
            activeDropdown: null,
            createProps: {
                form: {
                    branch_id: null,
                    name: "",
                    size: "",
                    status: statusEnum.ACTIVE,
                },
                search: {
                    paginate: 1,
                    page: 1,
                    per_page: 10,
                    order_column: 'id',
                    order_type: 'desc',
                    name: "",
                    size: "",
                    status: null,
                }
            },
            demo: ENV.DEMO,
            ENV: ENV
        }
    },
    computed: {
        diningTablesStore() {
            return this.$store.getters['diningTable/lists'];
        }
    },
    watch: {
        diningTablesStore: {
            handler() {
                // When new tables are saved via the create drawer, reload the map data.
                this.fetchTableMapData();
            },
            deep: true
        }
    },
    mounted() {
        this.fetchBranchAndData();
        
        // Hide dropdown on click outside
        document.addEventListener('click', this.closeDropdowns);
    },
    unmounted() {
        document.removeEventListener('click', this.closeDropdowns);
        if (this.branch_id && window.Echo) {
            window.Echo.leave(`branch.${this.branch_id}`);
        }
    },
    methods: {
        fetchBranchAndData() {
            this.loading.isActive = true;
            this.$store.dispatch("defaultAccess/show").then((res) => {
                this.branch_id = res.data.data.branch_id;
                this.createProps.form.branch_id = this.branch_id;
                this.fetchTableMapData();
                this.setupEchoListener();
            }).catch((err) => {
                this.loading.isActive = false;
            });
        },
        fetchTableMapData() {
            axios.get('/table-map').then((res) => {
                this.tables = res.data;
                this.loading.isActive = false;
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err.response?.data?.message || 'Failed to load table map data');
            });
        },
        setupEchoListener() {
            if (window.Echo && this.branch_id) {
                window.Echo.channel(`branch.${this.branch_id}`)
                    .listen('.table-order-updated', (e) => {
                        this.fetchTableMapData();
                    });
            }
        },
        updateStatus(tableId, status) {
            this.loading.isActive = true;
            this.activeDropdown = null;
            axios.post('/table/update', {
                table_id: tableId,
                status: status
            }).then((res) => {
                alertService.success(res.data.message);
                this.fetchTableMapData();
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err.response?.data?.message || 'Failed to update table status');
            });
        },
        bookTable(tableId) {
            this.loading.isActive = true;
            this.activeDropdown = null;
            axios.post('/table/update', {
                table_id: tableId,
                status: 'occupied'
            }).then((res) => {
                alertService.success(res.data.message);
                this.fetchTableMapData();
                this.$router.push({ name: 'admin.pos', query: { table_id: tableId } });
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err.response?.data?.message || 'Failed to update table status');
            });
        },
        permissionChecker(e) {
            return appService.permissionChecker(e);
        },
        demoChecker: function (tableId) {
            return ((this.demo === 'true' || this.demo === 'TRUE' || this.demo === '1' || this.demo === 1) && tableId !== 1 && tableId !== 2)
                || this.demo === 'false' || this.demo === 'FALSE' || this.demo === "";
        },
        edit: function (diningTable) {
            appService.sideDrawerShow();
            this.loading.isActive = true;
            this.$store.dispatch('diningTable/edit', diningTable.id);
            this.$store.dispatch('diningTable/show', diningTable.id).then((res) => {
                const tableData = res.data.data;
                this.createProps.form = {
                    branch_id: tableData.branch_id,
                    name: tableData.name,
                    size: tableData.size,
                    status: tableData.status,
                };
                this.loading.isActive = false;
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err.response?.data?.message || 'Failed to load table details');
            });
        },
        destroy: function (id) {
            appService.destroyConfirmation().then((res) => {
                try {
                    this.loading.isActive = true;
                    this.$store.dispatch('diningTable/destroy', { id: id, search: this.createProps.search }).then((res) => {
                        this.loading.isActive = false;
                        alertService.successFlip(null, this.$t('menu.dining_tables'));
                        this.fetchTableMapData();
                    }).catch((err) => {
                        this.loading.isActive = false;
                        alertService.error(err.response.data.message);
                    })
                } catch (err) {
                    this.loading.isActive = false;
                    alertService.error(err.response.data.message);
                }
            }).catch((err) => {
                this.loading.isActive = false;
            })
        },
        toggleDropdown(tableId) {
            if (this.activeDropdown === tableId) {
                this.activeDropdown = null;
            } else {
                this.activeDropdown = tableId;
            }
        },
        closeDropdowns(e) {
            if (!e.target.closest('.relative')) {
                this.activeDropdown = null;
            }
        },
        cardBorderClass(status) {
            switch(status) {
                case 'available': return 'border-available shadow-emerald-500/50';
                case 'occupied': return 'border-occupied shadow-rose-500/50';
                case 'cleaning': return 'border-cleaning shadow-amber-500/50';
                case 'reserved': return 'border-reserved shadow-purple-500/50';
                default: return 'border-gray-100';
            }
        },
        statusBadgeClass(status) {
            switch(status) {
                case 'available': return 'badge-available';
                case 'occupied': return 'badge-occupied';
                case 'cleaning': return 'badge-cleaning';
                case 'reserved': return 'badge-reserved';
                default: return 'bg-gray-100 text-gray-700';
            }
        },
        statusTextClass(status) {
            switch(status) {
                case 'available': return 'text-emerald-500';
                case 'occupied': return 'text-rose-500';
                case 'cleaning': return 'text-amber-500';
                case 'reserved': return 'text-purple-500';
                default: return 'text-gray-500';
            }
        }
    }
}
</script>

<style scoped>
.animate-fade-in {
    animation: fadeIn 0.15s ease-out forwards;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(5px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Scoped custom borders matching visual design */
.border-available {
    border: 1.5px solid #e5e7eb !important;
}
.border-available:hover {
    border-color: #10b981 !important;
}
.border-occupied {
    border: 1.5px solid #fca5a5 !important;
}
.border-occupied:hover {
    border-color: #ef4444 !important;
}
.border-reserved {
    border: 1.5px solid #d8b4fe !important;
}
.border-reserved:hover {
    border-color: #8b5cf6 !important;
}
.border-cleaning {
    border: 1.5px solid #fed7aa !important;
}
.border-cleaning:hover {
    border-color: #f97316 !important;
}

/* Scoped custom badges matching visual design */
.badge-available {
    background-color: #def7ec !important;
    color: #03543f !important;
    border: 1px solid #bdf5db !important;
}
.badge-occupied {
    background-color: #fde8e8 !important;
    color: #9b1c1c !important;
    border: 1px solid #fbd5d5 !important;
}
.badge-reserved {
    background-color: #f3e8ff !important;
    color: #6b21a8 !important;
    border: 1px solid #e9d5ff !important;
}
.badge-cleaning {
    background-color: #fff7ed !important;
    color: #c2410c !important;
    border: 1px solid #ffedd5 !important;
}

/* Scoped button styles */
.card-action-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    height: 32px;
    padding: 0 10px;
    font-size: 11px;
    font-weight: 600;
    border-radius: 8px;
    white-space: nowrap;
    transition: all 0.2s;
    cursor: pointer;
}

.card-icon-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border-radius: 8px;
    transition: all 0.2s;
    cursor: pointer;
}

.btn-show-order {
    background-color: #f1f5f9 !important;
    border: 1px solid #cbd5e1 !important;
    color: #475569 !important;
}
.btn-show-order:hover {
    background-color: #475569 !important;
    color: #ffffff !important;
    border-color: #475569 !important;
}

.btn-clean-table {
    background-color: #fff7ed !important;
    border: 1px solid #ffedd5 !important;
    color: #c2410c !important;
}
.btn-clean-table:hover {
    background-color: #c2410c !important;
    color: #ffffff !important;
    border-color: #c2410c !important;
}

.btn-menu-table {
    background-color: #eff6ff !important;
    border: 1px solid #dbeafe !important;
    color: #1772ff !important;
}
.btn-menu-table:hover {
    background-color: #1772ff !important;
    color: #ffffff !important;
    border-color: #1772ff !important;
}

.btn-view-qr {
    background-color: #eff6ff !important;
    border: 1px solid #dbeafe !important;
    color: #2563eb !important;
}
.btn-view-qr:hover {
    background-color: #2563eb !important;
    color: #ffffff !important;
    border-color: #2563eb !important;
}

.btn-edit-table {
    background-color: #ecfdf5 !important;
    border: 1px solid #d1fae5 !important;
    color: #059669 !important;
}
.btn-edit-table:hover {
    background-color: #059669 !important;
    color: #ffffff !important;
    border-color: #059669 !important;
}

.btn-delete-table {
    background-color: #fdf2f8 !important;
    border: 1px solid #fce7f3 !important;
    color: #db2777 !important;
}
.btn-delete-table:hover {
    background-color: #db2777 !important;
    color: #ffffff !important;
    border-color: #db2777 !important;
}

/* Status colors and dot indicators */
.bg-emerald-500 { background-color: #10b981 !important; }
.bg-rose-500 { background-color: #f43f5e !important; }
.bg-amber-500 { background-color: #f59e0b !important; }
.bg-purple-500 { background-color: #a855f7 !important; }
.bg-primary { background-color: #1772ff !important; }
.hover\:bg-primary\/90:hover { background-color: rgba(23, 114, 255, 0.9) !important; }
.bg-gray-600 { background-color: #4b5563 !important; }
.hover\:bg-gray-700:hover { background-color: #374151 !important; }

/* Shadows */
.shadow-emerald-500\/50 { box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.2), 0 2px 4px -2px rgba(16, 185, 129, 0.2) !important; }
.shadow-rose-500\/50 { box-shadow: 0 4px 6px -1px rgba(244, 63, 94, 0.2), 0 2px 4px -2px rgba(244, 63, 94, 0.2) !important; }
.shadow-amber-500\/50 { box-shadow: 0 4px 6px -1px rgba(245, 158, 11, 0.2), 0 2px 4px -2px rgba(245, 158, 11, 0.2) !important; }
.shadow-purple-500\/50 { box-shadow: 0 4px 6px -1px rgba(168, 85, 247, 0.2), 0 2px 4px -2px rgba(168, 85, 247, 0.2) !important; }
.shadow-primary\/25 { box-shadow: 0 4px 6px -1px rgba(23, 114, 255, 0.25), 0 2px 4px -2px rgba(23, 114, 255, 0.25) !important; }
.shadow-gray-500\/25 { box-shadow: 0 4px 6px -1px rgba(75, 85, 99, 0.25), 0 2px 4px -2px rgba(75, 85, 99, 0.25) !important; }

/* Dimensions */
.w-3\.5 { width: 0.875rem !important; }
.h-3\.5 { height: 0.875rem !important; }
.w-2\.5 { width: 0.625rem !important; }
.h-2\.5 { height: 0.625rem !important; }
.rounded-full { border-radius: 9999px !important; }
.inline-block { display: inline-block !important; }
</style>
