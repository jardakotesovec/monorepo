<template>
	<FieldRichTextarea
		v-bind="editorProps"
		ref="textarea"
		:toolbar="
			preparedContent.length && !toolbar.includes('pkpInsert')
				? `${toolbar} | pkpInsert`
				: toolbar
		"
		:init="{...init, setup: setUpEditor}"
		:value="renderedValue"
		@change="(...args) => emit('change', ...args)"
		@set-errors="(...args) => emit('set-errors', ...args)"
	>
		<template #footer>
			<slot name="footer" />
		</template>
	</FieldRichTextarea>
</template>

<script setup>
import {computed, ref, watch} from 'vue';
import FieldPreparedContentInsertModal from './FieldPreparedContentInsertModal.vue';
import FieldRichTextarea from './FieldRichTextarea.vue';
import {fieldEmits, fieldProps} from '@/components/Form/useField';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {renderPreparedContent} from '@/utils/preparedContent';

/** Rich text with a button to insert what is prepared. The other props are those of FieldRichTextarea. */
const props = defineProps({
	...fieldProps,
	init: {type: Object, default: () => ({})},
	plugins: {type: Array, required: true},
	size: {type: String, default: 'default'},
	toolbar: {type: String, required: true},
	footerComponent: {type: Object, default: null},
	/** `[{key, value, description}]`. In the text the value replaces `{$key}`. */
	preparedContent: {type: Array, default: () => []},
});
const emit = defineEmits(fieldEmits);

/** What the editor does not know would become an attribute in the HTML. */
const editorProps = computed(() =>
	Object.fromEntries(
		Object.entries(props).filter(([name]) => name !== 'preparedContent'),
	),
);

const render = (text) =>
	renderPreparedContent(text || '', props.preparedContent);

const renderedValue = computed(() =>
	props.isMultilingual
		? Object.fromEntries(
				Object.entries(props.value).map(([locale, text]) => [
					locale,
					render(text),
				]),
			)
		: render(props.value),
);

/** Another text, e.g. from a template: what is seen is also what is sent. */
watch(
	() => (props.isMultilingual ? props.value[props.localeKey] : props.value),
	(text) => {
		if (text && render(text) !== text) {
			emit('change', props.name, 'value', render(text), props.localeKey);
		}
	},
);

const textarea = ref(null);
const {t} = useLocalize();
const {openSideModal, closeSideModal} = useModal();

function setUpEditor(editor) {
	props.init.setup?.(editor);
	editor.ui.registry.addButton('pkpInsert', {
		icon: 'plus',
		text: t('common.insertContent'),
		onAction: () =>
			openSideModal(FieldPreparedContentInsertModal, {
				preparedContent: props.preparedContent,
				onInsert: insert,
			}),
	});
}

function insert(text) {
	textarea.value.getEditor().insertContent(text);
	closeSideModal(FieldPreparedContentInsertModal);
}
</script>
