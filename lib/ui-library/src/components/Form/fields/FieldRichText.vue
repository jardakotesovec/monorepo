<template>
	<FieldRichTextarea
		ref="textarea"
		size="oneline"
		:init="editorOptions"
		@focus="closeHiddenToolbar"
		@blur="hideToolbar"
	/>
</template>

<script setup>
import {computed, onBeforeUnmount, onMounted, ref} from 'vue';
import FieldRichTextarea from './FieldRichTextarea.vue';
import contentCss from './richText/contentOneLine.css?inline';
import {useLocalize} from '@/composables/useLocalize';

/**
 * One line in which single words can be marked, e.g. a title. Everything else is
 * as in FieldRichTextarea. The toolbar is `formatgroup`.
 */
const props = defineProps({
	/** See FieldRichTextarea */
	init: {type: Object, default: () => ({})},
	/** The buttons behind `formatgroup` */
	formatToolbar: {
		type: String,
		default: 'bold italic underline superscript subscript',
	},
	/** What is removed from pasted text, see [TinyMCE](https://www.tiny.cloud/docs/tinymce/latest/content-filtering/#invalid_elements) */
	invalidElements: {type: String, default: 'em,strong,br'},
	/** What stays, see [TinyMCE](https://www.tiny.cloud/docs/tinymce/latest/content-filtering/#valid_elements) */
	validElements: {type: String, default: 'b,i,u,sup,sub'},
});
const {t} = useLocalize();

const editorOptions = computed(() => ({
	...props.init,
	// TinyMCE needs an element around the text, which is removed again below.
	forced_root_block: 'div',
	toolbar_groups: {
		formatgroup: {
			icon: 'text-color',
			tooltip: t('common.formatting'),
			items: props.formatToolbar,
		},
	},
	content_style: contentCss,
	formats: {
		bold: [{inline: 'b', remove: 'all', exact: true}],
		italic: [{inline: 'i', remove: 'all', exact: true}],
		underline: [{inline: 'u', remove: 'all', exact: true}],
		subscript: [{inline: 'sub', remove: 'all', exact: true}],
		superscript: [{inline: 'sup', remove: 'all', exact: true}],
	},
	extended_valid_elements: 'b,i',
	invalid_elements: props.invalidElements,
	valid_elements: props.validElements,
	setup: (editor) => {
		editor.on('keydown', (event) => {
			if (event.key === 'Enter') {
				event.preventDefault();
				event.stopPropagation();
			}
		});
		editor.on('PostProcess', (event) => {
			event.content = event.content.replace(/<\/?div>/g, '');
		});
	},
}));

const textarea = ref(null);

/**
 * TinyMCE leaves the popup with the buttons open when the focus goes elsewhere.
 *
 * It could also be opened without the focus in the editor, and then there would be
 * no `blur` to close it. So the styles below show its button only with the focus.
 */
function hideToolbar() {
	const {popup} = findToolbar();
	if (popup) {
		popup.style.display = 'none';
	}
}

/**
 * Closing it gives the focus to the editor. While somebody presses "Save" that
 * would take the click away from the button, so it waits until they are back.
 */
function closeHiddenToolbar() {
	const {button, popup} = findToolbar();
	if (popup?.style.display === 'none') {
		button.click();
	}
}

/**
 * TinyMCE itself closes the popup when somebody presses elsewhere, and gives the
 * focus to its button. The page would scroll there, away from what is pressed,
 * e.g. "Save". So until the pointer is up again, the button cannot have the focus.
 */
function keepFocusAway({target}) {
	const {button, popup} = findToolbar();
	if (!popup || popup.contains(target) || textarea.value.$el.contains(target)) {
		return;
	}
	const header = button.closest('.tox-editor-header');
	header.inert = true;
	const release = () => {
		header.inert = false;
		window.removeEventListener('pointerup', release);
		window.removeEventListener('pointercancel', release);
	};
	window.addEventListener('pointerup', release);
	window.addEventListener('pointercancel', release);
}
onMounted(() =>
	document.addEventListener('pointerdown', keepFocusAway, {capture: true}),
);
onBeforeUnmount(() =>
	document.removeEventListener('pointerdown', keepFocusAway, {capture: true}),
);

function findToolbar() {
	const button = textarea.value?.$el.querySelector('.tox-tbtn[aria-controls]');
	return {
		button,
		popup:
			button && document.getElementById(button.getAttribute('aria-controls')),
	};
}
</script>

<style lang="less">
@import '../../../styles/_import';

.pkpFormField--richTextArea__control--oneline {
	display: flex;
	height: 2.5rem;

	// As specific as the height in FieldRichTextarea, or that one would win.
	&.pkpFormField--richTextarea__control .tox-tinymce:not(.tox-fullscreen) {
		height: calc(
			2.5rem - 2px
		) !important; // Don't cover bottom border of field control
	}

	.tox .tox-editor-container {
		flex-direction: row-reverse;
	}

	.tox .tox-edit-area {
		margin-inline-start: 1rem;
	}

	.tox-editor-header {
		border-inline-start: @bg-border;
		margin-inline-start: 0.5rem;
	}

	.tox .tox-toolbar__primary {
		border-bottom: none;
	}

	.pkpFormField--richTextarea__controlFooter {
		order: -1; // Move to before the input
		width: 2.5rem;
		padding: 0.5rem;
		border-top: none;
		border-inline-end: @bg-border;
	}
}

/**
 * Hide the toolbar popup button when the field
 * is not focused. See the comment at hideToolbar().
 */
.pkpFormField--richTextArea__control--oneline .tox-editor-header {
	display: none !important;
}

.pkpFormField--richTextarea.-isFocused
	.pkpFormField--richTextArea__control--oneline
	.tox-editor-header {
	display: grid !important;
}
</style>
