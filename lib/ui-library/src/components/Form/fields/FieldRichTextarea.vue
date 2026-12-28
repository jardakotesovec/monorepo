<template>
	<FieldFrame
		:field="field"
		class="pkpFormField--richTextarea"
		:class="{
			'-isFocused': isFocused,
			'pkpFormField--richTextarea--rtl': isRtl,
		}"
		:control-class="[
			'pkpFormField--richTextarea__control',
			`pkpFormField--richTextArea__control--${size}`,
		]"
		@label-click="getEditor()?.focus()"
	>
		<Editor
			:id="field.controlId"
			ref="editorComponent"
			:model-value="editorContent"
			class="pkpFormField__input pkpFormField--richTextarea__input"
			license-key="gpl"
			:toolbar="toolbar"
			:plugins="plugins"
			:init="editorOptions"
			@update:model-value="onTyped"
			@init="countWords"
			@focus="onFocus"
			@blur="onBlur"
		/>
		<div
			v-if="field.hasLanguages || wordLimit"
			class="pkpFormField--richTextarea__controlFooter"
		>
			<FieldProgress :field="field" />
			<div v-if="wordLimit" class="pkpFormField--richTextarea__wordLimit">
				<Icon
					v-if="wordCount > wordLimit"
					icon="Error"
					class="h-4 w-4"
					:inline="true"
				/>
				{{ t('publication.wordCount', {count: wordCount, limit: wordLimit}) }}
			</div>
		</div>
		<slot name="footer" />
		<component
			:is="footerComponent.name"
			v-if="footerComponent"
			v-bind="footerComponent.componentProps"
		/>
	</FieldFrame>
</template>

<script setup>
import {computed, ref, watch} from 'vue';
import {useDebounceFn} from '@vueuse/core';
import 'tinymce/tinymce';
import 'tinymce/icons/default';
import 'tinymce/themes/silver';
import 'tinymce/plugins/code';
import 'tinymce/plugins/fullscreen';
import 'tinymce/plugins/image';
import 'tinymce/plugins/link';
import 'tinymce/plugins/lists';
import 'tinymce/models/dom';
import 'tinymce/skins/ui/oxide/skin.css';
import editorCss from 'tinymce/skins/ui/oxide/content.css?inline';
import defaultCss from 'tinymce/skins/content/default/content.css?inline';
import Editor from '@tinymce/tinymce-vue';
import contentCss from './richText/content.css?inline';
import {editorFonts} from './richText/editorFonts.js';
import {findEditorLanguage} from './richText/languages.js';
import {uploadImage} from './richText/uploadImage.js';
import FieldFrame from '@/components/Form/FieldFrame.vue';
import FieldProgress from '@/components/Form/FieldProgress.vue';
import {fieldEmits, fieldProps, useField} from '@/components/Form/useField';
import Icon from '@/components/Icon/Icon.vue';
import {useLocalize} from '@/composables/useLocalize';
import {getDirection} from '@/utils/languages';

const props = defineProps({
	...fieldProps,
	/** More [options](https://www.tiny.cloud/docs/tinymce/latest/) of TinyMCE, which win over those from here */
	init: {type: Object, default: () => ({})},
	/** The [plugins](https://www.tiny.cloud/docs/tinymce/latest/plugins/) of TinyMCE that are imported here can be used. */
	plugins: {type: Array, required: true},
	/** `oneline` is for FieldRichText. */
	size: {
		type: String,
		default: 'default',
		validator: (size) => ['default', 'large', 'oneline'].includes(size),
	},
	/** The [buttons](https://www.tiny.cloud/docs/tinymce/latest/toolbar-configuration-options/) of the editor */
	toolbar: {type: String, required: true},
	/** Shows how many words there are and how many there can be */
	wordLimit: {type: Number, default: 0},
	/** What stands below the text, `{name, componentProps}`, for a form, which has no slots */
	footerComponent: {type: Object, default: null},
});
const emit = defineEmits([...fieldEmits, 'focus', 'blur']);
const field = useField(props, emit);
const {t} = useLocalize();

const isRtl = document.body.getAttribute('dir') === 'rtl';
const isFocused = ref(false);

const editorComponent = ref(null);
const getEditor = () => editorComponent.value?.getEditor();
defineExpose({getEditor});

/** What the editor starts with, or gets from elsewhere */
const editorContent = ref(field.currentValue ?? '');
let typedContent = null;

function onTyped(content) {
	typedContent = content;
	field.currentValue = content;
}

watch(
	() => field.currentValue,
	(content) => {
		// What was typed does not go back into the editor: the cursor would jump.
		if (content !== typedContent) {
			setContent(content ?? '');
		}
		countWords();
	},
);

function setContent(content) {
	typedContent = null;
	editorContent.value = content;
	// The component does not see that it is another one if it had it before.
	const editor = getEditor();
	if (editor?.initialized && editor.getContent() !== content) {
		editor.setContent(content);
	}
}

function onFocus() {
	isFocused.value = true;
	emit('focus');
}

function onBlur() {
	isFocused.value = false;
	emit('blur');
}

const wordCount = ref(0);
const countWords = useDebounceFn(() => {
	const text = props.wordLimit && getEditor()?.getContent({format: 'text'});
	wordCount.value = text ? (text.match(/\S+/g)?.length ?? 0) : 0;
}, 250);

const editorOptions = computed(() => ({
	// Placeholders such as {$journalName} are changed only as a whole.
	noneditable_regexp: /\{\$[\w]+\}/g,
	noneditable_class: 'mceNonEditable pkpTag',
	license_key: 'gpl',
	sandbox_iframes: false,
	// The styles are part of the build, there is nothing to load.
	skin: false,
	content_css: false,
	content_style: [editorFonts, editorCss, defaultCss, contentCss].join('\n'),
	paste_data_images: true,
	relative_urls: false,
	remove_script_host: false,
	convert_urls: true,
	// The editor would put the address of the page before a placeholder.
	urlconverter_callback: (url) => /\{\$(\w*)\}/.exec(url)?.[0] ?? url,
	directionality: getDirection(props.localeKey ?? pkp.context.currentLocale),
	// The name of the editor for screen readers, without it all have the same.
	iframe_aria_text: field.multilingualLabel,
	menubar: false,
	statusbar: false,
	entity_encoding: 'raw',
	browser_spellcheck: true,
	contextmenu: false,
	language: findEditorLanguage(pkp.context.currentLocale),
	images_upload_handler: uploadImage,
	init_instance_callback: (editor) => {
		// The toolbar of FieldRichText is there only after the editor had the focus.
		editor.dispatch('focus');
		editor.dispatch('blur');
	},
	...props.init,
}));
</script>

<style lang="less">
@import '../../../styles/_import';

.pkpFormField--richTextarea__control {
	border: @bg-border;
	border-radius: @radius;

	&:hover {
		border-color: @shade;
	}
}

.pkpFormField--richTextarea.-isFocused .pkpFormField--richTextarea__control {
	border-color: @primary;

	&:after {
		content: '';
		position: absolute;
		top: 0;
		inset-inline-start: 0;
		bottom: 0;
		width: 3px;
		background: @primary;
		z-index: 1;
	}
}

.pkpFormField--richTextarea__controlFooter {
	display: flex;
	align-items: center;
	padding: 0.5rem 1rem;
	border-top: @bg-border;
	font-size: @font-tiny;
	line-height: @line-sml;
}

.pkpFormField--richTextarea__wordLimit {
	margin-inline-start: auto;
}

// Override tinymce styles
.pkpFormField--richTextarea__control {
	.pkpFormField--richTextarea__input,
	.tox-tinymce:not(.tox-fullscreen) {
		border: none;
		width: 100%;
		height: 15em !important;
	}

	.tox .tox-toolbar,
	.tox .tox-toolbar__overflow,
	.tox .tox-toolbar__primary {
		background: @lift;
		border-bottom: @bg-border;
	}

	.tox-tbtn:not(:first-child) {
		margin-inline-start: 0.25rem;
	}

	.tox-tbtn__select-label {
		color: @primary;
		text-decoration: underline;
	}
}

.pkpFormField--richTextArea__control--large {
	.pkpFormField--richTextarea__input,
	.tox-tinymce:not(.tox-fullscreen) {
		height: 35em !important;
	}
}

// Align the TinyMCE toolbar correctly when it is used for a
// RTL language. The `directionality` config property is passed
// to TinyMCE, but it doesn't seem to effect the toolbar.
.pkpFormField--richTextarea--rtl {
	// Override TinyMCE style
	.tox.tox.tox {
		direction: rtl;
	}
}
</style>
