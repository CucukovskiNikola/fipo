<template>
  <div v-if="isActive">
    <!-- Intro -->
    <section class="mx-auto max-w-6xl px-4 pb-12 pt-10 md:px-6 md:pb-16 md:pt-16">
      <p class="mb-4 text-sm font-medium text-street">{{ trans("home.about_eyebrow") }}</p>
      <h1 class="font-display max-w-3xl text-[2.9rem] font-bold uppercase leading-[0.92] text-ink md:text-[4.6rem]">
        {{ trans("home.about_title") }}
      </h1>
      <p class="mt-5 max-w-xl text-lg text-muted-ink">{{ trans("home.about_intro") }}</p>
    </section>

    <!-- Two audiences -->
    <section class="border-t border-line bg-white">
      <div class="mx-auto grid max-w-6xl md:grid-cols-2 md:divide-x md:divide-line">
        <div class="border-b border-line px-4 py-10 md:border-b-0 md:px-6 md:py-14 md:pr-12">
          <p class="font-display text-sm font-semibold uppercase tracking-[0.16em] text-street">
            {{ trans("home.about_visitors_label") }}
          </p>
          <h2 class="font-display mt-2 text-3xl font-bold uppercase text-ink">
            {{ trans("home.about_visitors_title") }}
          </h2>
          <p class="mt-3 max-w-md text-muted-ink">{{ trans("home.about_visitors_text") }}</p>
          <button
            type="button"
            class="focus-ring mt-6 rounded text-sm font-semibold text-street underline-offset-4 hover:underline"
            @click="$emit('navigate', 'overview')"
          >
            {{ trans("home.all_businesses") }} →
          </button>
        </div>
        <div class="px-4 py-10 md:px-6 md:py-14 md:pl-12">
          <p class="font-display text-sm font-semibold uppercase tracking-[0.16em] text-street">
            {{ trans("home.about_business_label") }}
          </p>
          <h2 class="font-display mt-2 text-3xl font-bold uppercase text-ink">
            {{ trans("home.about_business_title") }}
          </h2>
          <p class="mt-3 max-w-md text-muted-ink">{{ trans("home.about_business_text") }}</p>
        </div>
      </div>
    </section>

    <!-- How listing works: a real sequence, so numbered -->
    <section class="border-t border-line">
      <div class="mx-auto max-w-6xl px-4 py-12 md:px-6 md:py-16">
        <h2 class="font-display text-3xl font-bold uppercase text-ink md:text-4xl">
          {{ trans("home.about_steps_title") }}
        </h2>
        <ol class="relative mt-10 grid gap-8 md:grid-cols-4 md:gap-6">
          <!-- road marking between steps (desktop) -->
          <span
            class="absolute left-0 right-0 top-6 hidden border-t-[3px] border-dashed border-line md:block"
            aria-hidden="true"
          />
          <li v-for="n in 4" :key="n" class="relative">
            <span
              class="font-display relative flex h-12 w-12 items-center justify-center rounded-full bg-ink text-xl font-bold text-white ring-8 ring-paper"
              aria-hidden="true"
            >
              {{ n }}
            </span>
            <h3 class="font-display mt-4 text-xl font-bold uppercase text-ink">
              {{ trans(`home.about_step_${n}_title`) }}
            </h3>
            <p class="mt-1.5 text-muted-ink">{{ trans(`home.about_step_${n}_text`) }}</p>
          </li>
        </ol>
      </div>
    </section>

    <!-- Included + CTA -->
    <section class="bg-street text-white">
      <div class="mx-auto grid max-w-6xl gap-10 px-4 py-14 md:grid-cols-2 md:px-6 md:py-20">
        <div>
          <h2 class="font-display text-4xl font-bold uppercase leading-[0.95] md:text-5xl">
            {{ trans("home.about_cta_title") }}
          </h2>
          <button
            type="button"
            class="mt-8 rounded-full bg-white px-6 py-3 text-sm font-semibold text-ink transition-colors hover:bg-sign focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-white"
            @click="$emit('navigate', 'contact')"
          >
            {{ trans("home.about_cta_button") }}
          </button>
        </div>
        <div>
          <h3 class="font-display mb-3 text-sm font-semibold uppercase tracking-[0.16em] text-white/75">
            {{ trans("home.about_included_title") }}
          </h3>
          <ul class="space-y-px overflow-hidden rounded-2xl bg-white/15">
            <li
              v-for="key in included"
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
      </div>
    </section>
  </div>
</template>

<script setup>
import { useTranslations } from "@/composables/useTranslations";

defineProps({
  isActive: Boolean,
});
defineEmits(["navigate"]);

const { trans } = useTranslations();

const included = [
  "professional_ad_design",
  "targeted_audience",
  "monthly_reports",
  "no_additional_cost",
];
</script>
