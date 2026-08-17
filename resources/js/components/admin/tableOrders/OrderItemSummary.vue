<template>
  <div class="my-3 min-h-[48px] flex items-center">
    <p class="text-[16px] font-semibold text-gray-800 italic leading-relaxed line-clamp-2 w-full break-words">
      {{ itemsText }}
    </p>
  </div>
</template>

<script>
export default {
  name: "OrderItemSummary",
  props: {
    itemsText: {
      type: String,
      default: "Loading items...",
    },
  },
};
</script>

<style scoped>
.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style>
