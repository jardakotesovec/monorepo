<template>
	<TableCell fit-content>
		<div class="flex items-center gap-2">
			<Badge v-if="mediaFile.genre">{{ localize(mediaFile.genre.name) }}</Badge>
			<Badge v-if="isHighResolutionVersion(mediaFile)">
				{{ t('publication.mediaFiles.upload.variantTypeHighRes') }}
			</Badge>
		</div>
	</TableCell>
</template>

<script setup>
import Badge from '@/components/Badge/Badge.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';
import {isHighResolutionVersion} from './mediaFileVariants.js';

defineProps({mediaFile: {type: Object, required: true}});

const {t, localize} = useLocalize();
</script>
