<template>
  <div
    :class="[
      flashClass,
      'bg-white rounded-[18px] shadow-sm p-4 mb-3 border-l-[5px] relative overflow-hidden transition-all duration-200 hover:scale-[1.01] hover:shadow-md'
    ]"
    :style="{ borderLeftColor: statusColor }"
  >
    <!-- Card Header: Row 1 -->
    <div class="flex justify-between items-start mb-2">
      <!-- Order Number & Badge -->
      <div class="flex items-center gap-2">
        <span class="text-[28px] font-bold text-gray-900 leading-none">#{{ order.order_serial_no }}</span>
        <OrderBadge :status="order.status" :enums="enums" />
      </div>

      <!-- Time & Price -->
      <div class="text-right">
        <!-- Time Info -->
        <div :class="[timeInfo.color, 'text-[14px] flex items-center justify-end gap-1 font-semibold']">
          <!-- Double Check SVG for Ready -->
          <svg
            v-if="timeInfo.icon === 'check'"
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
            viewBox="0 0 24 24"
            stroke-width="3"
            stroke="currentColor"
            class="w-4 h-4"
          >
            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5m-13.5 0 6 6 9-13.5" />
          </svg>
          <!-- Clock SVG for others -->
          <svg
            v-else
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
            viewBox="0 0 24 24"
            stroke-width="2.5"
            stroke="currentColor"
            class="w-4 h-4"
          >
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
          </svg>
          <span>{{ timeInfo.text }}</span>
        </div>

        <!-- Price -->
        <div class="text-[30px] font-bold text-gray-900 leading-none mt-1">
          {{ order.total_currency_price }}
        </div>
      </div>
    </div>

    <!-- Second Row: Table Number -->
    <div class="text-[18px] font-medium text-gray-500 -mt-1 mb-2">
      {{ tableName }}
    </div>

    <!-- Items Section with Dashed Border -->
    <div class="pl-4 border-l border-dashed border-gray-300 py-1 my-3">
      <OrderItemSummary :itemsText="itemsText" />
    </div>

    <!-- Actions Section -->
    <OrderActionButtons
      :order="order"
      :enums="enums"
      @view="$emit('view', order)"
      @accept="triggerAccept"
      @reject="triggerReject"
      @print="$emit('print', order)"
      @invoice="$emit('invoice', order)"
      @paid-and-close="triggerPaidAndClose"
    />
  </div>
</template>

<script>
import OrderBadge from "./OrderBadge.vue";
import OrderItemSummary from "./OrderItemSummary.vue";
import OrderActionButtons from "./OrderActionButtons.vue";

export default {
  name: "OrderCard",
  components: {
    OrderBadge,
    OrderItemSummary,
    OrderActionButtons,
  },
  props: {
    order: {
      type: Object,
      required: true,
    },
    enums: {
      type: Object,
      required: true,
    },
    itemsText: {
      type: String,
      default: "Loading items...",
    },
  },
  data() {
    return {
      flash: null, // 'green' or 'red'
    };
  },
  computed: {
    tableName() {
      if (this.order.table_name) {
        return `Table ${this.order.table_name}`;
      }
      return this.enums.orderTypeEnumArray[this.order.order_type] || "Dining Table";
    },
    statusColor() {
      const s = Number(this.order.status);
      if (s === this.enums.orderStatusEnum.PENDING) return "#3B82F6"; // Blue
      if (s === this.enums.orderStatusEnum.ACCEPT) return "#FACC15"; // Yellow
      if (s === this.enums.orderStatusEnum.PREPARING) return "#F97316"; // Orange
      if (s === this.enums.orderStatusEnum.PREPARED) return "#22C55E"; // Green
      if (s === this.enums.orderStatusEnum.DELIVERED) return "#9CA3AF"; // Gray
      return "#EF4444"; // Rejected / Canceled (Red)
    },
    flashClass() {
      if (this.flash === "green") return "flash-green";
      if (this.flash === "red") return "flash-red";
      return "";
    },
    timeInfo() {
      const s = Number(this.order.status);
      const rawTime = this.timeAgo(this.order.order_datetime);
      const minutesOnly = rawTime.replace(" ago", "");

      if (s === this.enums.orderStatusEnum.PREPARED) {
        return {
          text: `Ready ${minutesOnly}`,
          color: "text-emerald-600",
          icon: "check",
        };
      } else if (s === this.enums.orderStatusEnum.PREPARING) {
        return {
          text: rawTime,
          color: "text-amber-500",
          icon: "clock",
        };
      } else {
        return {
          text: rawTime,
          color: "text-gray-500",
          icon: "clock",
        };
      }
    },
  },
  methods: {
    timeAgo(datetimeString) {
      if (!datetimeString) return "";
      try {
        const parts = datetimeString.split(" ");
        if (parts.length >= 2) {
          const dateParts = parts[0].split("-");
          const timeParts = parts[1].split(":");
          let hour = parseInt(timeParts[0]);
          const minute = parseInt(timeParts[1]);
          const ampm = parts[2] ? parts[2].toLowerCase() : "";
          if (ampm === "pm" && hour < 12) hour += 12;
          if (ampm === "am" && hour === 12) hour = 0;

          const day = parseInt(dateParts[0]);
          const month = parseInt(dateParts[1]) - 1;
          const year = parseInt(dateParts[2]);

          const date = new Date(year, month, day, hour, minute);
          const diffMs = new Date() - date;
          const diffMins = Math.floor(diffMs / 60000);
          if (diffMins < 1) return "00m ago";
          if (diffMins < 10) return `0${diffMins}m ago`;
          if (diffMins < 60) return `${diffMins}m ago`;
          const diffHours = Math.floor(diffMins / 60);
          if (diffHours < 24) return `${diffHours}h ago`;
          return parts[0];
        }
        return datetimeString;
      } catch (e) {
        return datetimeString;
      }
    },
    triggerAccept() {
      this.flash = "green";
      setTimeout(() => {
        this.flash = null;
        this.$emit("accept", this.order);
      }, 200);
    },
    triggerReject() {
      this.flash = "red";
      setTimeout(() => {
        this.flash = null;
        this.$emit("reject", this.order);
      }, 200);
    },
    triggerPaidAndClose() {
      this.flash = "green";
      setTimeout(() => {
        this.flash = null;
        this.$emit("paid-and-close", this.order);
      }, 200);
    },
  },
};
</script>

<style scoped>
.flash-green {
  background-color: rgba(34, 197, 94, 0.15) !important;
}
.flash-red {
  background-color: rgba(239, 68, 68, 0.15) !important;
}
</style>
