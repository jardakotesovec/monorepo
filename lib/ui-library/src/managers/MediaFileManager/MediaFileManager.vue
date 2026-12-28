<template>
	<PkpTable :show-spinner="store.isLoading">
		<template #label>
			<h3>{{ t('publication.mediaFiles') }}</h3>
		</template>
		<template #description>
			{{ t('publication.mediaFiles.description') }}
		</template>
		<template v-if="store.canAdd" #top-controls>
			<div class="flex flex-wrap justify-end gap-2">
				<PkpButton
					v-if="store.mediaFiles.some(isWebVersion)"
					@click="store.mediaFileBatchLinkImages()"
				>
					{{ t('publication.mediaFiles.batchLinkMedia') }}
				</PkpButton>
				<PkpButton @click="store.mediaFileAdd()">
					{{ t('publication.mediaFiles.add') }}
				</PkpButton>
			</div>
		</template>
		<TableHeader>
			<TableColumn no-text-wrap>{{ t('common.id') }}</TableColumn>
			<TableColumn
				v-for="column in store.columns"
				:key="column.header"
				no-text-wrap
			>
				{{ column.header }}
			</TableColumn>
			<TableColumn>
				<span class="sr-only">{{ t('common.moreActions') }}</span>
			</TableColumn>
		</TableHeader>
		<TableBodyGroup v-for="group in store.groups" :key="group.key">
			<TableRow
				v-for="(mediaFile, i) in group.files"
				:key="mediaFile.id"
				:striped="false"
				:is-first-row-in-group="i === 0"
			>
				<MediaFileManagerCellGroupId v-if="i === 0" :files="group.files" />
				<component
					:is="cells[column.component] ?? column.component"
					v-for="column in store.columns"
					:key="column.header"
					:media-file="mediaFile"
					v-bind="column.props"
				/>
				<TableCell>
					<div class="flex justify-end">
						<DropdownActions
							v-if="store.getItemActions(mediaFile).length"
							:label="t('common.moreActions')"
							button-variant="ellipsis"
							:actions="store.getItemActions(mediaFile)"
							@action="(name) => store[name]({mediaFile})"
						/>
					</div>
				</TableCell>
			</TableRow>
		</TableBodyGroup>
		<TableBody v-if="!store.groups.length">
			<TableRow>
				<TableCell
					:colspan="store.columns.length + 2"
					padding-variant="spacious"
				>
					{{ store.isLoading ? t('common.loading') : t('grid.noItems') }}
				</TableCell>
			</TableRow>
		</TableBody>
	</PkpTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import DropdownActions from '@/components/DropdownActions/DropdownActions.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableBodyGroup from '@/components/Table/TableBodyGroup.vue';
import TableCell from '@/components/Table/TableCell.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TableRow from '@/components/Table/TableRow.vue';
import {useLocalize} from '@/composables/useLocalize';
import MediaFileManagerCellDateUploaded from './MediaFileManagerCellDateUploaded.vue';
import MediaFileManagerCellGroupId from './MediaFileManagerCellGroupId.vue';
import MediaFileManagerCellName from './MediaFileManagerCellName.vue';
import MediaFileManagerCellSize from './MediaFileManagerCellSize.vue';
import MediaFileManagerCellType from './MediaFileManagerCellType.vue';
import {useMediaFileManagerStore} from './mediaFileManagerStore.js';
import {isWebVersion} from './mediaFileVariants.js';

const props = defineProps({
	submission: {type: Object, required: true},
	/** The version as the API gives it */
	publication: {type: Object, required: true},
});

const {t} = useLocalize();
const store = useMediaFileManagerStore(props);

const cells = {
	MediaFileManagerCellDateUploaded,
	MediaFileManagerCellName,
	MediaFileManagerCellSize,
	MediaFileManagerCellType,
};
</script>
