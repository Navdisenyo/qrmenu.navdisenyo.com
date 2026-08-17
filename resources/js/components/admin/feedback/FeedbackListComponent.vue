<template>
    <LoadingComponent :props="loading" />

    <div class="col-12">
        <div class="db-card">
            <div class="db-card-header border-none">
                <h3 class="db-card-title">Customer Feedback</h3>
                <div class="db-card-filter">
                    <TableLimitComponent :method="list" :search="props.search" :page="paginationPage" />
                </div>
            </div>

            <div class="db-table-responsive">
                <table class="db-table stripe" id="print">
                    <thead class="db-table-head">
                        <tr class="db-table-head-tr">
                            <th class="db-table-head-th">Customer</th>
                            <th class="db-table-head-th">WhatsApp</th>
                            <th class="db-table-head-th">Branch</th>
                            <th class="db-table-head-th">Visit Date</th>
                            <th class="db-table-head-th">Overall Rating</th>
                            <th class="db-table-head-th">Recommend?</th>
                            <th class="db-table-head-th">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="db-table-body" v-if="feedbacks.length > 0">
                        <tr class="db-table-body-tr" v-for="feedback in feedbacks" :key="feedback.id">
                            <td class="db-table-body-td font-semibold text-heading">{{ feedback.customer_name }}</td>
                            <td class="db-table-body-td">{{ feedback.whatsapp_number }}</td>
                            <td class="db-table-body-td">{{ feedback.branch_name || '--' }}</td>
                            <td class="db-table-body-td">{{ feedback.visit_date }}</td>
                            <td class="db-table-body-td">
                                <div class="flex items-center gap-1">
                                    <i v-for="star in 5" :key="star" class="fa-solid fa-star text-xs"
                                       :class="star <= feedback.overall_experience ? 'text-yellow-400' : 'text-gray-200'"></i>
                                    <span class="text-xs font-semibold ml-1">({{ feedback.overall_experience }}/5)</span>
                                </div>
                            </td>
                            <td class="db-table-body-td">
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium"
                                      :class="recommendClass(feedback.recommend)">
                                    {{ feedback.recommend }}
                                </span>
                            </td>
                            <td class="db-table-body-td">
                                <button @click="showDetails(feedback)" 
                                        class="db-table-action transition-all w-8 h-8 rounded-md bg-[#6b21a8]/10 flex items-center justify-center text-[#6b21a8] hover:bg-[#6b21a8] hover:text-white"
                                        title="View Details">
                                    <i class="fa-solid fa-eye text-sm"></i>
                                </button>
                            </td>
                        </tr>
                    </tbody>
                    <tbody class="db-table-body" v-else>
                        <tr class="db-table-body-tr">
                            <td class="db-table-body-td text-center" colspan="7">
                                <div class="p-4">
                                    <div class="max-w-[300px] mx-auto mt-2">
                                        <img class="w-full h-full" :src="ENV.API_URL + '/images/default/not-found.png'"
                                            alt="Not Found">
                                    </div>
                                    <span class="d-block mt-3 text-lg">{{ $t('message.no_data_available') }}</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between border-t border-gray-200 bg-white px-4 py-6"
                v-if="feedbacks.length > 0">
                <PaginationSMBox :pagination="pagination" :method="list" />
                <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
                    <PaginationTextComponent :props="{ page: paginationPage }" />
                    <PaginationBox :pagination="pagination" :method="list" />
                </div>
            </div>
        </div>
    </div>

    <!-- Detail Modal -->
    <Teleport to="body">
        <div v-if="activeFeedback" 
             class="fixed inset-0 bg-black/50 flex items-center justify-center p-4" 
             style="z-index: 999999;"
             @click.self="closeDetails">
            <div class="bg-white rounded-2xl w-full max-w-2xl max-h-[85vh] overflow-y-auto shadow-2xl transition-all duration-300">
                <!-- Modal Header -->
                <div class="p-6 border-b border-gray-100 flex items-center justify-between sticky top-0 bg-white z-10">
                    <h3 class="text-xl font-bold text-heading">Feedback Details</h3>
                    <button @click="closeDetails" class="text-gray-400 hover:text-gray-600 transition-colors">
                        <i class="fa-solid fa-xmark text-xl"></i>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 space-y-6">
                    <!-- Customer Information -->
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-primary mb-3">Customer Information</h4>
                        <div class="grid grid-cols-2 gap-4 bg-gray-50 p-4 rounded-xl">
                            <div>
                                <span class="text-xs text-gray-500 block">Name</span>
                                <span class="font-semibold text-heading">{{ activeFeedback.customer_name }}</span>
                            </div>
                            <div>
                                <span class="text-xs text-gray-500 block">WhatsApp Number</span>
                                <span class="font-semibold text-heading">{{ activeFeedback.whatsapp_number }}</span>
                            </div>
                            <div>
                                <span class="text-xs text-gray-500 block">Branch Name</span>
                                <span class="font-semibold text-heading">{{ activeFeedback.branch_name || '--' }}</span>
                            </div>
                            <div>
                                <span class="text-xs text-gray-500 block">Visit Date</span>
                                <span class="font-semibold text-heading">{{ activeFeedback.visit_date }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Ratings -->
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-primary mb-3">Ratings & Experience</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div v-for="(val, label) in {
                                'Food Quality': activeFeedback.food_quality,
                                'Staff Behaviour': activeFeedback.staff_behaviour,
                                'Ambiance & Cleanliness': activeFeedback.ambiance_cleanliness,
                                'Overall Experience': activeFeedback.overall_experience
                            }" :key="label" class="border border-gray-100 p-3 rounded-xl flex items-center justify-between">
                                <span class="text-sm text-heading">{{ label }}</span>
                                <div class="flex items-center gap-1">
                                    <i v-for="star in 5" :key="star" class="fa-solid fa-star text-sm"
                                       :class="star <= val ? 'text-yellow-400' : 'text-gray-200'"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Yes/No Questions -->
                    <div class="grid grid-cols-2 gap-4">
                        <div class="border border-gray-100 p-4 rounded-xl">
                            <span class="text-xs text-gray-500 block mb-1">Recommend Us?</span>
                            <span class="font-semibold text-heading text-lg">{{ activeFeedback.recommend }}</span>
                        </div>
                        <div class="border border-gray-100 p-4 rounded-xl">
                            <span class="text-xs text-gray-500 block mb-1">Visit Us Again?</span>
                            <span class="font-semibold text-heading text-lg">{{ activeFeedback.visit_again }}</span>
                        </div>
                    </div>

                    <!-- Comments & Suggestions -->
                    <div class="space-y-4">
                        <div v-if="activeFeedback.what_liked_most">
                            <span class="text-xs text-gray-500 block mb-1">What Did You Like Most?</span>
                            <div class="bg-[#6b21a8]/5 border border-[#6b21a8]/10 p-3 rounded-xl text-heading text-sm whitespace-pre-wrap">
                                {{ activeFeedback.what_liked_most }}
                            </div>
                        </div>
                        <div v-if="activeFeedback.suggestions">
                            <span class="text-xs text-gray-500 block mb-1">Suggestions for Improvement</span>
                            <div class="bg-orange-50 border border-orange-100 p-3 rounded-xl text-heading text-sm whitespace-pre-wrap">
                                {{ activeFeedback.suggestions }}
                            </div>
                        </div>
                        <div v-if="activeFeedback.additional_comments">
                            <span class="text-xs text-gray-500 block mb-1">Additional Comments</span>
                            <div class="bg-gray-50 border border-gray-100 p-3 rounded-xl text-heading text-sm whitespace-pre-wrap">
                                {{ activeFeedback.additional_comments }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="p-6 border-t border-gray-100 flex justify-end">
                    <button @click="closeDetails" class="db-btn px-6 py-2 bg-gray-100 text-heading rounded-xl font-medium hover:bg-gray-200 transition-colors">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script>
import LoadingComponent from "../components/LoadingComponent";
import PaginationTextComponent from "../components/pagination/PaginationTextComponent";
import PaginationBox from "../components/pagination/PaginationBox";
import PaginationSMBox from "../components/pagination/PaginationSMBox";
import TableLimitComponent from "../components/TableLimitComponent";
import ENV from "../../../config/env";

export default {
    name: "FeedbackListComponent",
    components: {
        LoadingComponent,
        PaginationTextComponent,
        PaginationBox,
        PaginationSMBox,
        TableLimitComponent
    },
    data() {
        return {
            loading: {
                isActive: false
            },
            ENV: ENV,
            props: {
                search: {
                    paginate: 1,
                    page: 1,
                    per_page: 10,
                }
            },
            activeFeedback: null
        }
    },
    computed: {
        feedbacks() {
            return this.$store.getters['feedback/lists'];
        },
        pagination() {
            return this.$store.getters['feedback/pagination'];
        },
        paginationPage() {
            return this.$store.getters['feedback/page'];
        }
    },
    mounted() {
        this.list();
    },
    methods: {
        list(page = 1) {
            this.loading.isActive = true;
            this.props.search.page = page;
            this.$store.dispatch('feedback/lists', this.props.search).then(res => {
                this.loading.isActive = false;
            }).catch(err => {
                this.loading.isActive = false;
            });
        },
        recommendClass(status) {
            if (status === 'Yes') return 'bg-green-100 text-green-800';
            if (status === 'No') return 'bg-red-100 text-red-800';
            return 'bg-yellow-100 text-yellow-800';
        },
        showDetails(feedback) {
            this.activeFeedback = feedback;
        },
        closeDetails() {
            this.activeFeedback = null;
        }
    }
}
</script>

<style scoped></style>
