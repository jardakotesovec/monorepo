<template>
	<DialogBody :is-loading="isLoading" message="">
		<div
			v-strip-unsafe-html="
				t('manager.contributorRoles.alert.delete.message.body', {
					contributorRoleIdentifier: escapeHtml(contributorRoleIdentifier),
				})
			"
		></div>

		<FieldText
			class="mt-8"
			name="contributorRoleIdentifier"
			form-id="deleteContributorRole"
			:label="t('manager.contributorRoles.identifier')"
			size="large"
			:value="typed"
			@change="(name, prop, value) => (typed = value)"
		/>
		<template #actions>
			<PkpButton
				:is-disabled="typed !== contributorRoleIdentifier || isLoading"
				is-primary
				@click="confirm"
			>
				{{ t('common.delete') }}
			</PkpButton>
			<PkpButton is-warnable @click="onCancel">
				{{ t('common.cancel') }}
			</PkpButton>
		</template>
	</DialogBody>
</template>

<script setup>
import {ref} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import FieldText from '@/components/Form/fields/FieldText.vue';
import DialogBody from '@/components/Modal/DialogBody.vue';
import {useLocalize} from '@/composables/useLocalize';
import {escapeHtml} from '@/utils/html';

/** Asks to type the identifier of the role, because deleting cannot be undone. */
const props = defineProps({
	contributorRoleIdentifier: {type: String, required: true},
	onConfirm: {type: Function, required: true},
	onCancel: {type: Function, required: true},
});

const {t} = useLocalize();
const typed = ref('');
const isLoading = ref(false);

async function confirm() {
	isLoading.value = true;
	await props.onConfirm();
	isLoading.value = false;
}
</script>
