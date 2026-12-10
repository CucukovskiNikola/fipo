<template>
  <Head>
    <title>
      {{
        meta?.title || trans("business.find_local_partners") + " - findemich"
      }}
    </title>
    <meta
      name="description"
      :content="meta?.description || trans('business.find_partners_near_you')"
    />
  </Head>

  <div class="site-light min-h-screen">
    <Navbar :activeSection="activeSection" @change-section="changeSection" />
    <main>
      <Overview
        v-if="activeSection === 'overview'"
        :isActive="activeSection === 'overview'"
        @navigate-to-contact="() => changeSection('contact')"
        @navigate-to-about="() => changeSection('whatwedo')"
      />
      <div v-else class="px-2 py-6 text-white md:py-10">
        <ContactForm
          v-if="activeSection === 'contact'"
          :isActive="activeSection === 'contact'"
        />
        <WhatWeDo
          v-if="activeSection === 'whatwedo'"
          :isActive="activeSection === 'whatwedo'"
        />
        <PrivacyPolicy
          v-if="activeSection === 'privacy'"
          :isActive="activeSection === 'privacy'"
        />
        <TermsAndConditions
          v-if="activeSection === 'terms'"
          :isActive="activeSection === 'terms'"
        />
      </div>
    </main>
    <Footer @navigate-to="changeSection" />
    <CookieConsent />
  </div>
</template>

<script setup>
import { ref, onMounted, defineAsyncComponent } from "vue";
import { Head } from "@inertiajs/vue3";
import { useTranslations } from "@/composables/useTranslations";

import Navbar from "@/components/Navbar.vue";
import Overview from "@/components/Overview.vue";
import CookieConsent from "@/components/CookieConsent.vue";

const ContactForm = defineAsyncComponent(
  () => import("@/components/ContactForm.vue")
);
const WhatWeDo = defineAsyncComponent(
  () => import("@/components/WhatWeDo.vue")
);
const PrivacyPolicy = defineAsyncComponent(
  () => import("@/components/PrivacyPolicy.vue")
);
const TermsAndConditions = defineAsyncComponent(
  () => import("@/components/TermsAndConditions.vue")
);
const Footer = defineAsyncComponent(() => import("@/components/Footer.vue"));

const props = defineProps(["meta", "debug"]);
const { trans } = useTranslations();

const activeSection = ref("overview");
onMounted(() => {
  const urlParams = new URLSearchParams(window.location.search);
  const sectionParam = urlParams.get("section");

  if (sectionParam) {
    const validSections = [
      "overview",
      "whatwedo",
      "contact",
      "privacy",
      "terms",
    ];
    if (validSections.includes(sectionParam)) {
      activeSection.value = sectionParam;
    }
  }
});

const changeSection = (section) => {
  activeSection.value = section;
  window.scrollTo({ top: 0, behavior: "smooth" });

  const url = new URL(window.location);
  if (section === "overview") {
    url.searchParams.delete("section");
  } else {
    url.searchParams.set("section", section);
  }

  window.history.pushState({}, "", url.toString());
};
</script>
