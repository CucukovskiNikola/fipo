<template>
  <header class="border-b border-line bg-paper/90 backdrop-blur sticky top-0 z-40">
    <nav
      class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3 md:px-6"
      aria-label="Main"
    >
      <Link :href="route('home')" class="focus-ring rounded-md">
        <img
          src="/images/logo-dark.svg"
          alt="findemich"
          class="h-10 w-[120px] md:h-11 md:w-[132px]"
          width="132"
          height="44"
          fetchpriority="high"
        />
      </Link>

      <!-- Desktop -->
      <div class="hidden items-center gap-1 md:flex">
        <button
          v-for="item in items"
          :key="item.section"
          type="button"
          @click="$emit('change-section', item.section)"
          class="focus-ring relative rounded-md px-3 py-2 text-sm font-medium transition-colors"
          :class="
            activeSection === item.section
              ? 'text-ink'
              : 'text-muted-ink hover:text-ink'
          "
          :aria-current="activeSection === item.section ? 'page' : undefined"
        >
          {{ item.label }}
          <span
            v-if="activeSection === item.section"
            class="absolute inset-x-3 -bottom-[13px] h-[3px] rounded-full bg-street"
          />
        </button>
      </div>

      <div class="hidden items-center gap-3 md:flex">
        <LanguageSwitcher tone="light" />
        <Link
          v-if="isAdmin"
          :href="route('dashboard')"
          class="focus-ring rounded-full bg-ink px-4 py-2 text-sm font-medium text-white hover:bg-ink/85"
        >
          {{ trans("common.dashboard") }}
        </Link>
        <Link
          v-else-if="!user"
          :href="route('login')"
          class="focus-ring rounded-full px-3 py-2 text-sm font-medium text-muted-ink hover:text-ink"
        >
          {{ trans("common.login") }}
        </Link>
      </div>

      <!-- Mobile toggle -->
      <button
        type="button"
        class="focus-ring -mr-2 rounded-md p-2 text-ink md:hidden"
        :aria-expanded="isMobileMenuOpen"
        aria-controls="mobile-menu"
        :aria-label="isMobileMenuOpen ? 'Close menu' : 'Open menu'"
        @click="isMobileMenuOpen = !isMobileMenuOpen"
      >
        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path
            v-if="!isMobileMenuOpen"
            stroke-linecap="round"
            stroke-width="2"
            d="M4 7h16M4 12h16M4 17h16"
          />
          <path v-else stroke-linecap="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>
    </nav>

    <!-- Mobile menu -->
    <div
      v-if="isMobileMenuOpen"
      id="mobile-menu"
      class="border-t border-line bg-paper px-4 pb-4 pt-2 md:hidden"
    >
      <button
        v-for="item in items"
        :key="item.section"
        type="button"
        @click="handleMobileNavClick(item.section)"
        class="focus-ring flex w-full items-center justify-between border-b border-line py-3 text-left text-base font-medium"
        :class="activeSection === item.section ? 'text-ink' : 'text-muted-ink'"
      >
        {{ item.label }}
        <span v-if="activeSection === item.section" class="h-2 w-2 rounded-full bg-street" />
      </button>
      <div class="flex items-center justify-between pt-4">
        <LanguageSwitcher tone="light" />
        <Link
          v-if="isAdmin"
          :href="route('dashboard')"
          class="focus-ring rounded-full bg-ink px-4 py-2 text-sm font-medium text-white"
        >
          {{ trans("common.dashboard") }}
        </Link>
        <Link
          v-else-if="!user"
          :href="route('login')"
          class="focus-ring rounded-full px-3 py-2 text-sm font-medium text-muted-ink"
        >
          {{ trans("common.login") }}
        </Link>
      </div>
    </div>
  </header>
</template>

<script setup>
import { computed, ref } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import { useTranslations } from "@/composables/useTranslations";
import LanguageSwitcher from "@/components/LanguageSwitcher.vue";

defineProps({
  activeSection: String,
});

const emit = defineEmits(["change-section"]);
const { trans } = useTranslations();
const page = usePage();

const user = computed(() => page.props.auth?.user);
const isAdmin = computed(() => user.value?.role === "admin");

const items = computed(() => [
  { section: "overview", label: trans("common.home") },
  { section: "whatwedo", label: trans("common.about") },
  { section: "contact", label: trans("common.contact") },
]);

const isMobileMenuOpen = ref(false);

const handleMobileNavClick = (section) => {
  emit("change-section", section);
  isMobileMenuOpen.value = false;
};
</script>
