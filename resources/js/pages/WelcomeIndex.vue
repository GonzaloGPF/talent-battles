<template>
  <div>
    <ChallengeBanner />

    <div
      class="d-flex flex-column justify-center align-center text-white mb-10"
      :style="! isLogged ? landingHeightStyle : null"
    >
      <AppLogo />

      <template v-if="! isLogged">
        <p
          class="text-center text-grey mt-4 mb-6 px-4"
          style="max-width: 500px"
          v-text="Translator.t('seo.description')"
        />
        <div class="d-flex flex-wrap justify-center ga-3 mt-6">
          <EnterAppButton
            :label="Translator.actionTitle('register')"
            initial-tab="to_register"
            color="primary"
            variant="flat"
            size="large"
          />
          <AppButton
            :label="Translator.actionTitle('view', 'battle', null, true)"
            :route="{ name: 'battles.index' }"
            variant="outlined"
            size="large"
          />
        </div>
      </template>
    </div>

    <v-container
      v-if="isLogged"
      style="min-height: 600px"
    >
      <BattleList :params="{ limit: 6 }" />
    </v-container>
  </div>
</template>
<script setup>
import BattleList from '@/components/lists/BattleList.vue';
import AppLogo from '@/components/core/AppLogo.vue'
import AppButton from '@/components/core/AppButton.vue';
import EnterAppButton from '@/components/buttons/EnterAppButton.vue';
import ChallengeBanner from '@/components/alerts/ChallengeBanner.vue';
import Translator from '@/objects/Translator';
import { storeToRefs } from 'pinia';
import { useAuth } from '@/stores/auth';

const { isLogged } = storeToRefs(useAuth());

// Centers the guest landing in the viewport, below the app bar and above the footer, both accounted for by Vuetify's layout vars.
const landingHeightStyle = { minHeight: 'calc(100vh - var(--v-layout-top, 0px) - var(--v-layout-bottom, 0px))' };
</script>
