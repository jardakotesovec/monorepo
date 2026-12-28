<template>
	<div class="submissionList text-base-normal">
		<h1 class="flex items-center pb-6 text-5xl-bold">
			<template v-if="store.currentView">
				{{ store.currentView.label }} ({{ store.pagination.itemCount }})
			</template>
			<span class="ms-3">
				<Spinner
					size-variant="big"
					:class="store.isLoading ? '' : 'invisible'"
				/>
			</span>
		</h1>

		<div class="mt-2 flex flex-wrap justify-between gap-3">
			<div
				v-for="(controls, side) in [store.leftControls, store.rightControls]"
				:key="side"
				class="flex items-center gap-x-3"
			>
				<component
					:is="Components[control.component] ?? control.component"
					v-for="(control, index) in controls"
					:key="index"
					v-bind="control.props"
				/>
			</div>
		</div>

		<DashboardActiveFilters
			class="mt-4"
			:active-filters-list="store.activeFilters"
			:search-phrase="store.searchPhrase"
			@clear-filters="store.clearFilters"
			@remove-filter="store.removeFilter"
			@clear-search="store.setSearchPhrase('')"
		/>
		<DashboardTable class="mt-4" />
	</div>
</template>

<script setup>
import Spinner from '@/components/Spinner/Spinner.vue';
import DashboardActiveFilters from './components/DashboardActiveFilters.vue';
import DashboardControlBulkActions from './components/DashboardControlBulkActions.vue';
import DashboardControlBulkDeleteButton from './components/DashboardControlBulkDeleteButton.vue';
import DashboardControlFilters from './components/DashboardControlFilters.vue';
import DashboardControlSearch from './components/DashboardControlSearch.vue';
import DashboardTable from './components/DashboardTable/DashboardTable.vue';
import {useDashboardPageStore} from './dashboardPageStore';

const props = defineProps({
	/** See DashboardPage */
	list: {type: String, required: true},
});

const Components = {
	DashboardControlBulkActions,
	DashboardControlBulkDeleteButton,
	DashboardControlFilters,
	DashboardControlSearch,
};

const store = useDashboardPageStore(props);
</script>
