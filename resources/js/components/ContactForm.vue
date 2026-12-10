<template>
  <section v-if="isActive" class="mx-auto max-w-6xl px-4 pb-16 pt-10 md:px-6 md:pb-20 md:pt-16">
    <div class="grid gap-10 lg:grid-cols-[1fr_1.1fr] lg:gap-16">
      <!-- Direct contact -->
      <div>
        <p class="mb-4 text-sm font-medium text-street">{{ trans("contact.contact_eyebrow") }}</p>
        <h1 class="font-display text-[2.9rem] font-bold uppercase leading-[0.92] text-ink md:text-[4.2rem]">
          {{ trans("contact.contact_title") }}
        </h1>
        <p class="mt-5 max-w-md text-lg text-muted-ink">{{ trans("contact.contact_lead") }}</p>

        <dl class="mt-8 divide-y divide-line border-y border-line">
          <div class="flex items-center justify-between gap-4 py-4">
            <dt class="text-sm text-muted-ink">{{ trans("common.email") }}</dt>
            <dd>
              <a href="mailto:contact@findemich.eu" class="focus-ring rounded font-semibold text-ink underline-offset-4 hover:underline">
                contact@findemich.eu
              </a>
            </dd>
          </div>
          <div class="flex items-center justify-between gap-4 py-4">
            <dt class="text-sm text-muted-ink">{{ trans("contact.phone_number") }}</dt>
            <dd>
              <a href="tel:+4915750778415" class="focus-ring rounded font-semibold text-ink underline-offset-4 hover:underline">
                +49 157 50778415
              </a>
            </dd>
          </div>
        </dl>
      </div>

      <!-- Form -->
      <div class="rounded-2xl border border-line bg-white p-6 md:p-8">
        <div v-if="sent" class="py-10 text-center" role="status">
          <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-sign">
            <svg class="h-7 w-7 text-ink" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path d="m5 12 5 5 9-10" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </div>
          <h2 class="font-display mt-5 text-3xl font-bold uppercase text-ink">{{ trans("contact.sent_title") }}</h2>
          <p class="mx-auto mt-2 max-w-sm text-muted-ink">{{ trans("contact.message_sent_success") }}</p>
          <button
            type="button"
            class="focus-ring mt-6 rounded-full border-2 border-ink px-6 py-2.5 text-sm font-semibold text-ink transition-colors hover:bg-ink hover:text-white"
            @click="startOver"
          >
            {{ trans("contact.send_another") }}
          </button>
        </div>

        <form v-else novalidate class="space-y-5" @submit.prevent="submitForm">
          <h2 class="font-display text-2xl font-bold uppercase text-ink">{{ trans("contact.or_write") }}</h2>

          <div v-for="field in textFields" :key="field.id">
            <label :for="field.id" class="mb-1.5 block text-sm font-medium text-ink">
              {{ field.label }}
              <span v-if="!field.required" class="font-normal text-muted-ink">({{ trans("contact.optional") }})</span>
            </label>
            <component
              :is="field.multiline ? 'textarea' : 'input'"
              :id="field.id"
              :value="form[field.id]"
              @input="onInput(field.id, $event)"
              :type="field.type"
              :rows="field.multiline ? 5 : undefined"
              :autocomplete="field.autocomplete"
              :placeholder="field.placeholder"
              :aria-invalid="errors[field.id] ? 'true' : undefined"
              :aria-describedby="errors[field.id] ? `${field.id}-error` : undefined"
              class="focus-ring w-full rounded-xl border-2 bg-white px-4 py-3 text-ink placeholder:text-muted-ink/70"
              :class="errors[field.id] ? 'border-red-600' : 'border-line hover:border-muted-ink/50'"
            />
            <p v-if="errors[field.id]" :id="`${field.id}-error`" class="mt-1.5 text-sm text-red-700">{{ errors[field.id] }}</p>
          </div>

          <div>
            <label for="captcha" class="mb-1.5 block text-sm font-medium text-ink">
              {{ trans("contact.security_check", { question: captcha.question || "…" }).replace(/\s*\*$/, "") }}
            </label>
            <input
              id="captcha"
              v-model="captcha.userAnswer"
              @input="errors.captcha = null"
              inputmode="numeric"
              autocomplete="off"
              :placeholder="trans('contact.captcha_answer_placeholder')"
              :aria-invalid="errors.captcha ? 'true' : undefined"
              :aria-describedby="errors.captcha ? 'captcha-error' : undefined"
              class="focus-ring w-full max-w-64 rounded-xl border-2 bg-white px-4 py-3 text-ink placeholder:text-muted-ink/70"
              :class="errors.captcha ? 'border-red-600' : 'border-line hover:border-muted-ink/50'"
            />
            <p v-if="errors.captcha" id="captcha-error" class="mt-1.5 text-sm text-red-700">{{ errors.captcha }}</p>
          </div>

          <p v-if="errors.general" class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            {{ errors.general }}
          </p>

          <button
            type="submit"
            :disabled="isSubmitting"
            class="focus-ring w-full rounded-full bg-ink px-6 py-3.5 text-sm font-semibold text-white transition-colors hover:bg-ink/85 disabled:opacity-60"
          >
            {{ isSubmitting ? trans("contact.sending") : trans("contact.send_message") }}
          </button>
        </form>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, reactive, ref, onMounted } from "vue";
import { useTranslations } from "@/composables/useTranslations";

defineProps({
  isActive: Boolean,
});

const { trans } = useTranslations();

const form = reactive({ name: "", email: "", subject: "", message: "" });
const errors = reactive({ name: null, email: null, message: null, captcha: null, general: null });
const captcha = reactive({ question: "", userAnswer: "" });
const isSubmitting = ref(false);
const sent = ref(false);

const textFields = computed(() => [
  { id: "name", label: trans("contact.full_name"), required: true, type: "text", autocomplete: "name", placeholder: trans("contact.full_name_placeholder") },
  { id: "email", label: trans("contact.email_address"), required: true, type: "email", autocomplete: "email", placeholder: trans("contact.email_address_placeholder") },
  { id: "subject", label: trans("contact.subject"), required: false, type: "text", autocomplete: "off", placeholder: trans("contact.subject_placeholder") },
  { id: "message", label: trans("contact.message"), required: true, multiline: true, placeholder: trans("contact.message_placeholder") },
]);

async function fetchCaptcha() {
  try {
    const response = await fetch("/api/contact/captcha");
    const data = await response.json();
    captcha.question = data.question;
    captcha.userAnswer = "";
  } catch (error) {
    console.error("Error fetching captcha:", error);
  }
}

const onInput = (key, event) => {
  form[key] = event.target.value;
  errors[key] = null;
};

const clearErrors = () => Object.keys(errors).forEach((key) => (errors[key] = null));

function validateForm() {
  clearErrors();
  const name = form.name.trim();
  const email = form.email.trim();
  const message = form.message.trim();

  if (!name) errors.name = trans("contact.required_field");
  else if (name.length < 2) errors.name = trans("contact.name_too_short");

  if (!email) errors.email = trans("contact.required_field");
  else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errors.email = trans("contact.invalid_email");

  if (!message) errors.message = trans("contact.required_field");
  else if (message.length < 10) errors.message = trans("contact.message_too_short");

  if (!captcha.userAnswer.trim()) errors.captcha = trans("contact.captcha_required");

  const firstInvalid = ["name", "email", "message", "captcha"].find((k) => errors[k]);
  if (firstInvalid) document.getElementById(firstInvalid)?.focus();
  return !firstInvalid;
}

async function submitForm() {
  if (!validateForm()) return;
  isSubmitting.value = true;

  try {
    const response = await fetch("/api/contact", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "",
      },
      body: JSON.stringify({
        name: form.name,
        email: form.email,
        subject: form.subject || "Contact Form Inquiry",
        message: form.message,
        captcha_answer: captcha.userAnswer,
      }),
    });
    const data = await response.json();

    if (response.ok && data.success) {
      sent.value = true;
      return;
    }
    if (data.errors) {
      for (const [field, messages] of Object.entries(data.errors)) {
        const key = field === "captcha_answer" ? "captcha" : field;
        errors[key in errors ? key : "general"] = messages[0];
      }
      if (data.errors.captcha_answer) await fetchCaptcha();
    } else {
      errors.general = data.message || trans("contact.message_error");
    }
  } catch (error) {
    console.error("Contact form submission error:", error);
    errors.general = trans("contact.network_error");
  } finally {
    isSubmitting.value = false;
  }
}

function startOver() {
  form.name = form.email = form.subject = form.message = "";
  clearErrors();
  sent.value = false;
  fetchCaptcha();
}

onMounted(fetchCaptcha);
</script>
