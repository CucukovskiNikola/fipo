<template>
  <footer class="bg-ink text-white/70">
    <div class="mx-auto grid max-w-6xl gap-10 px-4 py-12 md:grid-cols-[1.4fr_1fr_1fr] md:px-6">
      <div>
        <img src="/images/logo.svg" alt="findemich" class="h-11 w-[132px]" width="132" height="44" loading="lazy" />
        <p class="mt-4 max-w-sm text-sm leading-relaxed">
          {{ trans("home.footer_description") }}
        </p>
      </div>

      <nav :aria-label="trans('home.quick_links')">
        <h2 class="font-display mb-3 text-sm font-semibold uppercase tracking-[0.14em] text-white">
          {{ trans("home.quick_links") }}
        </h2>
        <ul class="space-y-2 text-sm">
          <li v-for="link in quickLinks" :key="link.section">
            <button type="button" class="rounded hover:text-white focus-visible:outline-2 focus-visible:outline-white" @click="emit('navigate-to', link.section)">
              {{ link.label }}
            </button>
          </li>
        </ul>
      </nav>

      <nav :aria-label="trans('home.legal')">
        <h2 class="font-display mb-3 text-sm font-semibold uppercase tracking-[0.14em] text-white">
          {{ trans("home.legal") }}
        </h2>
        <ul class="space-y-2 text-sm">
          <li v-for="link in legalLinks" :key="link.section">
            <button type="button" class="rounded hover:text-white focus-visible:outline-2 focus-visible:outline-white" @click="emit('navigate-to', link.section)">
              {{ link.label }}
            </button>
          </li>
        </ul>
      </nav>
    </div>

    <div class="border-t border-white/10">
      <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-5 text-xs md:flex-row md:justify-between md:px-6">
        <span>© {{ year }} findemich. {{ trans("home.all_rights_reserved") }}</span>
        <span>{{ trans("home.made_with_love") }}</span>
      </div>
    </div>
  </footer>
</template>

<script setup>
import { computed } from "vue";
import { useTranslations } from "@/composables/useTranslations";

const emit = defineEmits(["navigate-to"]);
const { trans } = useTranslations();

const year = new Date().getFullYear();

const quickLinks = computed(() => [
  { section: "overview", label: trans("home.overview") },
  { section: "whatwedo", label: trans("home.what_we_do") },
  { section: "contact", label: trans("common.contact") },
]);

const legalLinks = computed(() => [
  { section: "privacy", label: trans("home.privacy_policy") },
  { section: "terms", label: trans("home.terms_conditions") },
]);
</script>
