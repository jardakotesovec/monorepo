<template>
	<div class="flex flex-wrap items-center gap-2 py-2">
		<a
			:id="nameId"
			:href="file.url"
			class="min-w-0 flex-1 text-default no-underline hover:underline"
		>
			<File :name="localize(file.name)" :mime-type="file.mimeType" />
		</a>
		<Badge v-if="file.genre" :is-primary="!file.genre.isSupplementary">
			{{ localize(file.genre.name) }}
		</Badge>
		<PkpButton
			ref="editButton"
			:aria-describedby="nameId"
			@click="emit('edit')"
		>
			{{ t('common.edit') }}
		</PkpButton>
		<PkpButton
			:is-warnable="true"
			:aria-describedby="nameId"
			@click="emit('remove')"
		>
			{{ t('common.remove') }}
		</PkpButton>
	</div>
	<div v-if="!file.genre" class="pb-2 text-base-bold" role="alert">
		<Icon icon="Error" class="me-1 h-4 w-4" :inline="true" />
		<span :id="promptId">{{ t('submission.submit.genre.label') }}</span>
		<button
			v-for="genre in genres"
			:key="genre.id"
			class="-linkButton ms-2"
			:aria-describedby="`${promptId} ${nameId}`"
			@click="emit('set-genre', genre.id)"
		>
			{{ localize(genre.name) }}
		</button>
		<button
			class="-linkButton ms-2"
			:aria-describedby="`${promptId} ${nameId}`"
			@click="emit('edit')"
		>
			{{ t('about.other') }}
		</button>
	</div>
</template>

<script setup>
import {nextTick, ref, useId, watch} from 'vue';
import Badge from '@/components/Badge/Badge.vue';
import PkpButton from '@/components/Button/Button.vue';
import File from '@/components/File/File.vue';
import Icon from '@/components/Icon/Icon.vue';
import {useLocalize} from '@/composables/useLocalize';

const props = defineProps({
	/** From the API */
	file: {type: Object, required: true},
	/** To choose from right here. All others are in the form. */
	genres: {type: Array, required: true},
});
const emit = defineEmits(['edit', 'remove', 'set-genre']);

const {t, localize} = useLocalize();
const nameId = useId();
const promptId = useId();
const editButton = ref(null);

// The question is gone, and with it the button that had the focus.
watch(
	() => props.file.genreId,
	async (now, before) => {
		if (!before) {
			await nextTick();
			editButton.value.$el.focus();
		}
	},
);
</script>
