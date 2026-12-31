<template>
	<ul v-if="galleys?.length" role="list">
		<li
			v-for="{id, label, remoteUrl, file} in galleys"
			:key="id"
			class="text-base-normal flex items-center justify-between gap-2 px-4 py-2"
		>
			<File
				:name="label"
				:url="remoteUrl ?? file?.url"
				:mime-type="remoteUrl ? null : file?.mimeType"
				:document-type="remoteUrl ? 'url' : null"
			/>
			<Badge
				v-if="!remoteUrl && file?.genre"
				:is-primary="!file.genre.isSupplementary"
			>
				{{ localize(file.genre.name) }}
			</Badge>
		</li>
	</ul>
</template>

<script setup>
import {ref} from 'vue';
import Badge from '@/components/Badge/Badge.vue';
import File from '@/components/File/File.vue';
import {useLocalize} from '@/composables/useLocalize';
import {loadData} from '@/utils/loadData.js';

/** What the author has uploaded, to read it again before submitting. What is missing is said above it. */
const {submission, publication} = defineProps({
	submission: {type: Object, required: true},
	publication: {type: Object, required: true},
});

const {localize} = useLocalize();
const galleys = ref(null);
loadData(
	`submissions/${submission.id}/publications/${publication.id}/galleys`,
).then((loaded) => (galleys.value = loaded));
</script>
