<template>
	<PasswordConfirmationForm
		class="px-12 pb-12"
		:description-element="DialogDescription"
		@confirmed="confirm"
	>
		<template #actions>
			<PkpButton @click="onClose()">{{ t('common.cancel') }}</PkpButton>
		</template>
	</PasswordConfirmationForm>
</template>

<script setup>
import {DialogDescription} from 'reka-ui';
import PkpButton from '@/components/Button/Button.vue';
import {useLocalize} from '@/composables/useLocalize';
import PasswordConfirmationForm from './PasswordConfirmationForm.vue';

const props = defineProps({
	onConfirmed: {type: Function, required: true},
	/** From the dialog */
	onClose: {type: Function, required: true},
});

const {t} = useLocalize();

function confirm() {
	props.onConfirmed();
	props.onClose();
}
</script>
