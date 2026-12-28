<template>
	<WizardReviewList
		v-slot="{item: file}"
		:items="store.files"
		property="files"
		:empty-text="t('common.noneProvided')"
	>
		<a
			:href="file.url"
			class="min-w-0 text-default no-underline hover:underline"
		>
			<File :name="localize(file.name)" :mime-type="file.mimeType" />
		</a>
		<Badge v-if="file.genre" :is-primary="!file.genre.isSupplementary">
			{{ localize(file.genre.name) }}
		</Badge>
	</WizardReviewList>
</template>

<script setup>
import Badge from '@/components/Badge/Badge.vue';
import File from '@/components/File/File.vue';
import {useLocalize} from '@/composables/useLocalize';
import WizardReviewList from './WizardReviewList.vue';
import {useWizardReviewStore} from './wizardReviewStore.js';

const props = defineProps({
	submission: {type: Object, required: true},
	publication: {type: Object, required: true},
});

const {t, localize} = useLocalize();
const store = useWizardReviewStore(props);
</script>
