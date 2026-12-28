<template>
	<div class="pkpFormField">
		<PkpButton @click="preview">{{ t('common.preview') }}</PkpButton>
	</div>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {escapeHtml} from '@/utils/html';

/** Shows a page before it is saved. */
const props = defineProps({
	/** Returns `{title, content}` in all languages as they are in the form now */
	getPage: {type: Function, required: true},
	/** The names and addresses for the placeholders in the text */
	contact: {type: Object, required: true},
});

const {t, localize} = useLocalize();
const {openDialog} = useModal();

function preview() {
	const {title, content} = props.getPage();

	openDialog({
		title: localize(title),
		message: localize(content).replace(/{\$(\w+)}/g, (placeholder, name) =>
			name in props.contact ? escapeHtml(props.contact[name]) : placeholder,
		),
		modalStyle: 'basic',
		actions: [{label: t('common.close'), callback: (close) => close()}],
	});
}
</script>
