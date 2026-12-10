<template>
  <AppAlert
    v-if="active && ! dismissed"
    type="info"
    variant="tonal"
    color="primary"
    density="comfortable"
    closable
    class="mb-4"
    @click:close="dismiss"
  >
    <div class="d-flex flex-wrap align-center justify-space-between ga-3">
      <span v-text="message" />
      <AppButton
        v-if="trackId"
        :label="Translator.t('help.view_sample')"
        :route="{ name: 'samples.show', params: { id: trackId } }"
        variant="outlined"
        size="small"
      />
    </div>
  </AppAlert>
</template>
<script setup>
import { computed, ref } from 'vue';
import { storeToRefs } from 'pinia';
import { useCompany } from '@/stores/company';
import Translator from '@/objects/Translator';
import Formatter from '@/objects/Formatter';
import AppAlert from '@/components/core/AppAlert.vue';
import AppButton from '@/components/core/AppButton.vue';

const { challenge } = storeToRefs(useCompany());

const active = computed(() => !! challenge.value?.active);
const tag = computed(() => challenge.value?.tag);
const trackId = computed(() => challenge.value?.track_id);
const storageKey = computed(() => `challenge_dismissed_${ tag.value }`);

const message = computed(() => Translator.t('help.weekly_challenge_banner', {
  tag: tag.value,
  deadline: Formatter.date(challenge.value?.deadline),
}));

const dismissed = ref(!! (tag.value && localStorage.getItem(storageKey.value)));

function dismiss() {
  dismissed.value = true;
  localStorage.setItem(storageKey.value, '1');
}
</script>
