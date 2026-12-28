<template>
	<form @submit.prevent="submit">
		<component
			:is="descriptionElement"
			v-strip-unsafe-html="
				t('user.confirmAccess.description', {
					userFullName: escapeHtml(session.user.name),
				})
			"
			class="mb-4"
		/>
		<FieldText
			name="currentPassword"
			form-id="passwordConfirmation"
			input-type="password"
			autocomplete="current-password"
			:label="t('user.password')"
			:is-required="true"
			:value="password"
			:all-errors="errors"
			@change="(name, prop, value) => (password = value)"
		/>
		<div class="mt-8 flex items-center gap-x-4">
			<PkpButton :is-primary="true" type="submit" :is-disabled="isBusy">
				{{ t('common.continue') }}
			</PkpButton>
			<slot name="actions" />
		</div>
	</form>
</template>

<script setup>
import {ref} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import FieldText from '@/components/Form/fields/FieldText.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useSessionStore} from '@/stores/sessionStore';
import {escapeHtml} from '@/utils/html';

defineProps({
	/** In a dialog this is the component that describes it */
	descriptionElement: {type: [String, Object], default: 'p'},
});

const emit = defineEmits(['confirmed']);

const {t} = useLocalize();
const session = useSessionStore();
const password = ref('');
const errors = ref({});
const isBusy = ref(false);

async function submit() {
	const {fetch, isSuccess, validationError} = useFetch(
		`${pkp.site.baseUrl}/api/v2/passwordConfirmation`,
		{
			method: 'POST',
			body: {currentPassword: password.value},
			expectValidationError: true,
		},
	);
	isBusy.value = true;
	await fetch();
	isBusy.value = false;
	errors.value = validationError.value?.errors ?? {};
	if (isSuccess.value) {
		emit('confirmed');
	} else {
		password.value = '';
	}
}
</script>
