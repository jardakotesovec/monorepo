<template>
	<form class="p-8" @submit.prevent="store.openNextStep()">
		<FieldText
			name="search"
			form-id="userInvitation"
			:label="t('userInvitation.searchField')"
			:description="t('userInvitation.searchField.description')"
			:value="store.searchPhrase"
			size="large"
			@change="(name, prop, value) => (store.searchPhrase = value)"
		/>
	</form>
</template>

<script setup>
import FieldText from '@/components/Form/fields/FieldText.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useUserInvitationPageStore} from './userInvitationPageStore.js';

const {t} = useLocalize();
const store = useUserInvitationPageStore();
</script>
