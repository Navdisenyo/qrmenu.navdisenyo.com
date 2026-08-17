<template>
    <LoadingComponent :props="loading" />

    <footer class="bg-primary">
        <div class="container">
            <div class="flex flex-col-reverse flex-col md:flex-row items-center justify-between gap-5 py-8">
                <p class="text-sm text-white">{{ setting.site_copyright }}</p>
                <nav class="flex items-center gap-6">
                    <router-link v-for="page in pages" :key="page.id" class="text-sm capitalize text-white"
                        :to="{ name: 'table.page', params: { slug: this.$route.params.slug, pageSlug: page.slug } }">
                        {{ page.title }}
                    </router-link>
                    <button @click.prevent="openFeedbackModal" class="text-sm capitalize text-white hover:underline">
                        Feedback
                    </button>
                </nav>
            </div>
        </div>
    </footer>

    <!-- Feedback Modal Overlay -->
    <Teleport to="body">
        <div v-if="showFeedbackModal" style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background-color: rgba(0,0,0,0.65); backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px); display: flex; align-items: center; justify-content: center; z-index: 999999; padding: 16px;" class="animate-fade-in">
            <div style="background-color: #ffffff; width: 100%; max-width: 42rem; max-height: 90vh; display: flex; flex-direction: column; overflow: hidden; border-radius: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);" class="dark:bg-gray-950 dark:border-gray-800 animate-slide-up">
            <!-- Modal Header -->
            <div class="px-6 py-5 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between bg-gray-50 dark:bg-gray-900/50">
                <div>
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white">Restaurant Customer Feedback Form</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">We'd Love Your Feedback!</p>
                </div>
                <button @click.prevent="closeFeedbackModal" class="w-8 h-8 rounded-full flex items-center justify-center bg-gray-200 dark:bg-gray-800 hover:bg-gray-300 text-gray-500 dark:text-gray-400 transition">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <!-- Modal Body (Form / Success) -->
            <div class="p-6 md:p-8 overflow-y-auto flex-1 scrollbar-thin">
                <div v-if="feedbackSubmitted" class="flex flex-col items-center justify-center text-center py-12">
                    <div class="w-20 h-20 bg-rose-50 dark:bg-rose-950/30 rounded-full flex items-center justify-center mb-6 animate-bounce">
                        <i class="fa-solid fa-heart text-4xl text-rose-500"></i>
                    </div>
                    <h4 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">Feedback Submitted!</h4>
                    <p class="text-gray-600 dark:text-gray-300 max-w-md">Thank You For Your Valuable Feedback ❤️</p>
                    <button @click.prevent="closeFeedbackModal" class="mt-8 px-6 py-2.5 bg-primary text-white rounded-xl font-semibold hover:bg-primary/95 transition shadow-lg shadow-primary/20">
                        Close
                    </button>
                </div>

                <form v-else @submit.prevent="submitFeedback" class="space-y-6 text-left">
                    <p class="text-sm text-gray-600 dark:text-gray-300">Thank you for dining with us. Please take a moment to share your experience.</p>

                    <!-- Error Alert Banner -->
                    <div v-if="errorMessage" class="p-4 bg-rose-50 dark:bg-rose-950/20 border border-rose-100 dark:border-rose-900/50 text-rose-750 dark:text-rose-300 rounded-2xl flex items-start gap-3 text-sm animate-fade-in">
                        <i class="fa-solid fa-circle-exclamation mt-0.5 text-rose-500"></i>
                        <div>
                            <p class="font-bold text-rose-800 dark:text-rose-200">Submission Error</p>
                            <p class="text-xs mt-0.5">{{ errorMessage }}</p>
                        </div>
                    </div>
                    
                    <!-- Section: Customer Info -->
                    <div class="bg-gray-50 dark:bg-gray-900/30 p-5 rounded-2xl border border-gray-100 dark:border-gray-800/80 space-y-4">
                        <h4 class="text-sm font-semibold text-gray-850 dark:text-gray-200 uppercase tracking-wider">Customer Information</h4>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">Customer Name *</label>
                                <input type="text" v-model="form.customer_name" class="w-full border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2.5 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition text-sm" required />
                                <small class="text-rose-500 text-xs mt-1 block" v-if="errors.customer_name">{{ errors.customer_name[0] }}</small>
                            </div>
                            
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">WhatsApp Number *</label>
                                <input type="text" v-model="form.whatsapp_number" class="w-full border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2.5 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition text-sm" placeholder="e.g. +123456789" required />
                                <small class="text-rose-500 text-xs mt-1 block" v-if="errors.whatsapp_number">{{ errors.whatsapp_number[0] }}</small>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">Branch Name</label>
                                <input type="text" v-model="form.branch_name" class="w-full border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2.5 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition text-sm" />
                                <small class="text-rose-500 text-xs mt-1 block" v-if="errors.branch_name">{{ errors.branch_name[0] }}</small>
                            </div>
                            
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">Visit Date *</label>
                                <input type="date" v-model="form.visit_date" class="w-full border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2.5 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition text-sm" required />
                                <small class="text-rose-500 text-xs mt-1 block" v-if="errors.visit_date">{{ errors.visit_date[0] }}</small>
                            </div>
                        </div>
                    </div>

                    <!-- Section: Experience Rating -->
                    <div class="space-y-4">
                        <h4 class="text-sm font-semibold text-gray-800 dark:text-gray-200 uppercase tracking-wider">Rate Your Experience</h4>
                        
                        <div v-for="metric in ratingMetrics" :key="metric.key" class="border-b border-gray-100 dark:border-gray-800/60 pb-4 last:border-b-0">
                            <span class="block text-sm font-medium text-gray-850 dark:text-gray-200 mb-2">{{ metric.label }}</span>
                            <div class="flex flex-wrap gap-2">
                                <button v-for="val in [5,4,3,2,1]" :key="val" type="button"
                                    @click.prevent="form[metric.key] = val"
                                    class="px-3 py-1.5 rounded-full border text-xs font-medium transition flex items-center gap-1.5"
                                    :class="form[metric.key] === val ? 'bg-primary border-primary text-white shadow-sm' : 'bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800'">
                                    <i class="fa-solid fa-star text-[10px]" :class="form[metric.key] === val ? 'text-white' : 'text-amber-500'"></i>
                                    {{ getRatingLabel(val) }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Section: Liked & Improvements -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">What Did You Like Most?</label>
                            <textarea v-model="form.what_liked_most" class="w-full border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition text-sm h-20 resize-none"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">Any Suggestions for Improvement?</label>
                            <textarea v-model="form.suggestions" class="w-full border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition text-sm h-20 resize-none"></textarea>
                        </div>
                    </div>

                    <!-- Section: Recommendations & Visit Again -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-gray-50 dark:bg-gray-900/30 p-5 rounded-2xl border border-gray-100 dark:border-gray-800/80">
                        <div>
                            <span class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-2">Would You Recommend Us To Friends & Family?</span>
                            <div class="flex gap-2">
                                <button v-for="option in ['Yes', 'No', 'Maybe']" :key="option" type="button"
                                    @click.prevent="form.recommend = option"
                                    class="flex-1 px-3 py-2 rounded-xl border text-xs font-medium text-center transition"
                                    :class="form.recommend === option ? 'bg-primary border-primary text-white shadow-sm' : 'bg-white dark:bg-gray-900 border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400 hover:bg-gray-50'">
                                    {{ option }}
                                </button>
                            </div>
                        </div>

                        <div>
                            <span class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-2">Would You Visit Us Again?</span>
                            <div class="grid grid-cols-2 gap-2">
                                <button v-for="option in ['Definitely', 'Probably', 'Not Sure', 'No']" :key="option" type="button"
                                    @click.prevent="form.visit_again = option"
                                    class="px-2 py-1.5 rounded-xl border text-[11px] font-medium text-center transition"
                                    :class="form.visit_again === option ? 'bg-primary border-primary text-white shadow-sm' : 'bg-white dark:bg-gray-900 border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400 hover:bg-gray-50'">
                                    {{ option }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Section: Additional Comments -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">Additional Comments</label>
                        <textarea v-model="form.additional_comments" class="w-full border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition text-sm h-16 resize-none"></textarea>
                    </div>

                    <div class="border-t border-gray-100 dark:border-gray-800/80 pt-6 flex items-center justify-between">
                        <span class="text-xs text-gray-400">Thank You For Your Valuable Feedback ❤️</span>
                        <div class="flex gap-3">
                            <button type="button" @click.prevent="closeFeedbackModal" class="px-5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400 font-semibold hover:bg-gray-50 text-sm transition">Cancel</button>
                            <button type="submit" class="px-6 py-2.5 rounded-xl bg-primary text-white font-semibold hover:opacity-95 text-sm transition shadow-lg shadow-primary/20">Submit Feedback</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    </Teleport>
</template>


<script>
import statusEnum from "../../../enums/modules/statusEnum";
import menuSectionEnum from "../../../enums/modules/menuSectionEnum";
import LoadingComponent from "../../frontend/components/LoadingComponent";
import axios from "axios";

export default {
    name: "TableFooterComponent",
    components: { LoadingComponent },
    data() {
        return {
            loading: {
                isActive: false,
            },
            showFeedbackModal: false,
            feedbackSubmitted: false,
            errors: {},
            errorMessage: "",
            form: {
                customer_name: "",
                whatsapp_number: "",
                branch_name: "",
                visit_date: "",
                food_quality: 5,
                staff_behaviour: 5,
                ambiance_cleanliness: 5,
                overall_experience: 5,
                what_liked_most: "",
                suggestions: "",
                recommend: "Yes",
                visit_again: "Definitely",
                additional_comments: ""
            },
            ratingMetrics: [
                { key: 'food_quality', label: 'Food Quality' },
                { key: 'staff_behaviour', label: 'Staff Behaviour' },
                { key: 'ambiance_cleanliness', label: 'Ambiance & Cleanliness' },
                { key: 'overall_experience', label: 'Overall Experience' }
            ]
        }
    },
    computed: {
        setting: function () {
            return this.$store.getters['frontendSetting/lists'];
        },
        pages: function () {
            return this.$store.getters['frontendPage/lists'];
        }
    },
    mounted() {
        this.loading.isActive = true;
        this.$store.dispatch("frontendPage/lists", {
            paginate: 0,
            order_column: "id",
            order_type: "asc",
            menu_section_id: menuSectionEnum.FOOTER,
            status: statusEnum.ACTIVE
        }).then(res => {
            this.loading.isActive = false;
        }).catch((err) => {
            this.loading.isActive = false;
        });
    },
    methods: {
        openFeedbackModal() {
            this.errors = {};
            this.errorMessage = "";
            this.feedbackSubmitted = false;
            const activeTable = this.$store.getters['tableDiningTable/show'] || {};
            const bName = activeTable.branch ? activeTable.branch.name : "";
            const bId = activeTable.branch_id || null;
            this.form = {
                customer_name: "",
                whatsapp_number: "",
                branch_id: bId,
                branch_name: bName,
                visit_date: new Date().toISOString().split('T')[0],
                food_quality: 5,
                staff_behaviour: 5,
                ambiance_cleanliness: 5,
                overall_experience: 5,
                what_liked_most: "",
                suggestions: "",
                recommend: "Yes",
                visit_again: "Definitely",
                additional_comments: ""
            };
            this.showFeedbackModal = true;
        },
        closeFeedbackModal() {
            this.showFeedbackModal = false;
        },
        getRatingLabel(val) {
            const labels = {
                5: 'Excellent (5/5)',
                4: 'Good (4/5)',
                3: 'Average (3/5)',
                2: 'Poor (2/5)',
                1: 'Very Poor (1/5)'
            };
            return labels[val];
        },
        submitFeedback() {
            this.loading.isActive = true;
            this.errorMessage = "";
            axios.post('frontend/feedback', this.form)
                .then(res => {
                    this.loading.isActive = false;
                    this.feedbackSubmitted = true;
                    this.errors = {};
                    this.errorMessage = "";
                })
                .catch(err => {
                    this.loading.isActive = false;
                    if (err.response && err.response.data && err.response.data.errors) {
                        this.errors = err.response.data.errors;
                        this.errorMessage = "Please check the highlighted fields and correct the errors.";
                    } else {
                        this.errorMessage = err.response?.data?.message || err.message || "An error occurred. Please check the fields and try again.";
                    }
                });
        }
    }
}
</script>

<style scoped>
.animate-fade-in {
    animation: fadeIn 0.2s ease-out forwards;
}
.animate-slide-up {
    animation: slideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
@keyframes slideUp {
    from { transform: translateY(20px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}
</style>