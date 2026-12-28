<template>
	<div>
		<PkpTable :show-spinner="fileManagerStore.isLoading">
			<template #label>
				<h3 class="">
					{{ fileManagerStore.managerConfig.title }}
				</h3>
			</template>
			<template v-if="fileManagerStore.managerConfig.description" #description>
				<p>
					{{ fileManagerStore.managerConfig.description }}
				</p>
			</template>
			<template v-if="fileManagerStore.topItems.length" #top-controls>
				<div class="flex gap-x-2">
					<component
						:is="Components[action.component] || action.component"
						v-bind="action.props || {}"
						v-for="(action, i) in fileManagerStore.topItems"
						:key="i"
					></component>
				</div>
			</template>
			<TableHeader>
				<TableColumn v-for="(column, i) in fileManagerStore.columns" :key="i">
					<span :class="column.headerSrOnly ? 'sr-only' : ''">
						{{ column.header }}
					</span>
				</TableColumn>
			</TableHeader>
			<TableBody
				:empty-text="fileManagerStore.isLoading ? t('common.loading') : ''"
			>
				<TableRow v-for="file in fileManagerStore.files" :key="file.id">
					<component
						:is="Components[column.component] || column.component"
						v-for="(column, i) in fileManagerStore.columns"
						:key="i"
						:file="file"
						v-bind="column.props"
					></component>
				</TableRow>
			</TableBody>
			<template v-if="fileManagerStore.bottomItems.length" #bottom-controls>
				<component
					:is="Components[action.component] || action.component"
					v-bind="action.props || {}"
					v-for="(action, i) in fileManagerStore.bottomItems"
					:key="i"
				></component>
			</template>
		</PkpTable>
	</div>
</template>
<script setup>
import PkpTable from '@/components/Table/Table.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableRow from '@/components/Table/TableRow.vue';

import {useLocalize} from '@/composables/useLocalize';
import {fileLists} from './fileLists.js';
import {useFileManagerStore} from './fileManagerStore.js';
import FileManagerCellSelect from './FileManagerCellSelect.vue';
import FileManagerCellNumero from './FileManagerCellNumero.vue';
import FileManagerCellFileName from './FileManagerCellFileName.vue';
import FileManagerCellDateUploaded from './FileManagerCellDateUploaded.vue';
import FileManagerCellType from './FileManagerCellType.vue';
import FileManagerCellMoreActions from './FileManagerCellMoreActions.vue';
import FileManagerActionButton from './FileManagerActionButton.vue';

const Components = {
	FileManagerCellSelect,
	FileManagerCellNumero,
	FileManagerCellFileName,
	FileManagerCellDateUploaded,
	FileManagerCellType,
	FileManagerCellMoreActions,
	FileManagerActionButton,
};

const props = defineProps({
	/** Which list, see fileLists.js */
	namespace: {
		type: String,
		required: true,
		validator: (value) => value in fileLists,
	},
	/** From the API, at least `id` and `locale` */
	submission: {type: Object, required: true},
	/** The stage of the workflow in which the list is shown */
	stage: {type: String, default: null},
	/** For the files of the review: their round */
	reviewRound: {type: Object, default: null},
	/** For the files of a reviewer: the review */
	reviewAssignmentId: {type: Number, default: null},
	/** The list has boxes to choose files, and no buttons that change anything */
	canPick: {type: Boolean, default: false},
	/** With `canPick`, for `v-model:selected-files`: the files that are chosen */
	selectedFiles: {type: Array, default: () => []},
	/** Hides the actions that change files */
	readOnly: {type: Boolean, default: false},
});

const emit = defineEmits(['update:selectedFiles']);

const {t} = useLocalize();

/** The same list can be on the page twice, e.g. in a window over it. */
function getStoreName() {
	const {namespace, canPick, readOnly} = props;

	return [namespace, canPick && 'PICK', readOnly && 'READ_ONLY']
		.filter(Boolean)
		.join('_');
}
const fileManagerStore = useFileManagerStore({props, emit}, getStoreName());
</script>
