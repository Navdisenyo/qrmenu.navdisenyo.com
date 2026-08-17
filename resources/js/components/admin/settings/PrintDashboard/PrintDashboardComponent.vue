<template>
    <div id="print-dashboard" class="db-card">
        <!-- Title and Stats Header -->
        <div class="db-card-header flex justify-between items-center border-b border-gray-100 pb-4">
            <div>
                <h3 class="text-xl font-bold text-heading">Enterprise Print Agent Dashboard</h3>
                <p class="text-xs text-gray-500 mt-1">
                    Silent hardware-level POS & Kitchen printing status, agent health, and jobs queue.
                </p>
            </div>
            <button @click="showRegisterModal = true" class="db-btn db-btn-primary flex items-center gap-2">
                <i class="lab lab-add-bold"></i>
                Register New Agent
            </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 p-6">
            <!-- Left Side: Connected Agents List -->
            <div class="lg:col-span-1 flex flex-col gap-6">
                <div class="db-card p-4 border border-gray-100 rounded-xl shadow-sm bg-white">
                    <h4 class="font-bold text-heading border-b pb-2 mb-4 flex items-center justify-between">
                        <span>Active Print Agents</span>
                        <span class="badge bg-success-light text-success font-semibold px-2 py-0.5 rounded text-[10px]">
                            {{ agents.length }} Registered
                        </span>
                    </h4>

                    <div v-if="loadingAgents" class="text-center py-6">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="text-xs text-gray-400 mt-2">Loading agents...</p>
                    </div>

                    <div v-else-if="agents.length === 0" class="text-center py-8">
                        <i class="lab lab-print text-gray-300 text-3xl"></i>
                        <p class="text-xs text-gray-500 mt-2">No print agents configured for this branch.</p>
                    </div>

                    <div v-else class="flex flex-col gap-4">
                        <div v-for="agent in agents" :key="agent.id" 
                            class="p-4 border rounded-xl relative transition-all shadow-sm hover:shadow-md"
                            :class="agent.status === 'online' ? 'border-success bg-success-light/10' : 'border-gray-200 bg-gray-50'">
                            
                            <!-- Header status info -->
                            <div class="flex items-start justify-between">
                                <div>
                                    <h5 class="font-bold text-sm text-heading">{{ agent.name }}</h5>
                                    <p class="text-[10px] text-gray-400 mt-0.5">Version {{ agent.agent_version || '1.0.0' }}</p>
                                </div>
                                <span class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider px-2 py-0.5 rounded"
                                    :class="agent.status === 'online' ? 'text-success bg-success-light' : 'text-danger bg-danger-light'">
                                    <span class="w-1.5 h-1.5 rounded-full" 
                                        :class="agent.status === 'online' ? 'bg-success animate-pulse' : 'bg-danger'"></span>
                                    {{ agent.status }}
                                </span>
                            </div>

                            <!-- Details list -->
                            <div class="mt-3 flex flex-col gap-1 text-xs text-gray-600">
                                <div class="flex justify-between">
                                    <span class="text-gray-400">IP Address:</span>
                                    <span class="font-mono font-semibold">{{ agent.ip_address || 'N/A' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-400">Hostname:</span>
                                    <span class="font-semibold">{{ agent.hostname || 'N/A' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-400">Last Active:</span>
                                    <span class="font-semibold">{{ formatTime(agent.last_seen_at) }}</span>
                                </div>
                            </div>

                            <!-- Secret Token disclosure -->
                            <div class="mt-3 pt-2 border-t border-dashed border-gray-100 flex items-center justify-between">
                                <span class="text-[10px] text-gray-400">Secret Token:</span>
                                <div class="flex items-center gap-1">
                                    <span class="font-mono text-[10px] bg-gray-100 px-1 py-0.5 rounded max-w-[120px] truncate select-all">
                                        {{ agent.token }}
                                    </span>
                                    <button @click="copyText(agent.token)" class="text-primary hover:text-primary-dark p-0.5" title="Copy Token">
                                        <i class="lab lab-copy text-xs"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Discovered local physical printers -->
                            <div class="mt-3" v-if="agent.printer_list && agent.printer_list.length > 0">
                                <span class="text-[10px] font-bold text-gray-500 uppercase tracking-wider block mb-1">Discovered Hardware Printers</span>
                                <div class="flex flex-wrap gap-1">
                                    <span v-for="printer in agent.printer_list" :key="printer.name"
                                        class="text-[9px] bg-gray-200 text-gray-700 px-1.5 py-0.5 rounded flex items-center gap-1 font-medium">
                                        <i class="lab lab-print text-[10px]"></i>
                                        {{ printer.name }}
                                        <span v-if="printer.default" class="text-[8px] bg-primary text-white px-1 rounded-sm">Default</span>
                                    </span>
                                </div>
                            </div>

                            <!-- Deregister button -->
                            <button @click="deleteAgent(agent.id)" 
                                class="absolute top-2 right-2 opacity-0 hover:opacity-100 transition-opacity text-gray-300 hover:text-danger p-1">
                                <i class="lab lab-trash text-sm"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Side: Print Jobs Queue -->
            <div class="lg:col-span-2 flex flex-col gap-6">
                <div class="db-card p-4 border border-gray-100 rounded-xl shadow-sm bg-white">
                    <div class="flex justify-between items-center border-b pb-2 mb-4">
                        <h4 class="font-bold text-heading flex items-center gap-2">
                            <span>Real-Time Job Queue</span>
                            <span class="spinner-grow text-success spinner-grow-sm" role="status" v-if="isListening"></span>
                        </h4>
                        <div class="flex gap-2">
                            <select v-model="filterStatus" class="form-select text-xs py-1" style="max-width: 150px;">
                                <option value="">All Statuses</option>
                                <option value="pending">Pending</option>
                                <option value="processing">Processing</option>
                                <option value="printed">Printed</option>
                                <option value="failed">Failed</option>
                            </select>
                            <button @click="fetchJobs" class="btn btn-outline-secondary btn-sm p-1 flex items-center justify-center">
                                <i class="lab lab-refresh"></i>
                            </button>
                        </div>
                    </div>

                    <div v-if="loadingJobs" class="text-center py-12">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="text-xs text-gray-400 mt-2">Loading jobs queue...</p>
                    </div>

                    <div v-else-if="jobs.length === 0" class="text-center py-16">
                        <i class="lab lab-print text-gray-200 text-5xl"></i>
                        <p class="text-sm text-gray-400 mt-2">No print jobs found in history.</p>
                    </div>

                    <div v-else class="table-responsive">
                        <table class="table table-hover align-middle mb-0 text-xs">
                            <thead class="bg-light">
                                <tr>
                                    <th scope="col">Job ID</th>
                                    <th scope="col">Type</th>
                                    <th scope="col">Order Reference</th>
                                    <th scope="col">Target Printer</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Attempts</th>
                                    <th scope="col">Timestamp</th>
                                    <th scope="col" class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="job in jobs" :key="job.id" :class="{'table-danger/10': job.status === 'failed'}">
                                    <td class="font-mono font-bold text-gray-700">#{{ job.id }}</td>
                                    <td>
                                        <span class="badge text-[10px] px-2 py-0.5 rounded capitalize font-semibold"
                                            :class="job.type === 'invoice' ? 'bg-info-light text-info' : 'bg-warning-light text-warning'">
                                            {{ job.type }}
                                        </span>
                                    </td>
                                    <td>
                                        <div v-if="job.order" class="font-semibold text-heading">
                                            #{{ job.order.order_serial_no }}
                                            <span v-if="job.order.token" class="text-[10px] text-primary font-bold">
                                                (Token #{{ job.order.token }})
                                            </span>
                                        </div>
                                        <div v-else class="text-gray-400">N/A</div>
                                    </td>
                                    <td>
                                        <div class="font-medium text-heading">
                                            {{ job.payload.printer ? job.payload.printer.name : 'N/A' }}
                                        </div>
                                        <div class="text-[10px] text-gray-400">
                                            {{ job.payload.printer ? `${job.payload.printer.type.toUpperCase()} / ${job.payload.printer.width}` : '' }}
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge text-[10px] px-2 py-0.5 rounded capitalize font-bold"
                                            :class="{
                                                'bg-success-light text-success': job.status === 'printed',
                                                'bg-danger-light text-danger': job.status === 'failed',
                                                'bg-info-light text-info': job.status === 'processing',
                                                'bg-warning-light text-warning': job.status === 'pending' || job.status === 'retry'
                                            }">
                                            {{ job.status }}
                                        </span>
                                        <div v-if="job.status === 'failed' && job.error_message" 
                                            class="text-[10px] text-danger max-w-[200px] truncate mt-1" 
                                            :title="job.error_message">
                                            {{ job.error_message }}
                                        </div>
                                    </td>
                                    <td class="font-mono font-semibold">{{ job.attempts }}</td>
                                    <td class="text-gray-500">{{ formatTime(job.created_at) }}</td>
                                    <td class="text-end">
                                        <button v-if="job.status === 'failed'" @click="retryJob(job.id)"
                                            class="btn btn-sm btn-outline-warning p-1 flex items-center justify-center gap-1 font-semibold text-[10px]"
                                            title="Retry Dispatching">
                                            <i class="lab lab-refresh"></i>
                                            Retry
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="flex justify-between items-center mt-4 pt-3 border-t">
                        <span class="text-xs text-gray-500">Showing {{ jobs.length }} of {{ pagination.total }} records</span>
                        <div class="flex gap-1" v-if="pagination.last_page > 1">
                            <button @click="changePage(pagination.current_page - 1)" 
                                :disabled="pagination.current_page === 1"
                                class="btn btn-xs btn-outline-secondary">Prev</button>
                            <button @click="changePage(pagination.current_page + 1)"
                                :disabled="pagination.current_page === pagination.last_page"
                                class="btn btn-xs btn-outline-secondary">Next</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Agent Registration Modal -->
        <div v-if="showRegisterModal" class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5)">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 rounded-2xl shadow-xl">
                    <div class="modal-header border-b pb-3">
                        <h5 class="modal-title font-bold text-heading">Register New Print Agent</h5>
                        <button type="button" class="btn-close" @click="showRegisterModal = false"></button>
                    </div>
                    <div class="modal-body py-4">
                        <div class="mb-3">
                            <label class="form-label text-xs font-semibold text-gray-500 uppercase">Agent Label Name</label>
                            <input type="text" class="form-control" v-model="registerForm.name" placeholder="e.g. POS Counter Printer, Kitchen Print Spooler">
                        </div>
                        <p class="text-xs text-gray-500 mt-2 bg-gray-50 p-3 rounded-lg border border-dashed">
                            <strong class="text-heading">Setup Instructions:</strong><br/>
                            1. Enter a clear name for this workstation print agent.<br/>
                            2. Click Register to generate the permanent authorization token.<br/>
                            3. Save the token into the Print Agent client's <code class="font-mono bg-white px-1">.env</code> configuration file.
                        </p>
                    </div>
                    <div class="modal-footer border-t pt-3">
                        <button type="button" class="btn btn-secondary text-xs" @click="showRegisterModal = false">Cancel</button>
                        <button type="button" class="btn btn-primary text-xs font-semibold" @click="registerAgent">Register Agent</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import appService from "../../../../services/appService";
import axios from "axios";

export default {
    name: "PrintDashboardComponent",
    data() {
        return {
            agents: [],
            jobs: [],
            loadingAgents: true,
            loadingJobs: true,
            showRegisterModal: false,
            registerForm: {
                name: ""
            },
            filterStatus: "",
            pagination: {
                current_page: 1,
                last_page: 1,
                total: 0
            },
            isListening: false,
            pollInterval: null
        };
    },
    watch: {
        filterStatus() {
            this.pagination.current_page = 1;
            this.fetchJobs();
        }
    },
    mounted() {
        this.fetchAgents();
        this.fetchJobs();

        // Establish live status pooling/update loop every 10 seconds for real-time responsiveness
        this.pollInterval = setInterval(() => {
            this.fetchAgents();
            this.fetchJobs(true); // silent fetch
        }, 10000);

        // Bind broadcasting listener if Echo is configured
        if (window.Echo) {
            const branchId = this.$store.getters['auth/branchId'] || 1;
            window.Echo.private(`branch.${branchId}`)
                .listen('.print.job.dispatched', () => {
                    this.fetchJobs(true);
                });
            this.isListening = true;
        }
    },
    unmounted() {
        if (this.pollInterval) {
            clearInterval(this.pollInterval);
        }
        if (window.Echo) {
            const branchId = this.$store.getters['auth/branchId'] || 1;
            window.Echo.leave(`branch.${branchId}`);
        }
    },
    methods: {
        async fetchAgents() {
            try {
                const branchId = this.$store.getters['auth/branchId'] || 1;
                const response = await axios.get('/api/admin/print-agent', {
                    params: { branch_id: branchId }
                });
                if (response.data && response.data.status) {
                    this.agents = response.data.data;
                }
            } catch (e) {
                console.error("Failed to fetch print agents:", e);
            } finally {
                this.loadingAgents = false;
            }
        },
        async fetchJobs(silent = false) {
            if (!silent) this.loadingJobs = true;
            try {
                const branchId = this.$store.getters['auth/branchId'] || 1;
                const response = await axios.get('/api/admin/print-job', {
                    params: {
                        branch_id: branchId,
                        status: this.filterStatus,
                        page: this.pagination.current_page
                    }
                });
                if (response.data && response.data.status) {
                    this.jobs = response.data.data.data;
                    this.pagination.current_page = response.data.data.current_page;
                    this.pagination.last_page = response.data.data.last_page;
                    this.pagination.total = response.data.data.total;
                }
            } catch (e) {
                console.error("Failed to fetch print jobs queue:", e);
            } finally {
                this.loadingJobs = false;
            }
        },
        async registerAgent() {
            if (!this.registerForm.name) {
                alert("Please enter a valid agent name.");
                return;
            }
            try {
                const branchId = this.$store.getters['auth/branchId'] || 1;
                const response = await axios.post('/api/admin/print-agent/register', {
                    branch_id: branchId,
                    name: this.registerForm.name
                });
                if (response.data && response.data.status) {
                    alert(`Agent successfully registered! Secret Token is: ${response.data.data.token}\n\nCopy this token and use it to setup the agent!`);
                    this.registerForm.name = "";
                    this.showRegisterModal = false;
                    this.fetchAgents();
                }
            } catch (e) {
                console.error("Agent registration failed:", e);
                alert("Failed to register agent. Try again.");
            }
        },
        async deleteAgent(id) {
            if (!confirm("Are you sure you want to delete and deregister this print agent?")) return;
            try {
                const response = await axios.delete(`/api/admin/print-agent/${id}`);
                if (response.data && response.data.status) {
                    this.fetchAgents();
                }
            } catch (e) {
                console.error("Agent deletion failed:", e);
            }
        },
        async retryJob(id) {
            try {
                const response = await axios.post(`/api/admin/print-job/${id}/retry`);
                if (response.data && response.data.status) {
                    this.fetchJobs(true);
                }
            } catch (e) {
                console.error("Failed to retry print job:", e);
            }
        },
        changePage(page) {
            this.pagination.current_page = page;
            this.fetchJobs();
        },
        copyText(text) {
            navigator.clipboard.writeText(text);
            alert("Token copied to clipboard!");
        },
        formatTime(dateStr) {
            if (!dateStr) return "N/A";
            return new Date(dateStr).toLocaleString();
        }
    }
};
</script>

<style scoped>
.spinner-grow-sm {
    width: 0.5rem;
    height: 0.5rem;
}
.bg-success-light {
    background-color: #d1e7dd !important;
}
.bg-danger-light {
    background-color: #f8d7da !important;
}
.bg-info-light {
    background-color: #cff4fc !important;
}
.bg-warning-light {
    background-color: #fff3cd !important;
}
</style>
