<template>
	<ListPanel
		class="listPanel--selectReviewer"
		:items="items"
		:is-sidebar-visible="isSidebarVisible"
	>
		<template #header>
			<PkpHeader>
				<h3>{{ title }}</h3>
				<Spinner v-if="isLoading" />
				<template #actions>
					<Search
						:search-phrase="search"
						:search-label="t('common.search')"
						@search-phrase-changed="setSearch"
					/>
					<PkpButton
						v-if="!pool"
						:is-active="isSidebarVisible"
						:aria-expanded="isSidebarVisible ? 'true' : 'false'"
						@click="isSidebarVisible = !isSidebarVisible"
					>
						<Icon icon="Filter" class="h-4 w-4" :inline="true" />
						{{ t('common.filter') }}
					</PkpButton>
				</template>
			</PkpHeader>
		</template>
		<template #sidebar>
			<PkpHeader :is-one-line="false">
				<h4 class="flex items-center">
					<Icon icon="Filter" class="me-1 h-4 w-4" :inline="true" />
					{{ t('common.filter') }}
				</h4>
			</PkpHeader>
			<component
				:is="
					filter.component === 'FilterSliderMultirange'
						? FilterSliderMultirange
						: FilterSlider
				"
				v-for="filter in filters"
				:key="filter.param"
				v-bind="getFilterProps(filter)"
				:is-filter-active="filter.param in activeFilters"
				@add-filter="setFilter"
				@update-filter="setFilter"
				@remove-filter="removeFilter"
			/>
		</template>
		<template #itemsEmpty>
			{{ isLoading ? t('common.loading') : t('reviewer.list.empty') }}
		</template>
		<template #item="{item}">
			<ReviewerCandidateItem
				:candidate="item"
				:select-label="selectLabel"
				@select="emit('select', item)"
			/>
		</template>
		<template #footer>
			<Pagination
				v-if="pagination.pageCount > 1"
				:current-page="page"
				:is-loading="isLoading"
				:last-page="pagination.pageCount"
				@set-page="(number) => (page = number)"
			/>
		</template>
	</ListPanel>
</template>

<script setup>
import {computed, ref, watch} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import FilterSlider from '@/components/Filter/FilterSlider.vue';
import FilterSliderMultirange from '@/components/Filter/FilterSliderMultirange.vue';
import PkpHeader from '@/components/Header/Header.vue';
import Icon from '@/components/Icon/Icon.vue';
import ListPanel from '@/components/ListPanel/ListPanel.vue';
import Pagination from '@/components/Pagination/Pagination.vue';
import Search from '@/components/Search/Search.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useFetchPaginated} from '@/composables/useFetchPaginated';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import ReviewerCandidateItem from './ReviewerCandidateItem.vue';
import {
	getCandidateFilters,
	toCandidateQuery,
} from './reviewerCandidateFilters';

const props = defineProps({
	title: {type: String, required: true},
	submissionId: {type: Number, required: true},
	reviewRoundId: {type: Number, required: true},
	/** `others` for people of the journal who do not review yet */
	pool: {type: String, default: undefined},
	selectLabel: {type: String, required: true},
});
const emit = defineEmits([
	/** With the person, as the API describes them */
	'select',
]);

const {t} = useLocalize();

const filters = getCandidateFilters(t);
const activeFilters = ref({});
const search = ref('');
const page = ref(1);
const isSidebarVisible = ref(false);

const query = computed(() => ({
	reviewRoundId: props.reviewRoundId,
	...(props.pool && {pool: props.pool}),
	...(search.value && {search: search.value}),
	...toCandidateQuery(filters, activeFilters.value),
}));

const {items, isLoading, pagination, fetch} = useFetchPaginated(
	useUrl(`submissions/${props.submissionId}/reviewerCandidates`).apiUrl,
	{currentPage: page, pageSize: 20, query},
);
watch([query, page], () => fetch(), {immediate: true});

// What is on another page of one list is not on that page of another one.
function setSearch(phrase) {
	page.value = 1;
	search.value = phrase;
}

/** What is only for the list itself would become attributes in the page. */
function getFilterProps(filter) {
	const props = {...filter};
	delete props.component;
	delete props.toQuery;
	return props;
}

function setFilter(param, value) {
	page.value = 1;
	activeFilters.value = {...activeFilters.value, [param]: value};
}

function removeFilter(param) {
	page.value = 1;
	activeFilters.value = Object.fromEntries(
		Object.entries(activeFilters.value).filter(([name]) => name !== param),
	);
}
</script>
