<template>
	<TableCell no-wrap>
		<div class="flex flex-wrap gap-1">
			<Badge
				v-if="file.genre"
				:is-primary="!file.genre.isDependent && !file.genre.isSupplementary"
			>
				{{ localize(file.genre.name) }}
			</Badge>
			<Badge v-if="isRevision(file.fileStage) && file.summaryOfChanges">
				{{ t('submission.files.amendmentNotice') }}
			</Badge>
		</div>
	</TableCell>
</template>
<script setup>
import Badge from '@/components/Badge/Badge.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';
import {isRevision} from './fileLists.js';

defineProps({
	file: {type: Object, required: true},
});

const {t, localize} = useLocalize();
</script>
