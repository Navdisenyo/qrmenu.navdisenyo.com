<template>
  <div class="flex gap-2 overflow-x-auto whitespace-nowrap py-3 px-4 bg-white border-b sticky top-[56px] z-30 scrollbar-none shadow-sm">
    <button
      v-for="tab in tabs"
      :key="tab.label"
      @click.prevent="handleTabClick(tab.status)"
      :class="isActive(tab.status) ? 'bg-black text-white' : 'bg-gray-100 text-gray-700'"
      class="px-4 py-2 rounded-full text-xs font-bold transition-colors focus:outline-none"
    >
      {{ tab.label }}
      <span v-if="tab.status === null">({{ orders.length }})</span>
      <span v-else>({{ getCount(tab.status) }})</span>
    </button>
  </div>
</template>

<script>
export default {
  name: "OrderStatusTabs",
  props: {
    activeStatus: {
      type: [Number, String, null],
      default: null,
    },
    orders: {
      type: Array,
      default: () => [],
    },
    enums: {
      type: Object,
      required: true,
    },
  },
  computed: {
    tabs() {
      return [
        { label: "All", status: null },
        { label: "New", status: this.enums.orderStatusEnum.PENDING },
        { label: "Accepted", status: this.enums.orderStatusEnum.ACCEPT },
        { label: "Preparing", status: this.enums.orderStatusEnum.PREPARING },
        { label: "Ready", status: this.enums.orderStatusEnum.PREPARED },
        { label: "Completed", status: this.enums.orderStatusEnum.DELIVERED },
        { label: "Cancelled", status: this.enums.orderStatusEnum.REJECTED },
      ];
    },
  },
  methods: {
    isActive(status) {
      if (this.activeStatus === null && status === null) return true;
      return Number(this.activeStatus) === Number(status);
    },
    getCount(status) {
      const s = Number(status);
      if (s === this.enums.orderStatusEnum.REJECTED) {
        // Cancelled count = Rejected + Canceled
        return this.orders.filter(
          (o) =>
            Number(o.status) === this.enums.orderStatusEnum.REJECTED ||
            Number(o.status) === this.enums.orderStatusEnum.CANCELED
        ).length;
      }
      return this.orders.filter((o) => Number(o.status) === s).length;
    },
    handleTabClick(status) {
      this.$emit("tab-click", status);
    },
  },
};
</script>

<style scoped>
.scrollbar-none::-webkit-scrollbar {
  display: none;
}
.scrollbar-none {
  -ms-overflow-style: none;
  scrollbar-width: none;
}
</style>
