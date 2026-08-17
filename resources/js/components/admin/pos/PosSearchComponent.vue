<template>
  <div class="relative w-full" ref="searchContainer">
    <!-- Desktop Search Field -->
    <div v-if="!isMobile" class="relative flex items-center w-full h-[38px] leading-[38px] rounded-lg bg-white border-[#EFF0F6] border">
      <input 
        type="text" 
        v-model="query" 
        @input="onInput"
        @keydown.down.prevent="onArrowDown"
        @keydown.up.prevent="onArrowUp"
        @keydown.enter.prevent="onEnter"
        @keydown.esc="closeDropdown"
        :placeholder="placeholder"
        class="w-full px-5 h-full rounded-tl-lg rounded-bl-lg placeholder:text-xs placeholder:font-rubik placeholder:text-[#A0A3BD] outline-none border-none focus:ring-0 focus:outline-none"
      >
      <button @click="clearSearch" type="button" v-if="query"
          class="text-sm text-red-500 fa-regular fa-circle-xmark mr-4"></button>
      <div
          class="flex-shrink-0 w-[38px] h-full text-center ltr:rounded-tr-lg ltr:rounded-br-lg rtl:rounded-tl-lg rtl:rounded-bl-lg bg-primary flex items-center justify-center">
          <i v-if="isLoading" class="fa-solid fa-spinner fa-spin text-white text-xs"></i>
          <i v-else class="lab lab-search-normal text-white"></i>
      </div>
    </div>

    <!-- Mobile Search Field -->
    <div v-else class="relative flex items-center w-full h-11 rounded-xl bg-[#F1F5F9] border-none overflow-hidden px-3.5">
      <i v-if="isLoading" class="fa-solid fa-spinner fa-spin text-gray-400 mr-2 text-sm"></i>
      <i v-else class="fa-solid fa-magnifying-glass text-gray-400 mr-2 text-sm"></i>
      <input 
        type="text" 
        v-model="query" 
        @input="onInput"
        @keydown.down.prevent="onArrowDown"
        @keydown.up.prevent="onArrowUp"
        @keydown.enter.prevent="onEnter"
        @keydown.esc="closeDropdown"
        :placeholder="placeholder"
        class="w-full text-sm bg-transparent border-none outline-none focus:ring-0 focus:outline-none placeholder:text-gray-400 text-gray-700 h-full"
      >
      <button @click="clearSearch" type="button" v-if="query"
          class="text-xs text-red-500 fa-regular fa-circle-xmark ml-2"></button>
    </div>

    <!-- Search Dropdown List -->
    <transition name="fade">
      <div v-if="isOpen && (results.length > 0 || isNoResults)" 
           class="absolute left-0 right-0 mt-1 bg-white border border-gray-200 rounded-xl shadow-2xl z-[9999] overflow-hidden max-h-[300px] flex flex-col transition-all duration-200">
        
        <div v-if="isNoResults" class="p-4 text-center text-sm text-gray-500 font-rubik flex flex-col items-center justify-center gap-2">
          <i class="fa-regular fa-face-frown text-lg text-gray-400"></i>
          <span>No matching items found</span>
        </div>

        <div v-else class="overflow-y-auto divide-y divide-gray-100 max-h-[290px] thin-scrolling">
          <div 
            v-for="(item, index) in results" 
            :key="item.id"
            @click="selectItem(item)"
            @mouseenter="selectedIndex = index"
            :class="[
              'flex items-center justify-between p-3 cursor-pointer transition-all duration-150',
              index === selectedIndex ? 'bg-primary-light/40 border-l-4 border-primary pl-2' : 'hover:bg-slate-50 border-l-4 border-transparent'
            ]"
          >
            <div class="flex items-center gap-3 overflow-hidden">
              <!-- Item Thumbnail -->
              <img 
                v-if="item.thumb || item.image" 
                :src="item.thumb || item.image" 
                class="w-9 h-9 rounded-lg object-cover bg-gray-50 border border-gray-100 flex-shrink-0"
              />
              <div class="flex flex-col overflow-hidden">
                <span class="text-sm font-bold text-gray-800 truncate" v-html="highlightText(item.name, query)"></span>
                <span class="text-[10px] text-gray-400 font-rubik">{{ item.category ? item.category.name : '' }}</span>
              </div>
            </div>
            
            <div class="flex items-center gap-2">
              <span class="text-xs font-semibold text-primary font-rubik">
                {{ formatPrice(item) }}
              </span>
              <span v-if="index === selectedIndex" class="text-[10px] text-white bg-primary px-1.5 py-0.5 rounded uppercase font-bold animate-pulse">
                Enter
              </span>
            </div>
          </div>
        </div>
      </div>
    </transition>
  </div>
</template>

<script setup>
import { ref, watch, onMounted, onUnmounted, computed } from 'vue';
import { useStore } from 'vuex';
import debounce from 'lodash/debounce';

const props = defineProps({
  branchId: {
    type: [Number, String],
    default: null
  },
  placeholder: {
    type: String,
    default: 'Search items...'
  },
  isMobile: {
    type: Boolean,
    default: false
  }
});

const emit = defineEmits(['item-selected']);

const store = useStore();

const query = ref('');
const results = ref([]);
const isLoading = ref(false);
const isOpen = ref(false);
const selectedIndex = ref(-1);
const searchContainer = ref(null);

const isNoResults = computed(() => {
  return query.value.trim().length > 0 && !isLoading.value && results.value.length === 0;
});

// Format item currency price using settings
const formatPrice = (item) => {
  const settings = store.getters['frontendSetting/lists'] || {};
  const price = item.offer && item.offer.length > 0 ? item.offer[0].currency_price : item.currency_price;
  return price;
};

// Highlight matching search text
const highlightText = (text, q) => {
  if (!q) return text;
  const escapedQuery = q.replace(/[-\/\\^$*+?.()|[\]{}]/g, '\\$&');
  const regex = new RegExp(`(${escapedQuery})`, 'gi');
  return text.replace(regex, '<mark class="bg-yellow-200 text-black rounded-sm px-0.5">$1</mark>');
};

// Search database/offline store using standard Vuex lists action
const performSearch = debounce(async (val) => {
  const searchVal = val.trim();
  if (!searchVal) {
    results.value = [];
    isLoading.value = false;
    isOpen.value = false;
    return;
  }

  isLoading.value = true;
  isOpen.value = true;
  selectedIndex.value = -1;

  try {
    const res = await store.dispatch('item/lists', {
      name: searchVal,
      branch_id: props.branchId,
      status: 5, // Active status in the system
      vuex: false // Directly fetch results without mutating the main items view
    });
    
    results.value = res.data && res.data.data ? res.data.data : [];
  } catch (error) {
    console.error('POS Item Search error:', error);
    results.value = [];
  } finally {
    isLoading.value = false;
  }
}, 200);

const onInput = (e) => {
  const val = e.target.value;
  if (!val.trim()) {
    results.value = [];
    isOpen.value = false;
    selectedIndex.value = -1;
  } else {
    performSearch(val);
  }
};

const clearSearch = () => {
  query.value = '';
  results.value = [];
  isOpen.value = false;
  selectedIndex.value = -1;
};

const selectItem = (item) => {
  emit('item-selected', item);
  clearSearch();
};

// Keyboard up/down selection and Enter submit
const onArrowDown = () => {
  if (!isOpen.value || results.value.length === 0) return;
  selectedIndex.value = (selectedIndex.value + 1) % results.value.length;
  scrollToSelected();
};

const onArrowUp = () => {
  if (!isOpen.value || results.value.length === 0) return;
  selectedIndex.value = (selectedIndex.value - 1 + results.value.length) % results.value.length;
  scrollToSelected();
};

const onEnter = () => {
  if (isOpen.value && selectedIndex.value >= 0 && selectedIndex.value < results.value.length) {
    selectItem(results.value[selectedIndex.value]);
  }
};

const closeDropdown = () => {
  isOpen.value = false;
  selectedIndex.value = -1;
};

const scrollToSelected = () => {
  setTimeout(() => {
    const activeEl = searchContainer.value?.querySelector('.bg-primary-light\\/40');
    if (activeEl) {
      activeEl.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }
  }, 10);
};

// Close dropdown if user clicks outside
const handleClickOutside = (event) => {
  if (searchContainer.value && !searchContainer.value.contains(event.target)) {
    closeDropdown();
  }
};

onMounted(() => {
  document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside);
});
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.15s ease, transform 0.15s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
  transform: translateY(-5px);
}

.thin-scrolling::-webkit-scrollbar {
  width: 4px;
}
.thin-scrolling::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 4px;
}
.thin-scrolling::-webkit-scrollbar-track {
  background: transparent;
}
</style>
