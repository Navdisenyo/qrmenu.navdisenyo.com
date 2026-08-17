<template>
  <div class="flex items-center gap-3 w-full mt-4">
    <!-- View Button (Eye) -->
    <button
      type="button"
      @click="$emit('view')"
      class="flex-1 h-[52px] rounded-[12px] bg-blue-50 text-blue-600 flex items-center justify-center transition-all duration-200 active:scale-95 hover:bg-blue-100 focus:outline-none"
      title="View Details"
    >
      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-6 h-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
      </svg>
    </button>

    <!-- Accept / Paid & Close Button (Check) -->
    <button
      v-if="showCheckButton"
      type="button"
      @click="handleCheckAction"
      :class="checkButtonClass"
      class="flex-1 h-[52px] rounded-[12px] flex items-center justify-center transition-all duration-200 active:scale-95 focus:outline-none"
      :title="checkButtonTitle"
    >
      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" class="w-6 h-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
      </svg>
    </button>

    <!-- Reject Button (XMark) -->
    <button
      v-if="showRejectButton"
      type="button"
      @click="$emit('reject')"
      class="flex-1 h-[52px] rounded-[12px] bg-rose-50 text-rose-500 flex items-center justify-center transition-all duration-200 active:scale-95 hover:bg-rose-100 focus:outline-none"
      title="Reject Order"
    >
      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" class="w-6 h-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
      </svg>
    </button>

    <!-- Print Button (Printer) -->
    <button
      type="button"
      @click="$emit('print')"
      class="flex-1 h-[52px] rounded-[12px] bg-amber-50 text-amber-500 flex items-center justify-center transition-all duration-200 active:scale-95 hover:bg-amber-100 focus:outline-none"
      title="Print KDS"
    >
      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-6 h-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.615 0-1.101-.486-1.12-1.102L5.89 18m11.77 0H6.34M12 9h.008v.008H12V9Zm2.25 0h.008v.008H14.25V9Zm-4.5 0H9.75v.008H9.75V9Zm-3.115 2.25h13.23a1.245 1.245 0 0 0 1.238-1.238V7.21a1.245 1.245 0 0 0-1.238-1.238H4.635a1.245 1.245 0 0 0-1.238 1.238v2.802a1.245 1.245 0 0 0 1.238 1.238Z" />
      </svg>
    </button>

    <!-- Invoice Button (Receipt) -->
    <button
      type="button"
      @click="$emit('invoice')"
      class="flex-1 h-[52px] rounded-[12px] bg-gray-100 text-gray-600 flex items-center justify-center transition-all duration-200 active:scale-95 hover:bg-gray-200 focus:outline-none"
      title="Print Invoice"
    >
      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-6 h-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5A3.375 3.375 0 0 0 10.125 2.25H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
      </svg>
    </button>
  </div>
</template>

<script>
export default {
  name: "OrderActionButtons",
  props: {
    order: {
      type: Object,
      required: true,
    },
    enums: {
      type: Object,
      required: true,
    },
  },
  computed: {
    isPending() {
      return Number(this.order.status) === this.enums.orderStatusEnum.PENDING;
    },
    showCheckButton() {
      // Show accept for PENDING
      if (this.isPending) return true;

      // For other statuses, show Paid & Close if not already paid, and not canceled/rejected
      const isPaid = Number(this.order.payment_status) === this.enums.paymentStatusEnum.PAID;
      const isCanceled = Number(this.order.status) === this.enums.orderStatusEnum.CANCELED;
      const isRejected = Number(this.order.status) === this.enums.orderStatusEnum.REJECTED;

      return !isPaid && !isCanceled && !isRejected;
    },
    showRejectButton() {
      const isCanceled = Number(this.order.status) === this.enums.orderStatusEnum.CANCELED;
      const isRejected = Number(this.order.status) === this.enums.orderStatusEnum.REJECTED;
      const isDelivered = Number(this.order.status) === this.enums.orderStatusEnum.DELIVERED;

      return !isCanceled && !isRejected && !isDelivered;
    },
    checkButtonClass() {
      if (this.isPending) {
        return "bg-amber-50 text-amber-500 hover:bg-amber-100";
      }
      return "bg-emerald-50 text-emerald-500 hover:bg-emerald-100";
    },
    checkButtonTitle() {
      return this.isPending ? "Accept Order" : "Paid & Close";
    },
  },
  methods: {
    handleCheckAction() {
      if (this.isPending) {
        this.$emit("accept");
      } else {
        this.$emit("paid-and-close");
      }
    },
  },
};
</script>
