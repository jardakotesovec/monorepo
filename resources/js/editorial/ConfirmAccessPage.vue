<template>
	<div class="mx-auto max-w-[35rem]">
		<h1 class="app__pageHeading">{{ t('user.confirmAccess') }}</h1>
		<PasswordConfirmationForm
			class="border-light bg-secondary border p-8"
			@confirmed="session.reload()"
		/>
	</div>
</template>

<script setup>
import PasswordConfirmationForm from '@/components/PasswordConfirmation/PasswordConfirmationForm.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useSessionStore} from '@/stores/sessionStore';

/**
 * Instead of a page of the administration, when the password was last given a
 * while ago. If it is needed while somebody works, useFetch() asks in a dialog.
 */
const {t} = useLocalize();
const session = useSessionStore();
</script>
