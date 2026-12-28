<template>
	<p class="px-8 pt-8 text-lg-normal">
		<span class="font-bold">{{ t('email.to') }}:</span>
		{{ store.recipient }}
	</p>
	<PkpForm
		v-bind="store.emailForm"
		:show-error-footer="false"
		@set="store.setEmailForm"
	/>
</template>

<script setup>
import PkpForm from '@/components/Form/Form.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useUserInvitationPageStore} from './userInvitationPageStore.js';

const {t} = useLocalize();
const store = useUserInvitationPageStore();
</script>
