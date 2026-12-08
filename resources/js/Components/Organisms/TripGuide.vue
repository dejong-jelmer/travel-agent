<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { MessageCircle } from '@lucide/vue';
import portrait from '@/../images/me_thumb.webp';
import MessageMenu from '@/Components/Molecules/MessageMenu.vue';

// The guide of the story: who arranges the trip, with a question by message as the step before a request
const props = defineProps({
    // Filled in in the message, so the chat starts with the trip it is about
    tripName: { type: String, default: null },
});

const { t } = useI18n();
// The start of the question, ending on a space so the visitor types on after the colon
const tripMessage = computed(() => (props.tripName ? `${t('socials.trip_message', { trip: props.tripName })} ` : null));
</script>

<template>
    <BaseCard aria-labelledby="trip-guide-heading">
        <!-- Phones: photo next to the name, text below it. From tablet up: photo in its own column. -->
        <div
            class="grid grid-cols-[88px_minmax(0,1fr)] tablet:grid-cols-[120px_minmax(0,1fr)] items-center tablet:items-start gap-x-4 gap-y-6 tablet:gap-x-7 tablet:gap-y-3">
            <img :src="portrait" alt="" width="120" height="120" loading="lazy"
                class="w-[88px] h-[88px] tablet:w-[120px] tablet:h-[120px] rounded-full object-cover tablet:row-span-2" />

            <div>
                <Eyebrow class="mb-3">{{ $t('about_trust.eyebrow') }}</Eyebrow>
                <h2 id="trip-guide-heading" class="text-[26px] font-semibold text-brand-primary">
                    {{ $t('about.founder.name') }}
                </h2>
            </div>

            <div class="col-span-2 tablet:col-span-1 tablet:col-start-2 space-y-4">
                <!-- The same introduction as on the home page (Trust), so it reads the same everywhere -->
                <p class="text-base text-brand-text leading-relaxed">
                    {{ $t('about_trust.body_first') }}
                </p>
                <p class="text-base text-brand-text leading-relaxed">
                    {{ $t('about_trust.body_second') }}
                </p>

                <!-- A question by message, with the trip filled in, or a call -->
                <div data-testid="trip-question" class="text-base">
                    <MessageMenu :message="tripMessage"
                        button-class="inline-flex items-center gap-1.5 min-h-[44px] font-semibold text-brand-primary underline underline-offset-4 hover:no-underline rounded-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-primary">
                        <MessageCircle class="w-5 h-5 shrink-0" aria-hidden="true" />
                        {{ $t('socials.trip_question') }}
                    </MessageMenu>
                </div>
            </div>
        </div>
    </BaseCard>
</template>
