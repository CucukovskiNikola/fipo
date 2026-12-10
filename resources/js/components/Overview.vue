<template>
  <div v-if="isActive">
    <!-- Hero: search first -->
    <section class="mx-auto max-w-6xl px-4 pb-10 pt-10 md:px-6 md:pb-16 md:pt-16">
      <div class="grid items-end gap-10 lg:grid-cols-[1.15fr_1fr] lg:gap-14">
        <div>
          <p class="mb-4 text-sm font-medium text-street">
            {{ trans("home.hero_eyebrow") }}
          </p>
          <h1
            class="font-display text-[2.9rem] font-bold uppercase leading-[0.92] tracking-[-0.01em] text-ink md:text-[4.6rem]"
          >
            {{ trans("home.hero_title") }}
          </h1>
          <p class="mt-5 max-w-md text-lg text-muted-ink">
            {{ trans("home.hero_subtitle") }}
          </p>

          <!-- Search -->
          <form class="mt-8" role="search" @submit.prevent>
            <label for="partner-search" class="mb-2 block text-sm font-medium text-ink">
              {{ trans("home.search_label") }}
            </label>
            <div class="relative">
              <svg
                class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-muted-ink"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
              >
                <circle cx="11" cy="11" r="7" stroke-width="2" />
                <path d="m20 20-3.5-3.5" stroke-width="2" stroke-linecap="round" />
              </svg>
              <input
                id="partner-search"
                v-model="searchTerm"
                type="search"
                autocomplete="off"
                :placeholder="trans('home.search_hint')"
                class="focus-ring h-14 w-full rounded-xl border-2 border-ink bg-white pl-12 pr-4 text-base text-ink placeholder:text-muted-ink/80"
              />
            </div>
          </form>
        </div>

        <!-- Signature: town sign as city picker -->
        <div class="mx-auto w-full max-w-[460px] lg:mx-0 lg:justify-self-end">
          <div class="ortsschild">
            <div class="ortsschild__inner">
              <p class="font-display text-sm font-semibold uppercase tracking-[0.18em]">
                {{ trans("home.sign_top") }}
              </p>
              <p
                class="font-display mt-1 break-words text-[2.6rem] font-bold leading-[0.95] md:text-[3.8rem]"
                aria-live="polite"
              >
                {{ selectedCity || trans("home.all_germany") }}
              </p>
              <p class="mt-3 flex items-center justify-center gap-1.5 text-sm font-medium">
                {{ trans("home.change_city") }}
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="m6 9 6 6 6-6" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
              </p>
            </div>
            <label class="sr-only" for="city-select">{{ trans("home.choose_city") }}</label>
            <select
              id="city-select"
              v-model="selectedCity"
              class="absolute inset-0 h-full w-full cursor-pointer opacity-0"
            >
              <option value="">{{ trans("home.all_germany") }}</option>
              <option v-for="city in cities" :key="city" :value="city">{{ city }}</option>
            </select>
          </div>
          <div class="ortsschild__posts hidden lg:flex" aria-hidden="true">
            <span></span><span></span>
          </div>
        </div>
      </div>
    </section>

    <!-- Results -->
    <section class="border-t border-line bg-white">
      <div class="mx-auto max-w-6xl px-4 py-8 md:px-6 md:py-12">
        <!-- Category chips -->
        <div
          v-if="availableCategories.length"
          class="-mx-4 mb-8 flex gap-2 overflow-x-auto px-4 pb-1 md:mx-0 md:flex-wrap md:px-0"
          role="group"
          :aria-label="trans('home.categories')"
        >
          <button
            type="button"
            class="focus-ring shrink-0 rounded-full border px-4 py-2 text-sm font-medium transition-colors"
            :class="chipClass(selectedCategory === '')"
            :aria-pressed="selectedCategory === ''"
            @click="selectedCategory = ''"
          >
            {{ trans("home.all") }}
          </button>
          <button
            v-for="cat in availableCategories"
            :key="cat.id"
            type="button"
            class="focus-ring shrink-0 rounded-full border px-4 py-2 text-sm font-medium transition-colors"
            :class="chipClass(selectedCategory === cat.id)"
            :aria-pressed="selectedCategory === cat.id"
            @click="selectedCategory = selectedCategory === cat.id ? '' : cat.id"
          >
            <span v-if="cat.icon" aria-hidden="true" class="mr-1">{{ cat.icon }}</span>{{ cat.name }}
          </button>
        </div>

        <div class="mb-5 flex items-baseline justify-between gap-4">
          <h2 class="font-display text-2xl font-bold uppercase text-ink md:text-3xl">
            <template v-if="loading">{{ trans("home.loading") }}</template>
            <template v-else-if="selectedCity">
              {{ trans(totalPartners === 1 ? "home.results_in_city_one" : "home.results_in_city", { total: String(totalPartners), city: selectedCity }) }}
            </template>
            <template v-else>
              {{ trans(totalPartners === 1 ? "home.results_count_one" : "home.results_count", { total: String(totalPartners) }) }}
            </template>
          </h2>
          <button
            v-if="hasActiveFilters"
            type="button"
            class="focus-ring shrink-0 rounded text-sm font-medium text-street underline-offset-4 hover:underline"
            @click="resetFilters"
          >
            {{ trans("home.clear_search") }}
          </button>
        </div>

        <div v-if="loading" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
          <div v-for="n in 6" :key="n" class="animate-pulse overflow-hidden rounded-2xl border border-line">
            <div class="aspect-[4/3] bg-paper"></div>
            <div class="space-y-3 p-5">
              <div class="h-3 w-20 rounded bg-paper"></div>
              <div class="h-6 w-3/4 rounded bg-paper"></div>
              <div class="h-4 w-full rounded bg-paper"></div>
            </div>
          </div>
        </div>

        <template v-else-if="partners.length">
          <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <li v-for="(partner, index) in partners" :key="partner.id">
              <PartnerCard :partner="partner" :index="index" />
            </li>
          </ul>

          <div v-if="hasMore" class="mt-10 text-center">
            <button
              type="button"
              class="focus-ring rounded-full border-2 border-ink px-8 py-3 text-sm font-semibold text-ink transition-colors hover:bg-ink hover:text-white disabled:opacity-50"
              :disabled="loadingMore"
              @click="loadMorePartners"
            >
              {{ loadingMore ? trans("home.loading") : `${trans("home.load_more")} (${totalPartners - partners.length})` }}
            </button>
          </div>
        </template>

        <div v-else class="rounded-2xl border border-dashed border-line px-6 py-14 text-center">
          <p class="font-display text-2xl font-bold uppercase text-ink">
            {{ hasActiveFilters ? trans("home.no_results_title") : trans("home.empty_title") }}
          </p>
          <p class="mt-2 text-muted-ink">
            {{ hasActiveFilters ? trans("home.no_results_text") : trans("home.empty_text") }}
          </p>
          <button
            v-if="hasActiveFilters"
            type="button"
            class="focus-ring mt-6 rounded-full bg-ink px-6 py-2.5 text-sm font-semibold text-white"
            @click="resetFilters"
          >
            {{ trans("home.clear_search") }}
          </button>
          <button
            v-else
            type="button"
            class="focus-ring mt-6 rounded-full bg-ink px-6 py-2.5 text-sm font-semibold text-white"
            @click="$emit('navigate-to-contact')"
          >
            {{ trans("home.biz_cta") }}
          </button>
        </div>
      </div>
    </section>

    <!-- For business owners -->
    <section class="bg-street text-white">
      <div class="mx-auto grid max-w-6xl gap-10 px-4 py-14 md:grid-cols-2 md:px-6 md:py-20">
        <div>
          <p class="mb-3 text-sm font-medium text-white/75">{{ trans("home.biz_eyebrow") }}</p>
          <h2 class="font-display text-4xl font-bold uppercase leading-[0.95] md:text-5xl">
            {{ trans("home.biz_title") }}
          </h2>
          <p class="mt-5 max-w-md text-white/85">{{ trans("home.biz_text") }}</p>
          <div class="mt-8 flex flex-wrap items-center gap-3">
            <button
              type="button"
              class="rounded-full bg-white px-6 py-3 text-sm font-semibold text-ink transition-colors hover:bg-sign focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-white"
              @click="$emit('navigate-to-contact')"
            >
              {{ trans("home.biz_cta") }}
            </button>
            <button
              type="button"
              class="rounded-full px-4 py-3 text-sm font-semibold text-white underline-offset-4 hover:underline focus-visible:outline-3 focus-visible:outline-white"
              @click="$emit('navigate-to-about')"
            >
              {{ trans("home.biz_more") }}
            </button>
          </div>
        </div>
        <ul class="space-y-px self-center overflow-hidden rounded-2xl bg-white/15">
          <li
            v-for="key in ['biz_point_1', 'biz_point_2', 'biz_point_3']"
            :key="key"
            class="flex items-start gap-3 bg-street-dark/60 px-5 py-4"
          >
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-sign" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path d="m5 12 5 5 9-10" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span>{{ trans(`home.${key}`) }}</span>
          </li>
        </ul>
      </div>
    </section>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from "vue";
import PartnerCard from "./PartnerCard.vue";
import { useTranslations } from "@/composables/useTranslations";
import { useCategories } from "@/composables/useCategories";

defineProps({
  isActive: Boolean,
});
defineEmits(["navigate-to-contact", "navigate-to-about"]);

const { trans } = useTranslations();
const { categories: allCategoryDefs } = useCategories();

const partners = ref([]);
const searchTerm = ref("");
const selectedCategory = ref("");
const selectedCity = ref("");
const categoryIds = ref([]);
const cities = ref([]);
const loading = ref(false);
const loadingMore = ref(false);
const currentPage = ref(1);
const hasMore = ref(false);
const totalPartners = ref(0);

// Only show chips for categories that actually have partners
const availableCategories = computed(() =>
  categoryIds.value.map((id) => {
    const def = allCategoryDefs.value.find((c) => c.id === id);
    if (def) return def;
    const name = String(id).replace(/[_-]+/g, " ");
    return { id, name: name.charAt(0).toUpperCase() + name.slice(1), icon: "" };
  })
);

const hasActiveFilters = computed(
  () => !!(searchTerm.value || selectedCategory.value || selectedCity.value)
);

const chipClass = (active) =>
  active
    ? "border-ink bg-ink text-white"
    : "border-line bg-white text-ink hover:border-ink";

const fetchPartners = async (reset = true) => {
  if (reset) {
    loading.value = true;
    currentPage.value = 1;
  } else {
    loadingMore.value = true;
  }

  try {
    const params = new URLSearchParams();
    if (searchTerm.value) params.append("search", searchTerm.value);
    if (selectedCategory.value) params.append("categories[]", selectedCategory.value);
    if (selectedCity.value) params.append("cities[]", selectedCity.value);
    params.append("page", String(currentPage.value));
    params.append("per_page", "9");

    const response = await fetch(`/api/partners?${params.toString()}`);
    const data = await response.json();

    partners.value = reset ? data.data : [...partners.value, ...data.data];
    hasMore.value = data.has_more;
    totalPartners.value = data.total;

    // Keep the full lists from the first unfiltered load
    if (!categoryIds.value.length && data.categories) categoryIds.value = data.categories;
    if (!cities.value.length && data.cities) cities.value = [...data.cities].sort();
  } catch (error) {
    console.error("Error fetching partners:", error);
  } finally {
    loading.value = false;
    loadingMore.value = false;
  }
};

const loadMorePartners = async () => {
  if (!hasMore.value || loadingMore.value) return;
  currentPage.value += 1;
  await fetchPartners(false);
};

let searchTimeout;
watch(searchTerm, () => {
  clearTimeout(searchTimeout);
  searchTimeout = setTimeout(() => fetchPartners(true), 300);
});

watch([selectedCategory, selectedCity], () => fetchPartners(true));

onMounted(async () => {
  // First load is unfiltered so the city and category lists are complete
  await fetchPartners(true);
  const city = new URLSearchParams(window.location.search).get("city");
  if (city) selectedCity.value = city;
});

const resetFilters = () => {
  searchTerm.value = "";
  selectedCategory.value = "";
  selectedCity.value = "";
};
</script>
