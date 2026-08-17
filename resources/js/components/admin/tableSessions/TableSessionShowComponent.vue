<template>
    <LoadingComponent :props="loading" />
    <div class="col-12" v-if="session.id">
        <div class="db-card p-4">
            <div class="flex flex-wrap gap-y-5 items-end justify-between">
                <div>
                    <div class="flex flex-wrap items-start gap-y-2 gap-x-6 mb-5">
                        <p class="text-2xl font-medium">
                            {{ $t("label.session") }}:
                            <span class="text-heading"> #{{ session.session_code }} </span>
                        </p>
                        <div class="flex items-center gap-2 mt-1.5">
                            <span :class="sessionStatusClass(session.status)">
                                {{ $t('label.' + session.status) }}
                            </span>
                        </div>
                    </div>
                    <ul class="flex flex-col gap-2">
                        <li class="flex items-center gap-2">
                            <i class="lab lab-calendar-line lab-font-size-16"></i>
                            <span class="text-xs">{{ session.created_at }}</span>
                        </li>
                        <li class="text-xs" v-if="diningTable">
                            {{ $t("label.table_name") }}:
                            <span class="text-heading">
                                {{ diningTable.name }}
                            </span>
                        </li>
                    </ul>
                </div>

                <div class="flex flex-wrap gap-3">
                    <div class="dropdown-group">
                        <button
                            class="min-w-[150px] flex items-center justify-start text-sm capitalize appearance-none pl-2 h-[38px] rounded border border-primary bg-white text-primary dropdown-btn">
                            <span class="flex-1 text-start">{{ $t('label.' + session.status) }}</span>
                            <i class="lab lab-arrow-down-2 lab-font-size-17 mx-1"></i>
                        </button>
                        <ul
                            class="p-2 rounded-lg shadow-xl absolute top-10 ltr:right-0 rtl:left-0 z-10 bg-white transition-all duration-300 origin-top scale-y-0 dropdown-list w-full">
                            <li class="active flex items-center gap-2 py-1 px-2.5 rounded-md cursor-pointer hover:bg-gray-100"
                                v-for="status in ['open', 'paid', 'closed']" :key="status"
                                @click="changeStatus(status)">
                                <span class="text-heading capitalize text-sm"
                                    :class="session.status === status ? 'text-primary' : ''">
                                    {{ $t('label.' + status) }}
                                </span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 sm:col-6" v-if="session.id">
        <div class="row">
            <div class="col-12">
                <div class="db-card">
                    <div class="db-card-header">
                        <h3 class="db-card-title">{{ $t("label.order_details") }}</h3>
                    </div>
                    <div class="db-card-body">
                        <div class="pl-3">
                            <div class="mb-3 pb-3 border-b last:mb-0 last:pb-0 last:border-b-0 border-gray-2"
                                v-if="orderItems.length > 0" v-for="item in orderItems" :key="item.id">
                                <div class="flex items-center gap-3 relative">
                                    <h3
                                        class="absolute top-5 -left-3 text-sm w-[26px] h-[26px] leading-[26px] text-center rounded-full text-white bg-heading">
                                        {{ item.quantity }}
                                    </h3>
                                    <img class="w-16 h-16 rounded-lg flex-shrink-0" :src="item.item_image"
                                        alt="thumbnail" />

                                    <div class="w-full">
                                        <a href="#" class="text-sm font-medium capitalize transition text-heading hover:underline">
                                            {{ item.item_name }}
                                        </a>
                                        <p v-if="item.item_variations && item.item_variations.length !== 0" class="capitalize text-xs mb-1.5">
                                            <span v-for="(variation, index) in item.item_variations">
                                                {{ variation.variation_name }}: {{ variation.name
                                                }}<span v-if="index + 1 < item.item_variations.length">,&nbsp;</span>
                                            </span>
                                        </p>
                                        <h3 class="text-xs font-semibold">{{ item.total_currency_price }}</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 sm:col-6" v-if="session.id">
        <div class="row">
            <div class="col-12">
                <div class="db-card p-1">
                    <ul class="flex flex-col gap-2 p-3 border-b border-dashed border-[#EFF0F6]">
                        <li class="flex items-center justify-between text-heading">
                            <span class="text-sm leading-6 capitalize">{{ $t("label.subtotal") }}</span>
                            <span class="text-sm leading-6 capitalize">{{
                                session.subtotal_currency_price
                            }}</span>
                        </li>
                        <li class="flex items-center justify-between text-heading" v-if="session.total_tax > 0">
                            <span class="text-sm leading-6 capitalize">{{ $t("label.tax") }}</span>
                            <span class="text-sm leading-6 capitalize">{{ session.total_tax_currency_price }}</span>
                        </li>
                        <li class="flex items-center justify-between text-heading" v-if="session.discount > 0">
                            <span class="text-sm leading-6 capitalize">{{ $t("label.discount") }}</span>
                            <span class="text-sm leading-6 capitalize">{{ session.discount_currency_price }}</span>
                        </li>
                    </ul>

                    <div class="flex items-center justify-between p-3">
                        <h4 class="text-sm leading-6 font-bold capitalize">
                            {{ $t("label.total") }}
                        </h4>
                        <h5 class="text-sm leading-6 font-bold capitalize">
                            {{ session.total_currency_price }}
                        </h5>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import LoadingComponent from "../components/LoadingComponent";
import appService from "../../../services/appService";
import alertService from "../../../services/alertService";

export default {
    name: "TableSessionShowComponent",
    components: {
        LoadingComponent
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
        };
    },
    computed: {
        session: function () {
            return this.$store.getters["tableSession/show"];
        },
        orderItems: function () {
            return this.$store.getters["tableSession/orderItems"];
        },
        diningTable: function () {
            return this.$store.getters["tableSession/diningTable"];
        }
    },
    mounted() {
        this.loading.isActive = true;
        this.$store
            .dispatch("tableSession/show", this.$route.params.id)
            .then((res) => {
                this.loading.isActive = false;
            })
            .catch((error) => {
                this.loading.isActive = false;
            });
    },
    methods: {
        sessionStatusClass: function (status) {
            if (status === 'open') return 'text-xs capitalize h-5 leading-5 px-2 rounded-3xl text-[#0070F3] bg-[#D4E4FF] font-medium';
            if (status === 'paid') return 'text-xs capitalize h-5 leading-5 px-2 rounded-3xl text-[#2AC769] bg-[#E3FFEF] font-medium';
            if (status === 'closed') return 'text-xs capitalize h-5 leading-5 px-2 rounded-3xl text-[#6B7280] bg-[#F3F4F6] font-medium';
            return 'text-xs capitalize px-2 rounded-3xl bg-gray-200';
        },
        changeStatus: function (status) {
            try {
                this.loading.isActive = true;
                this.$store
                    .dispatch("tableSession/changeStatus", {
                        id: this.$route.params.id,
                        status: status,
                    })
                    .then((res) => {
                        this.loading.isActive = false;
                        alertService.successFlip(1, this.$t("label.status"));
                    })
                    .catch((err) => {
                        this.loading.isActive = false;
                        alertService.error(err.response.data.message);
                    });
            } catch (err) {
                this.loading.isActive = false;
                alertService.error(err.response.data.message);
            }
        }
    },
};
</script>
