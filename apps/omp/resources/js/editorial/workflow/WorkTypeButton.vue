<template>
	<PkpButton v-if="submission.can.update" @click="open">
		{{ label }}
	</PkpButton>
	<span v-else class="text-base-normal">{{ label }}</span>
</template>

<script setup>
import {computed} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import BuiltFormDialogBody from '@/components/FormModal/BuiltFormDialogBody.vue';
import {useDataChanged} from '@/composables/useDataChanged';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {buildBookForm, getWorkTypes} from './bookForm.js';

/** The kind of book, in the header of the workflow. A click changes it. */
const props = defineProps({
	submission: {type: Object, required: true},
});

const {t} = useLocalize();
const {triggerDataChange} = useDataChanged();

const label = computed(
	() =>
		getWorkTypes().find(({value}) => value === props.submission.workType)
			?.name ?? t('submission.workflowType'),
);

function open() {
	useModal().openDialog({
		title: t('submission.workflowType'),
		bodyComponent: BuiltFormDialogBody,
		bodyProps: {
			id: 'book',
			build: (form) => buildBookForm(form, props.submission),
			onSaved: triggerDataChange,
		},
	});
}
</script>
