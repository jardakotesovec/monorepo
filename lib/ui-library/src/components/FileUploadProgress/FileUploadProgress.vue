<template>
	<div class="fileUploadProgress">
		<div class="fileUploadProgress__row">
			<div
				:id="id"
				dir="auto"
				class="fileUploadProgress__name min-w-0 truncate"
			>
				{{ name }}
			</div>
			<div class="fileUploadProgress__actions">
				<PkpButton
					:is-warnable="true"
					:aria-describedby="id"
					@click="emit('cancel')"
				>
					{{ cancelUploadLabel }}
				</PkpButton>
			</div>
		</div>
		<FieldError v-if="errors.length" :messages="errors" />
		<ProgressBar v-else :value="progress" />
	</div>
</template>

<script setup>
import {useId} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import FieldError from '@/components/Form/FieldError.vue';
import ProgressBar from '@/components/ProgressBar/ProgressBar.vue';

defineProps({
	/** The name of the file */
	name: {type: String, required: true},
	/** The label of the button */
	cancelUploadLabel: {type: String, required: true},
	/** Why the file was refused */
	errors: {type: Array, required: true},
	/** In percent */
	progress: {type: Number, required: true},
});
const emit = defineEmits([
	/** The upload is not wanted any more. */
	'cancel',
]);

const id = useId();
</script>

<style lang="less">
@import '../../styles/_import';

.fileUploadProgress__name {
	font-size: @font-sml;
}

.fileUploadProgress__row {
	display: flex;
	align-items: center;
}

.fileUploadProgress__actions {
	margin-inline-start: auto;
}

.fileUploadProgress .progressBar {
	margin-top: 0.75rem;
	margin-bottom: 0.75rem;
}
</style>
