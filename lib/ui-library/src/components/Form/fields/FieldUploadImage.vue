<template>
	<FieldUpload
		v-bind="props"
		is-image
		class="pkpFormField--uploadImage"
		@change="(...args) => $emit('change', ...args)"
		@set-errors="(...args) => $emit('set-errors', ...args)"
	>
		<template #preview="{value, setValue, file}">
			<img
				v-if="getThumbnail(file, value)"
				class="pkpFormField--uploadImage__thumbnail"
				:alt="thumbnailDescription"
				:src="getThumbnail(file, value)"
			/>
			<div v-if="altTextLabel" class="pkpFormField--upload__details">
				<label class="pkpFormFieldLabel" :for="altTextId">
					{{ altTextLabel }}
				</label>
				<input
					:id="altTextId"
					:value="value.altText ?? ''"
					class="pkpFormField__input pkpFormField--uploadImage__altTextInput"
					type="text"
					:aria-describedby="`${altTextId}-description`"
					@input="setValue({...value, altText: $event.target.value})"
				/>
				<div
					:id="`${altTextId}-description`"
					v-strip-unsafe-html="altTextDescription"
					class="pkpFormField--uploadImage__altTextDescription"
				/>
			</div>
		</template>
	</FieldUpload>
</template>

<script setup>
import {useId} from 'vue';
import FieldUpload from './FieldUpload.vue';
import {fieldEmits, fieldProps} from '@/components/Form/useField';

/** The value is `{url, altText}` of a picture that is there, or `{uploadId, altText}` of a new one. */
const props = defineProps({
	...fieldProps,
	/** See FieldUpload */
	options: {type: Object, default: () => ({})},
	restoreLabel: {type: String, default: ''},
	uploadFileLabel: {type: String, default: ''},
	altTextLabel: {type: String, default: ''},
	altTextDescription: {type: String, default: ''},
	thumbnailDescription: {type: String, default: ''},
});
defineEmits(fieldEmits);

const altTextId = useId();

/** For a file that is no picture, Dropzone has an event as its address. */
function getThumbnail(file, {url}) {
	if (!file) {
		return url;
	}
	return typeof file.dataURL === 'string' ? file.dataURL : '';
}
</script>

<style lang="less">
@import '../../../styles/_import';

.pkpFormField--uploadImage__thumbnail {
	display: block;
	width: 3rem;
	height: auto;
	align-self: flex-start;
}

.pkpFormField--uploadImage__altTextInput {
	width: 100%;
}

.pkpFormField--uploadImage__altTextDescription {
	color: @text-light;
}

// Stack image preview and alt text columns when showing multiple locales
.pkpForm--hasManyVisibleLocales {
	.pkpFormField--upload__preview {
		display: block;
	}
}

.pkpFormField--uploadImage {
	// Dropzone.js preview with thumbnail
	.dz-image-preview {
		.dz-image {
			display: block;
			width: 3rem;
		}
	}
}
</style>
