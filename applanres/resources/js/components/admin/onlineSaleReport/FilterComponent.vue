<template>
    <div class="db-card-filter-action">
        <button @click="exportData" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-file-excel"></i></button>
        <button @click="exportPdf" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-file-pdf"></i></button>

        <div class="dropdown group">
            <button class="btn btn-sm btn-outline-secondary dropdown-btn"><i class="fa-solid fa-filter"></i></button>
            <div class="dropdown-list w-64">
                <div class="dropdown-item">
                    <label class="db-field-title">{{ $t('label.start_date') }}</label>
                    <input type="date" v-model="search.from_date" class="db-field-control">
                </div>
                <div class="dropdown-item">
                    <label class="db-field-title">{{ $t('label.end_date') }}</label>
                    <input type="date" v-model="search.to_date" class="db-field-control">
                </div>
                <div class="dropdown-item">
                    <label class="db-field-title">{{ $t('label.online_partner') }}</label>
                    <select v-model="search.partner" class="db-field-control">
                        <option value="">{{ $t('label.all') }}</option>
                        <option value="zomato">Zomato</option>
                        <option value="swiggy">Swiggy</option>
                    </select>
                </div>
                <div class="dropdown-item" v-if="branches.length > 0 && !isBranchManager">
                    <label class="db-field-title">{{ $t('label.branch') }}</label>
                    <select v-model="search.branch_id" class="db-field-control">
                        <option value="">{{ $t('label.all') }}</option>
                        <option v-for="branch in branches" :key="branch.id" :value="branch.id">{{ branch.name }}</option>
                    </select>
                </div>
                <div class="dropdown-item">
                    <button @click="submit" class="btn btn-sm btn-primary w-full">{{ $t('label.filter') }}</button>
                    <button @click="clear" class="btn btn-sm btn-outline-secondary w-full mt-2">{{ $t('label.clear') }}</button>
                </div>
            </div>
        </div>

        <div class="db-card-filter-search">
            <input type="text" v-model="search.search" placeholder="Search..." @keyup.enter="submit" class="db-field-control">
        </div>
    </div>
</template>

<script>
export default {
    name: "FilterComponent",
    data() {
        return {
            search: {
                from_date: '',
                to_date: '',
                partner: '',
                branch_id: '',
                search: '',
            }
        }
    },
    computed: {
        branches: function () {
            return this.$store.getters['branch/lists'];
        },
        isBranchManager: function () {
            return this.$store.getters.authRole === 'Branch Manager';
        }
    },
    mounted() {
        if (!this.isBranchManager) {
            this.$store.dispatch('branch/lists', {
                page: 1,
                paginate: 0
            });
        }
    },
    methods: {
        submit: function () {
            this.$parent.props.search = Object.assign({}, this.$parent.props.search, this.search);
            this.$parent.list(1);
        },
        clear: function () {
            this.search = {
                from_date: '',
                to_date: '',
                partner: '',
                branch_id: '',
                search: '',
            };
            this.$parent.props.search = Object.assign({}, this.$parent.props.search, this.search);
            this.$parent.list(1);
        },
        exportData: function () {
            this.$parent.loading.isActive = true;
            this.$store.dispatch('onlineSaleReport/export', this.$parent.props.search).then(res => {
                const url = window.URL.createObjectURL(new Blob([res.data]));
                const link = document.createElement('a');
                link.href = url;
                link.setAttribute('download', 'online_sales_report.xlsx');
                document.body.appendChild(link);
                link.click();
                this.$parent.loading.isActive = false;
            }).catch(() => {
                this.$parent.loading.isActive = false;
            });
        },
        exportPdf: function () {
            this.$parent.loading.isActive = true;
            this.$store.dispatch('onlineSaleReport/pdf', this.$parent.props.search).then(res => {
                const url = window.URL.createObjectURL(new Blob([res.data], { type: 'application/pdf' }));
                const link = document.createElement('a');
                link.href = url;
                link.setAttribute('download', 'online_sales_report.pdf');
                document.body.appendChild(link);
                link.click();
                this.$parent.loading.isActive = false;
            }).catch(() => {
                this.$parent.loading.isActive = false;
            });
        }
    }
}
</script>
