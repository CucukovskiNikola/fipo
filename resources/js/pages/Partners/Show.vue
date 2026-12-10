<template>
  <Head>
    <title>{{ meta?.title || `${partner.title} – findemich` }}</title>
    <meta
      name="description"
      :content="
        meta?.description ||
        `${partner.title} – ${categoryInfo.name} in ${partner?.city}. Adresse, Beschreibung und Wegbeschreibung auf findemich.`
      "
    />
    <link v-if="images.length" rel="preload" as="image" :href="images[0]" />
  </Head>

  <div class="site-light min-h-screen">
    <Navbar :activeSection="''" @change-section="handleNavigation" />

    <main>
      <!-- Breadcrumb -->
      <nav class="mx-auto max-w-6xl px-4 pt-6 md:px-6" aria-label="Breadcrumb">
        <ol class="flex flex-wrap items-center gap-2 text-sm text-muted-ink">
          <li>
            <Link :href="homeUrl" class="focus-ring rounded font-medium text-ink hover:text-street">
              ← {{ trans("home.all_businesses") }}
            </Link>
          </li>
          <li aria-hidden="true">/</li>
          <li>
            <Link :href="cityUrl" class="focus-ring rounded hover:text-ink">{{ partner.city }}</Link>
          </li>
        </ol>
      </nav>

      <!-- Top: gallery + key facts -->
      <section class="mx-auto grid max-w-6xl gap-8 px-4 pb-12 pt-6 md:px-6 lg:grid-cols-[1.25fr_1fr] lg:gap-12">
        <div>
          <div class="relative aspect-[3/2] overflow-hidden rounded-2xl bg-white ring-1 ring-line">
            <img
              v-if="images.length && !imageFailed"
              :src="images[currentImageIndex]"
              :alt="partner.title"
              class="h-full w-full object-cover"
              loading="eager"
              fetchpriority="high"
              width="900"
              height="600"
              @error="imageFailed = true"
            />
            <div v-else class="flex h-full w-full flex-col items-center justify-center gap-2 text-muted-ink">
              <span class="text-6xl" aria-hidden="true">{{ categoryInfo.icon }}</span>
              <span class="text-sm">{{ trans("home.no_photos") }}</span>
            </div>
            <span
              v-if="images.length > 1"
              class="absolute bottom-3 right-3 rounded-full bg-ink/80 px-3 py-1 text-xs font-medium text-white"
            >
              {{ trans("home.photo_of", { n: String(currentImageIndex + 1), total: String(images.length) }) }}
            </span>
          </div>

          <div v-if="images.length > 1" class="mt-3 flex gap-2 overflow-x-auto pb-1">
            <button
              v-for="(src, index) in images"
              :key="src"
              type="button"
              class="focus-ring h-16 w-20 shrink-0 overflow-hidden rounded-lg ring-2 transition"
              :class="currentImageIndex === index ? 'ring-ink' : 'ring-transparent opacity-70 hover:opacity-100'"
              :aria-label="trans('home.show_photo', { n: String(index + 1) })"
              :aria-current="currentImageIndex === index ? 'true' : undefined"
              @click="selectImage(index)"
            >
              <img :src="src" alt="" class="h-full w-full object-cover" loading="lazy" width="80" height="64" />
            </button>
          </div>
        </div>

        <div class="flex flex-col">
          <p class="font-display text-sm font-semibold uppercase tracking-[0.16em] text-street">
            <span aria-hidden="true" class="mr-1">{{ categoryInfo.icon }}</span>{{ categoryInfo.name }}
          </p>
          <h1 class="font-display mt-2 text-[2.6rem] font-bold uppercase leading-[0.95] text-ink md:text-[3.6rem]">
            {{ partner.title }}
          </h1>

          <dl class="mt-6 divide-y divide-line border-y border-line">
            <div class="flex items-baseline justify-between gap-4 py-3">
              <dt class="text-sm text-muted-ink">{{ trans("common.address") }}</dt>
              <dd class="text-right font-medium text-ink">{{ partner.zip_code }} {{ partner.city }}</dd>
            </div>
            <div v-if="partner.name_of_owner" class="flex items-baseline justify-between gap-4 py-3">
              <dt class="text-sm text-muted-ink">{{ trans("common.owner") }}</dt>
              <dd class="text-right font-medium text-ink">{{ partner.name_of_owner }}</dd>
            </div>
          </dl>

          <div class="mt-6 flex flex-wrap gap-3">
            <a
              v-if="hasCoords"
              :href="directionsUrl"
              target="_blank"
              rel="noopener"
              class="focus-ring inline-flex items-center gap-2 rounded-full bg-ink px-6 py-3 text-sm font-semibold text-white transition-colors hover:bg-ink/85"
            >
              <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M3 11 21 3l-8 18-2-8-8-2Z" stroke-width="2" stroke-linejoin="round" />
              </svg>
              {{ trans("common.get_directions") }}
            </a>
            <a
              v-if="hasCoords"
              href="#standort"
              class="focus-ring inline-flex items-center rounded-full border-2 border-ink px-6 py-3 text-sm font-semibold text-ink transition-colors hover:bg-ink hover:text-white"
            >
              {{ trans("home.see_on_map") }}
            </a>
          </div>
        </div>
      </section>

      <!-- About -->
      <section class="border-t border-line bg-white">
        <div class="mx-auto max-w-6xl px-4 py-12 md:px-6 md:py-16">
          <h2 class="font-display text-2xl font-bold uppercase text-ink md:text-3xl">
            {{ trans("common.about_this_business") }}
          </h2>
          <div class="mt-4 max-w-2xl text-lg leading-relaxed text-ink/85">
            <p v-if="displayDescription || !shouldTranslate" class="whitespace-pre-line">{{ displayDescription }}</p>
            <div v-else-if="isTranslatingDescription" class="animate-pulse space-y-2" aria-hidden="true">
              <div class="h-5 w-full rounded bg-paper"></div>
              <div class="h-5 w-11/12 rounded bg-paper"></div>
              <div class="h-5 w-4/5 rounded bg-paper"></div>
            </div>
          </div>
        </div>
      </section>

      <!-- Location -->
      <section v-if="hasCoords" id="standort" class="scroll-mt-20 border-t border-line">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-12 md:px-6 md:py-16 lg:grid-cols-[1fr_320px]">
          <div class="h-[360px] overflow-hidden rounded-2xl ring-1 ring-line md:h-[440px]">
            <div ref="mapContainer" class="h-full w-full"></div>
          </div>

          <div>
            <h2 class="font-display text-2xl font-bold uppercase text-ink md:text-3xl">
              {{ trans("common.location") }}
            </h2>
            <div class="ortsschild mt-5">
              <div class="ortsschild__inner !py-4">
                <p class="font-display text-[2rem] font-bold leading-none">{{ partner.city }}</p>
                <p class="font-display mt-1 text-sm font-semibold uppercase tracking-[0.18em]">
                  {{ partner.zip_code }}
                </p>
              </div>
            </div>
            <a
              :href="directionsUrl"
              target="_blank"
              rel="noopener"
              class="focus-ring mt-6 inline-flex rounded text-sm font-semibold text-street underline-offset-4 hover:underline"
            >
              {{ trans("common.open_in_google_maps") }} ↗
            </a>
            <div class="mt-8 border-t border-line pt-6">
              <Link
                :href="cityUrl"
                class="focus-ring inline-flex items-center gap-2 rounded-full border-2 border-ink px-5 py-2.5 text-sm font-semibold text-ink transition-colors hover:bg-ink hover:text-white"
              >
                {{ trans("home.more_in_city", { city: partner.city }) }} →
              </Link>
            </div>
          </div>
        </div>
      </section>
    </main>

    <Footer @navigate-to="handleNavigation" />
  </div>
</template>

<script setup>
import { computed, ref, onMounted, onUnmounted } from "vue";
import { router, Head, Link, usePage } from "@inertiajs/vue3";
import Navbar from "@/components/Navbar.vue";
import Footer from "@/components/Footer.vue";
import { useCategories } from "@/composables/useCategories";
import { useTranslations } from "@/composables/useTranslations";
import { usePartnerTranslation } from "@/composables/usePartnerTranslation";
import L from "leaflet";
import "leaflet/dist/leaflet.css";

const props = defineProps({
  partner: Object,
  meta: Object,
});

const page = usePage();
const { trans } = useTranslations();
const { categories } = useCategories();

const currentImageIndex = ref(0);
const imageFailed = ref(false);
const mapContainer = ref(null);
let map = null;

const locale = computed(() => page.props.locale || "de");
const homeUrl = computed(() => (locale.value === "en" ? "/en" : "/"));
const cityUrl = computed(
  () => `${homeUrl.value}?city=${encodeURIComponent(props.partner.city ?? "")}`
);

const shouldTranslateShow = computed(
  () => locale.value === "en" && props.partner?.original_lang === "de"
);

const { displayDescription, shouldTranslate, isTranslatingDescription } =
  usePartnerTranslation({
    partner: props.partner,
    enableTranslation: shouldTranslateShow.value,
    priority: "high",
    contextPrefix: "show",
  });

const categoryInfo = computed(() => {
  const category = categories.value.find((cat) => cat.id === props.partner.category);
  if (category) return category;
  const name = String(props.partner.category ?? "").replace(/[_-]+/g, " ");
  return { icon: "📍", name: name.charAt(0).toUpperCase() + name.slice(1) };
});

const toUrl = (path) =>
  path.startsWith("http://") || path.startsWith("https://") ? path : `/storage/${path}`;

const images = computed(() => {
  if (props.partner.images?.length) return props.partner.images.map((img) => toUrl(img.path));
  if (props.partner.image) return [toUrl(props.partner.image)];
  return [];
});

const selectImage = (index) => {
  imageFailed.value = false;
  currentImageIndex.value = index;
};

const lat = Number(props.partner.latitude);
const lng = Number(props.partner.longitude);
const hasCoords = !!lat && !!lng && !isNaN(lat) && !isNaN(lng);
const directionsUrl = `https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}`;

const handleNavigation = (section) => {
  router.visit(`${homeUrl.value}?section=${section}`);
};

const escapeHtml = (value) =>
  String(value ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]);

const initializeMap = () => {
  if (!mapContainer.value || !hasCoords) return;

  map = L.map(mapContainer.value, { scrollWheelZoom: false }).setView([lat, lng], 15);

  L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    maxZoom: 19,
  }).addTo(map);

  const pin = L.divIcon({
    className: "findemich-pin",
    html: `<svg width="36" height="46" viewBox="0 0 36 46" aria-hidden="true"><path d="M18 45s16-14.4 16-27A16 16 0 0 0 2 18c0 12.6 16 27 16 27Z" fill="#141821"/><circle cx="18" cy="18" r="6.5" fill="#F9C800"/></svg>`,
    iconSize: [36, 46],
    iconAnchor: [18, 45],
    popupAnchor: [0, -40],
  });

  L.marker([lat, lng], { icon: pin, title: props.partner.title, alt: props.partner.title })
    .addTo(map)
    .bindPopup(
      `<strong>${escapeHtml(props.partner.title)}</strong><br>${escapeHtml(props.partner.zip_code)} ${escapeHtml(props.partner.city)}`
    );
};

onMounted(() => setTimeout(initializeMap, 50));
onUnmounted(() => {
  map?.remove();
  map = null;
});
</script>

<style scoped>
:deep(.findemich-pin) {
  background: transparent;
  border: 0;
}
:deep(.leaflet-control-zoom) {
  border: 0 !important;
  border-radius: 10px !important;
  overflow: hidden;
  box-shadow: 0 4px 14px rgb(20 24 33 / 0.18) !important;
}
:deep(.leaflet-control-zoom a) {
  color: #141821 !important;
}
:deep(.leaflet-popup-content-wrapper) {
  border-radius: 10px;
  font-family: "Instrument Sans", system-ui, sans-serif;
}
</style>
