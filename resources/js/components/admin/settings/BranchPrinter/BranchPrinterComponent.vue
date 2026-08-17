<template>
    <LoadingComponent :props="loading" />

    <div class="db-card db-tab-div active">
        <div class="db-card-header border-b pb-4 flex items-center justify-between">
            <div>
                <h3 class="db-card-title text-lg font-bold">{{ $t('menu.print_settings') || 'Branch Printer Settings' }}</h3>
                <p class="text-xs text-gray-500 mt-1">Configure physical thermal printers for invoices, kitchen order tickets (KOT), and bar orders.</p>
            </div>
            <button 
                v-if="!showForm" 
                @click="openAddForm" 
                class="db-btn text-white bg-primary flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm transition-all hover:opacity-90"
            >
                <i class="lab lab-add-circle"></i>
                <span>Add Printer</span>
            </button>
        </div>

        <div class="db-card-body p-6">
            <!-- Branch Selection (always visible) -->
            <div class="form-row mb-6">
                <div class="form-col-12 sm:form-col-6">
                    <label class="db-field-title required">{{ $t('label.branch') || 'Select Branch' }}</label>
                    <select v-model="selectedBranchId" @change="loadBranchPrinters" class="db-field-control">
                        <option v-for="branch in branches" :key="branch.id" :value="branch.id">
                            {{ branch.name }}
                        </option>
                    </select>
                </div>
            </div>

            <!-- Add/Edit Form -->
            <div v-if="showForm" class="mb-8 p-6 rounded-xl bg-gray-55 border border-gray-200 transition-all duration-300">
                <h4 class="text-sm font-bold text-heading mb-4 border-b pb-2">
                    {{ editingId ? 'Edit Branch Printer' : 'Add New Branch Printer' }}
                </h4>
                <form @submit.prevent="savePrinter">
                    <div class="form-row">
                        <!-- Printer Display Name -->
                        <div class="form-col-12 sm:form-col-6 mb-4">
                            <label class="db-field-title required">Printer Display Name</label>
                            <input 
                                type="text" 
                                v-model="form.printer_name" 
                                class="db-field-control" 
                                placeholder="e.g. Bill Printer, Kitchen KOT Printer"
                                required
                            />
                            <small class="db-field-alert" v-if="errors.printer_name">{{ errors.printer_name[0] }}</small>
                        </div>

                        <!-- Printer Role -->
                        <div class="form-col-12 sm:form-col-6 mb-4">
                            <label class="db-field-title required">Printer Role / Target</label>
                            <select v-model="form.printer_role" class="db-field-control" required>
                                <option value="invoice">Invoice Printer (Customer Bills)</option>
                                <option value="kot">Kitchen / KOT Printer (Order Tickets)</option>
                                <option value="bar">Bar Printer (Drinks/Beverages)</option>
                            </select>
                            <small class="db-field-alert" v-if="errors.printer_role">{{ errors.printer_role[0] }}</small>
                        </div>

                        <!-- Printer Connection Type -->
                        <div class="form-col-12 sm:form-col-6 mb-4">
                            <label class="db-field-title required">Connection Type</label>
                            <select v-model="form.printer_type" class="db-field-control" required>
                                <option value="usb">USB / Local Spooler</option>
                                <option value="lan">LAN (Network Ethernet)</option>
                                <option value="wifi">Wi-Fi (Wireless Network)</option>
                            </select>
                            <small class="db-field-alert" v-if="errors.printer_type">{{ errors.printer_type[0] }}</small>
                        </div>

                        <!-- Paper Width -->
                        <div class="form-col-12 sm:form-col-6 mb-4">
                            <label class="db-field-title required">Paper Width</label>
                            <select v-model="form.paper_width" class="db-field-control" required>
                                <option value="80mm">80mm (Standard)</option>
                                <option value="58mm">58mm (Narrow)</option>
                            </select>
                            <small class="db-field-alert" v-if="errors.paper_width">{{ errors.paper_width[0] }}</small>
                        </div>

                        <!-- Printer IP Address (LAN/WiFi only) -->
                        <div v-if="form.printer_type === 'lan' || form.printer_type === 'wifi'" class="form-col-12 sm:form-col-6 mb-4">
                            <label class="db-field-title required">Printer IP Address</label>
                            <input 
                                type="text" 
                                v-model="form.printer_ip" 
                                class="db-field-control" 
                                placeholder="e.g. 192.168.1.100"
                                required
                            />
                            <small class="db-field-alert" v-if="errors.printer_ip">{{ errors.printer_ip[0] }}</small>
                        </div>

                        <!-- Printer Port (LAN/WiFi only) -->
                        <div v-if="form.printer_type === 'lan' || form.printer_type === 'wifi'" class="form-col-12 sm:form-col-6 mb-4">
                            <label class="db-field-title required">Printer Port</label>
                            <input 
                                type="number" 
                                v-model="form.printer_port" 
                                class="db-field-control" 
                                placeholder="9100"
                                required
                            />
                            <small class="db-field-alert" v-if="errors.printer_port">{{ errors.printer_port[0] }}</small>
                        </div>

                        <!-- Charset -->
                        <div class="form-col-12 sm:form-col-6 mb-4">
                            <label class="db-field-title">Character Set (Charset)</label>
                            <input 
                                type="text" 
                                v-model="form.charset" 
                                class="db-field-control" 
                                placeholder="PC437_USA"
                            />
                            <small class="db-field-alert" v-if="errors.charset">{{ errors.charset[0] }}</small>
                        </div>

                        <!-- Form Actions -->
                        <div class="form-col-12 mt-4 flex items-center gap-3">
                            <button type="submit" class="db-btn text-white bg-primary px-5 py-2.5 rounded-lg flex items-center gap-1.5 text-sm">
                                <i class="lab lab-save"></i>
                                <span>{{ editingId ? 'Update Printer' : 'Save Printer' }}</span>
                            </button>
                            <button type="button" @click="closeForm" class="db-btn bg-gray-200 text-heading px-5 py-2.5 rounded-lg text-sm hover:bg-gray-300">
                                <span>Cancel</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Configured Printers List -->
            <div v-if="printers.length > 0" class="overflow-x-auto rounded-lg border border-gray-200">
                <table class="db-table w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 text-xs font-bold text-gray-600 uppercase border-b border-gray-200">
                            <th class="p-4">Name</th>
                            <th class="p-4">Role</th>
                            <th class="p-4">Connection</th>
                            <th class="p-4">Target / IP</th>
                            <th class="p-4">Width</th>
                            <th class="p-4 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr 
                            v-for="printer in printers" 
                            :key="printer.id" 
                            class="border-b border-gray-100 hover:bg-gray-55/50 transition-colors"
                        >
                            <td class="p-4 font-semibold text-sm text-heading">{{ printer.printer_name }}</td>
                            <td class="p-4">
                                <span 
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium capitalize"
                                    :class="printer.printer_role === 'invoice' ? 'bg-blue-50 text-blue-800 border border-blue-100' : 'bg-purple-50 text-purple-800 border border-purple-100'"
                                >
                                    {{ printer.printer_role === 'invoice' ? 'Invoice' : printer.printer_role === 'kot' ? 'Kitchen KOT' : 'Bar' }}
                                </span>
                            </td>
                            <td class="p-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium uppercase bg-gray-100 text-gray-800 border border-gray-200">
                                    {{ printer.printer_type }}
                                </span>
                            </td>
                            <td class="p-4 text-sm font-mono text-gray-700">
                                <span v-if="printer.printer_type === 'usb'">Local OS Spooler</span>
                                <span v-else>{{ printer.printer_ip }}:{{ printer.printer_port }}</span>
                            </td>
                            <td class="p-4 text-sm text-gray-600">{{ printer.paper_width }}</td>
                            <td class="p-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <button 
                                        @click="editPrinter(printer)" 
                                        class="p-2 text-blue-600 hover:bg-blue-50 rounded transition-colors"
                                        title="Edit Printer"
                                    >
                                        <i class="lab lab-edit text-lg"></i>
                                    </button>
                                    <button 
                                        @click="deletePrinter(printer.id)" 
                                        class="p-2 text-rose-600 hover:bg-rose-50 rounded transition-colors"
                                        title="Delete Printer"
                                    >
                                        <i class="lab lab-trash-line text-lg"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Empty State -->
            <div v-else class="text-center py-12 border-2 border-dashed border-gray-200 rounded-xl">
                <i class="lab lab-printer-line text-5xl text-gray-300"></i>
                <h4 class="text-base font-bold text-heading mt-4">No Printers Configured</h4>
                <p class="text-xs text-gray-500 mt-1 max-w-sm mx-auto">Please add printer configurations for this branch to route POS orders and bills correctly.</p>
                <button 
                    @click="openAddForm" 
                    class="mt-4 db-btn text-white bg-primary px-4 py-2 rounded-lg text-sm inline-flex items-center gap-1.5"
                >
                    <i class="lab lab-add-circle"></i>
                    <span>Configure First Printer</span>
                </button>
            </div>
        </div>
    </div>
</template>

<script>
import LoadingComponent from "../../components/LoadingComponent";
import alertService from "../../../../services/alertService";
import appService from "../../../../services/appService";
import axios from "axios";

export default {
    name: "BranchPrinterComponent",
    components: { LoadingComponent },
    data() {
        return {
            loading: {
                isActive: false,
            },
            selectedBranchId: null,
            branches: [],
            printers: [],
            showForm: false,
            editingId: null,
            form: {
                id: null,
                branch_id: null,
                printer_name: "",
                printer_type: "usb",
                printer_role: "invoice",
                printer_ip: "",
                printer_port: 9100,
                paper_width: "80mm",
                charset: "PC437_USA"
            },
            errors: {},
        };
    },
    async mounted() {
        this.loading.isActive = true;
        try {
            const branchRes = await this.$store.dispatch("branch/lists");
            this.branches = branchRes.data.data;

            const activeBranch = this.$store.getters['backendGlobalState/branchShow'];
            if (activeBranch && activeBranch.id) {
                this.selectedBranchId = activeBranch.id;
            } else if (this.branches.length > 0) {
                this.selectedBranchId = this.branches[0].id;
            }

            await this.loadBranchPrinters();
        } catch (err) {
            console.error(err);
            alertService.error("Failed to initialize printer settings.");
        } finally {
            this.loading.isActive = false;
        }
    },
    methods: {
        async loadBranchPrinters() {
            if (!this.selectedBranchId) return;
            this.loading.isActive = true;
            try {
                const res = await axios.get(`/api/admin/branch-printer?branch_id=${this.selectedBranchId}`);
                if (res.data && res.data.status) {
                    this.printers = res.data.data;
                }
            } catch (err) {
                console.error("Failed to load branch printers:", err);
                alertService.error("Failed to load configured printers.");
            } finally {
                this.loading.isActive = false;
            }
        },
        openAddForm() {
            this.errors = {};
            this.editingId = null;
            this.form = {
                id: null,
                branch_id: this.selectedBranchId,
                printer_name: "",
                printer_type: "usb",
                printer_role: "invoice",
                printer_ip: "",
                printer_port: 9100,
                paper_width: "80mm",
                charset: "PC437_USA"
            };
            this.showForm = true;
        },
        editPrinter(printer) {
            this.errors = {};
            this.editingId = printer.id;
            this.form = {
                id: printer.id,
                branch_id: printer.branch_id,
                printer_name: printer.printer_name,
                printer_type: printer.printer_type,
                printer_role: printer.printer_role,
                printer_ip: printer.printer_ip || "",
                printer_port: printer.printer_port || 9100,
                paper_width: printer.paper_width || "80mm",
                charset: printer.charset || "PC437_USA"
            };
            this.showForm = true;
        },
        closeForm() {
            this.showForm = false;
            this.editingId = null;
            this.errors = {};
        },
        async savePrinter() {
            this.loading.isActive = true;
            this.errors = {};
            this.form.branch_id = this.selectedBranchId;
            try {
                await axios.post("/api/admin/branch-printer", this.form);
                alertService.success(this.editingId ? "Printer updated successfully." : "Printer added successfully.");
                this.closeForm();
                await this.loadBranchPrinters();
            } catch (err) {
                console.error(err);
                if (err.response && err.response.data && err.response.data.errors) {
                    this.errors = err.response.data.errors;
                } else {
                    alertService.error("Failed to save printer settings.");
                }
            } finally {
                this.loading.isActive = false;
            }
        },
        async deletePrinter(id) {
            appService.destroyConfirm().then(async (res) => {
                if (res.isConfirmed) {
                    this.loading.isActive = true;
                    try {
                        await axios.delete(`/api/admin/branch-printer/${id}`);
                        alertService.success("Printer deleted successfully.");
                        await this.loadBranchPrinters();
                    } catch (err) {
                        console.error(err);
                        alertService.error("Failed to delete printer.");
                    } finally {
                        this.loading.isActive = false;
                    }
                }
            });
        }
    }
};
</script>
