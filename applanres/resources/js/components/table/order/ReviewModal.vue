<template>
    <Transition name="fade">
        <div v-if="isVisible" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900 bg-opacity-50" @click.self="closeModal">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm p-6 text-center transform transition-all">
                <div class="mb-4">
                    <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-yellow-100 mb-4">
                        <svg class="h-8 w-8 text-yellow-500" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                        </svg>
                    </div>
                    <h3 class="text-xl leading-6 font-semibold text-gray-900 mb-2">How was your experience?</h3>
                    <p class="text-sm text-gray-500">
                        We hope you enjoyed your meal! Please take a moment to leave us a 5-star review on Google.
                    </p>
                </div>
                
                <div class="mt-6 flex flex-col gap-3">
                    <a :href="reviewUrl" target="_blank" rel="noopener noreferrer" @click="handleReviewClick" class="w-full inline-flex justify-center rounded-xl border border-transparent bg-primary px-4 py-3 text-base font-medium text-white shadow-sm hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 sm:text-sm transition-colors">
                        Leave a 5-Star Review
                    </a>
                    <button @click="closeModal" type="button" class="w-full inline-flex justify-center rounded-xl border border-gray-300 bg-white px-4 py-3 text-base font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 sm:text-sm transition-colors">
                        Maybe Later
                    </button>
                </div>
            </div>
        </div>
    </Transition>
</template>

<script setup>
import { ref, onMounted } from 'vue';

const props = defineProps({
    reviewUrl: {
        type: String,
        required: true,
    },
    orderId: {
        type: [String, Number],
        required: true,
    },
    branchId: {
        type: [String, Number],
        required: true,
    }
});

const isVisible = ref(false);

const getStorageKey = () => `google_review_prompted_${props.branchId}_${props.orderId}`;

onMounted(() => {
    // Check if we've already prompted the user for this order
    const hasPrompted = localStorage.getItem(getStorageKey());
    
    if (!hasPrompted && props.reviewUrl && props.reviewUrl !== '#') {
        // Slight delay to not overwhelm the user right as the page loads
        setTimeout(() => {
            isVisible.value = true;
        }, 1000);
    }
});

const closeModal = () => {
    isVisible.value = false;
    // Mark as prompted so it doesn't show again
    localStorage.setItem(getStorageKey(), 'true');
};

const handleReviewClick = () => {
    // When they click the review link, we also close and mark as prompted
    closeModal();
};
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
