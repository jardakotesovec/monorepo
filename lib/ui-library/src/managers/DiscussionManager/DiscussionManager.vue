<template>
	<div data-cy="discussion-manager">
		<PkpTable :show-spinner="discussionManagerStore.isLoading">
			<template #label>
				<h3>{{ getStageTitle(stage) }}</h3>
			</template>
			<template #description>
				<p>{{ t('discussion.description') }}</p>
			</template>
			<template #top-controls>
				<div class="flex gap-x-2">
					<component
						:is="Components[action.component] || action.component"
						v-for="(action, i) in discussionManagerStore.topItems"
						v-bind="action.props || {}"
						:key="i"
					/>
				</div>
			</template>
			<TableHeader>
				<TableColumn
					v-for="(column, i) in discussionManagerStore.columns"
					:key="i"
				>
					<span
						:id="getColumnId(i)"
						:class="column.headerSrOnly ? 'sr-only' : ''"
					>
						{{ column.header }}
					</span>
				</TableColumn>
			</TableHeader>
			<TableBody>
				<TableRowGroupWrapper
					v-for="{status, items} in discussionManagerStore.groups"
					:key="status"
					:empty-text="
						discussionManagerStore.isLoading
							? t('common.loading')
							: t('grid.noItems')
					"
				>
					<TableRow>
						<TableRowGroup class="py-4">
							<Icon
								:icon="headings[status].icon"
								class="h-5 w-5"
								:class="status === 'closed' ? 'text-success' : 'text-primary'"
							/>
							<span class="ms-2">{{ headings[status].text }}</span>
						</TableRowGroup>
					</TableRow>
					<TableRow v-for="task in items" :key="task.id" :striped="false">
						<component
							:is="Components[column.component] || column.component"
							v-for="(column, i) in discussionManagerStore.columns"
							:key="i"
							v-bind="column.props || {}"
							:column-id="getColumnId(i)"
							:task="task"
						/>
					</TableRow>
				</TableRowGroupWrapper>
			</TableBody>
			<template
				v-if="discussionManagerStore.bottomItems.length"
				#bottom-controls
			>
				<component
					:is="Components[action.component] || action.component"
					v-for="(action, i) in discussionManagerStore.bottomItems"
					v-bind="action.props || {}"
					:key="i"
				/>
			</template>
		</PkpTable>
	</div>
</template>

<script setup>
import {useId} from 'vue';
import Icon from '@/components/Icon/Icon.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TableRow from '@/components/Table/TableRow.vue';
import TableRowGroup from '@/components/Table/TableRowGroup.vue';
import TableRowGroupWrapper from '@/components/Table/TableRowGroupWrapper.vue';
import {useLocalize} from '@/composables/useLocalize';
import DiscussionManagerActionButton from './DiscussionManagerActionButton.vue';
import DiscussionManagerCellActions from './DiscussionManagerCellActions.vue';
import DiscussionManagerCellActivity from './DiscussionManagerCellActivity.vue';
import DiscussionManagerCellClosed from './DiscussionManagerCellClosed.vue';
import DiscussionManagerCellDueDate from './DiscussionManagerCellDueDate.vue';
import DiscussionManagerCellName from './DiscussionManagerCellName.vue';
import DiscussionManagerCellStarted from './DiscussionManagerCellStarted.vue';
import {useDiscussionManagerStore} from './discussionManagerStore.js';
import {getStageTitle} from './discussions.js';

const props = defineProps({
	/** From the API, at least `id`. With `can.useEditorialTools` its files can be attached. */
	submission: {type: Object, required: true},
	/** The stage of the workflow in which the list is shown */
	stage: {type: String, required: true},
});

const Components = {
	DiscussionManagerActionButton,
	DiscussionManagerCellName,
	DiscussionManagerCellActivity,
	DiscussionManagerCellDueDate,
	DiscussionManagerCellStarted,
	DiscussionManagerCellClosed,
	DiscussionManagerCellActions,
};

const tableId = useId();
/** The header names the boxes in its column. */
const getColumnId = (index) => `${tableId}_${index}`;

const {t} = useLocalize();
const headings = {
	pending: {icon: 'New', text: t('common.yetToBegin')},
	inProgress: {icon: 'InProgress', text: t('common.inProgress')},
	closed: {icon: 'Complete', text: t('common.closed')},
};
const discussionManagerStore = useDiscussionManagerStore(props);
</script>
