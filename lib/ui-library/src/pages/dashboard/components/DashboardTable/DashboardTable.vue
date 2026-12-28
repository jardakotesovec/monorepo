<template>
	<div>
		<PkpTable
			:aria-label="store.currentView?.label"
			:sort-descriptor="store.sortDescriptor"
			@sort="store.applySort"
		>
			<TableHeader>
				<TableColumn v-if="store.bulkDeleteSelectionEnabled">
					<span class="sr-only">
						{{
							t(
								'dashboard.submissions.incomplete.bulkDelete.column.description',
							)
						}}
					</span>
				</TableColumn>
				<TableColumn
					v-for="column in store.columns"
					:id="column.id"
					:key="column.id"
					:allows-sorting="column.sortable"
				>
					{{ column.header }}
				</TableColumn>
			</TableHeader>
			<TableBody
				:empty-text="store.isLoading ? t('common.loading') : t('grid.noItems')"
			>
				<TableRow v-for="item in store.items" :key="item.id">
					<DashboardCellBulkDelete
						v-if="store.bulkDeleteSelectionEnabled"
						:item="item"
					/>
					<component
						:is="Cells[column.component] ?? column.component"
						v-for="column in store.columns"
						:key="column.id"
						:item="item"
					/>
				</TableRow>
			</TableBody>
		</PkpTable>
		<TablePagination
			:pagination="store.pagination"
			@set-page="store.setCurrentPage"
		/>
	</div>
</template>

<script setup>
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TablePagination from '@/components/Table/TablePagination.vue';
import TableRow from '@/components/Table/TableRow.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useDashboardPageStore} from '../../dashboardPageStore';
import DashboardCellBulkDelete from './DashboardCellBulkDelete.vue';
import DashboardCellId from './DashboardCellId.vue';
import DashboardCellReviewAssignmentActions from './DashboardCellReviewAssignmentActions.vue';
import DashboardCellReviewAssignmentActivity from './DashboardCellReviewAssignmentActivity.vue';
import DashboardCellReviewAssignmentTitle from './DashboardCellReviewAssignmentTitle.vue';
import DashboardCellSubmissionActions from './DashboardCellSubmissionActions.vue';
import DashboardCellSubmissionActivity from './DashboardCellSubmissionActivity.vue';
import DashboardCellSubmissionDays from './DashboardCellSubmissionDays.vue';
import DashboardCellSubmissionStage from './DashboardCellSubmissionStage.vue';
import DashboardCellSubmissionTitle from './DashboardCellSubmissionTitle.vue';

const {t} = useLocalize();
const Cells = {
	DashboardCellId,
	DashboardCellReviewAssignmentActions,
	DashboardCellReviewAssignmentActivity,
	DashboardCellReviewAssignmentTitle,
	DashboardCellSubmissionActions,
	DashboardCellSubmissionActivity,
	DashboardCellSubmissionDays,
	DashboardCellSubmissionStage,
	DashboardCellSubmissionTitle,
};

const store = useDashboardPageStore();
</script>
