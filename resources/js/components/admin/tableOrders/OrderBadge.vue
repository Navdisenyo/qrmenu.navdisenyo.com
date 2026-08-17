<template>
  <span
    :style="{ backgroundColor: badgeBgColor }"
    :class="[textColor, 'text-[12px] font-bold px-3 py-1 rounded-full uppercase tracking-wider']"
  >
    {{ label }}
  </span>
</template>

<script>
export default {
  name: "OrderBadge",
  props: {
    status: {
      type: [Number, String],
      required: true,
    },
    enums: {
      type: Object,
      required: true,
    },
  },
  computed: {
    label() {
      const s = Number(this.status);
      if (s === this.enums.orderStatusEnum.PENDING) return "NEW";
      if (s === this.enums.orderStatusEnum.ACCEPT) return "ACCEPTED";
      if (s === this.enums.orderStatusEnum.PREPARING) return "PREPARING";
      if (s === this.enums.orderStatusEnum.PREPARED) return "READY";
      if (s === this.enums.orderStatusEnum.DELIVERED) return "COMPLETED";
      if (s === this.enums.orderStatusEnum.CANCELED) return "CANCELLED";
      if (s === this.enums.orderStatusEnum.REJECTED) return "REJECTED";
      return "UNKNOWN";
    },
    badgeBgColor() {
      const s = Number(this.status);
      if (s === this.enums.orderStatusEnum.PENDING) return "#0F172A";
      if (s === this.enums.orderStatusEnum.ACCEPT) return "#FACC15";
      if (s === this.enums.orderStatusEnum.PREPARING) return "#F97316";
      if (s === this.enums.orderStatusEnum.PREPARED) return "#22C55E";
      if (s === this.enums.orderStatusEnum.DELIVERED) return "#6B7280";
      if (s === this.enums.orderStatusEnum.CANCELED || s === this.enums.orderStatusEnum.REJECTED) return "#EF4444";
      return "#E5E7EB";
    },
    textColor() {
      const s = Number(this.status);
      if (s === this.enums.orderStatusEnum.ACCEPT) return "text-black";
      return "text-white";
    }
  },
};
</script>
