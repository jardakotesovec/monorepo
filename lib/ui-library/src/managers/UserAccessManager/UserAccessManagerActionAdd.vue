<template>
	<PkpButton @click="store.addUser()">{{ t('grid.user.add') }}</PkpButton>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useUserAccessManagerStore} from './userAccessManagerStore.js';

const {t} = useLocalize();
const store = useUserAccessManagerStore();
</script>
