<template>
  <Link
    :href="partnerUrl"
    class="focus-ring group flex h-full flex-col overflow-hidden rounded-2xl border border-line bg-white transition-[border-color,box-shadow,transform] duration-200 hover:-translate-y-0.5 hover:border-ink hover:shadow-[0_18px_40px_-28px_rgb(20_24_33/0.6)]"
  >
    <div class="relative aspect-[4/3] overflow-hidden bg-paper">
      <img
        v-if="displayImage"
        :src="displayImage"
        :alt="partner.title"
        class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
        :loading="isAboveFold ? 'eager' : 'lazy'"
        decoding="async"
        width="400"
        height="300"
        :fetchpriority="isAboveFold ? 'high' : 'low'"
        @error="handleImageError"
      />
      <div
        v-else
        class="flex h-full w-full items-center justify-center text-5xl"
        role="img"
        :aria-label="categoryInfo.name"
      >
        {{ categoryInfo.icon }}
      </div>
    </div>

    <div class="flex flex-1 flex-col p-5">
      <div class="flex items-center justify-between gap-2">
        <span class="font-display text-xs font-semibold uppercase tracking-[0.14em] text-street">
          {{ categoryInfo.name }}
        </span>
        <span v-if="isTranslatingDescription" class="text-xs text-muted-ink">…</span>
      </div>

      <h3 class="font-display mt-1.5 line-clamp-2 text-2xl font-bold leading-tight text-ink">
        {{ partner.title }}
      </h3>

      <p class="mt-2 line-clamp-2 text-sm text-muted-ink">
        <span v-if="displayDescription || !shouldTranslate">{{ displayDescription }}</span>
        <span v-else-if="isTranslatingDescription" class="block animate-pulse space-y-1.5" aria-hidden="true">
          <span class="block h-3.5 w-full rounded bg-paper"></span>
          <span class="block h-3.5 w-4/5 rounded bg-paper"></span>
        </span>
      </p>

      <p class="mt-auto flex items-center gap-1.5 pt-4 text-sm font-medium text-ink">
        <svg class="h-4 w-4 text-muted-ink" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657 13.414 20.9a2 2 0 0 1-2.827 0l-4.244-4.243a8 8 0 1 1 11.314 0z" />
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 1 1-6 0 3 3 0 0 1 6 0z" />
        </svg>
        {{ partner.city }}<span v-if="partner.zip_code" class="text-muted-ink">, {{ partner.zip_code }}</span>
      </p>
    </div>
  </Link>
</template>

<script setup>
import { computed } from "vue";
import { usePage, Link } from "@inertiajs/vue3";
import { useCategories } from "@/composables/useCategories";
import { usePartnerTranslation } from "@/composables/usePartnerTranslation";
import { getLocalizedPartnerUrl } from "@/lib/utils";

const props = defineProps({
  partner: Object,
  enableTranslation: {
    type: Boolean,
    default: false,
  },
  index: {
    type: Number,
    default: 0,
  },
});

// Get current page data to access locale
const page = usePage();

// Categories composable
const { categories, getCategoryName } = useCategories();

// Translation composable with shared logic
const { 
  displayDescription, 
  shouldTranslate, 
  isTranslatingDescription 
} = usePartnerTranslation({
  partner: props.partner,
  enableTranslation: props.enableTranslation,
  priority: 'normal',
  contextPrefix: 'card'
});

// Determine if this card is above the fold (first 4-6 cards typically)
const isAboveFold = computed(() => {
  return props.index < 6; // Assume first 6 cards are above fold
});

const categoryInfo = computed(() => {
  const category = categories.value.find(
    (cat) => cat.id === props.partner.category
  );
  
  // Categories are already localized through Laravel translations
  const name = category ? category.name : props.partner.category;

  return category ? { icon: category.icon, name } : { icon: "📍", name };
});

const displayImage = computed(() => {
  if (props.partner.images && props.partner.images.length > 0) {
    return `/storage/${props.partner.images[0].path}`;
  }
  if (props.partner.image) {
    return props.partner.image.startsWith("http")
      ? props.partner.image
      : `/storage/${props.partner.image}`;
  }
  return null;
});

const handleImageError = (event) => {
  event.target.style.display = "none";
};

const partnerUrl = computed(() =>
  getLocalizedPartnerUrl(
    props.partner.id,
    props.partner.title,
    page.props.locale || "de"
  )
);
</script>
