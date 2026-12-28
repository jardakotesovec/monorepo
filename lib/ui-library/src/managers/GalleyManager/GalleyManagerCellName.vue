<template>
	<TableCell :is-row-header="true">
		<div class="flex flex-wrap items-center gap-2">
			<FileTypeIcon
				:document-type="item.remoteUrl ? 'url' : null"
				:mime-type="file?.mimeType"
				class="h-6 w-6 flex-none text-heading"
			/>
			<a
				v-if="file"
				class="text-primary hover:underline"
				target="_blank"
				rel="noopener"
				:href="file.url"
			>
				{{ item.label }}
			</a>
			<template v-else>{{ item.label }}</template>
			<template v-if="file && item.generatedFrom === 'editor'">
				<Badge size-variant="compact">
					{{ t('galley.generatedFrom.textEditor') }}
				</Badge>
				<span v-if="item.revision > 1" class="text-sm-normal text-secondary">
					{{ t('galley.revision', {revision: item.revision}) }}
				</span>
			</template>
		</div>
		<div v-if="file" class="text-sm-normal text-secondary">
			{{ localize(file.name) }}
		</div>
	</TableCell>
</template>

<script setup>
import {computed} from 'vue';
import Badge from '@/components/Badge/Badge.vue';
import FileTypeIcon from '@/components/FileTypeIcon/FileTypeIcon.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

const props = defineProps({item: {type: Object, required: true}});

const {t, localize} = useLocalize();
/** A file that was there before the galley became a link comes back with it. */
const file = computed(() => (props.item.remoteUrl ? null : props.item.file));
</script>
