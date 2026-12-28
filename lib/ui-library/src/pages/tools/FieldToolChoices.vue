<template>
	<fieldset
		class="pkpFormField"
		:aria-describedby="fieldErrors.length ? errorId : undefined"
	>
		<legend class="pkpFormFieldLabel">{{ label }}</legend>
		<div class="my-2 flex flex-wrap gap-x-6 gap-y-2 text-base-normal">
			<label
				v-for="{isAll, text} in modes"
				:key="String(isAll)"
				class="flex items-center gap-x-2"
			>
				<input
					type="radio"
					:name="`${name}-mode`"
					:checked="value.all === isAll"
					@change="change({all: isAll})"
				/>
				{{ text }}
			</label>
		</div>
		<template v-if="!value.all">
			<FilterBar v-if="filters.length" :filters="filters" @change="filter" />
			<ItemTable
				:label="t('manager.importExport.chosen', {count: value.ids.length})"
				:items="items"
				:columns="columns"
				:cells="{ToolChoiceCellSelect, ToolChoiceCellTitle}"
				:pagination="pagination"
				:is-loading="isLoading"
				:empty-text="t('common.noItemsFound')"
				@set-page="(page) => (currentPage = page)"
			>
				<template #top-controls>
					<Search
						:search-phrase="searchPhrase"
						@search-phrase-changed="search"
					/>
					<PkpButton :is-disabled="!items.length" @click="choosePage">
						{{
							isPageChosen
								? t('manager.importExport.deselectPage')
								: t('manager.importExport.selectPage')
						}}
					</PkpButton>
				</template>
			</ItemTable>
		</template>
		<FieldError
			v-if="fieldErrors.length"
			:id="errorId"
			:messages="fieldErrors"
		/>
	</fieldset>
</template>

<script setup>
import {computed, ref, watch} from 'vue';
import {useRoute} from 'vue-router';
import PkpButton from '@/components/Button/Button.vue';
import FilterBar from '@/components/Filter/FilterBar.vue';
import FieldError from '@/components/Form/FieldError.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import Search from '@/components/Search/Search.vue';
import {useFieldStatus} from '@/components/Form/useFieldStatus';
import {useFetchPaginated} from '@/composables/useFetchPaginated';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import ToolChoiceCellSelect from './ToolChoiceCellSelect.vue';
import ToolChoiceCellTitle from './ToolChoiceCellTitle.vue';

/** Chooses what is exported: everything, or some of it from a list with a search */
const props = defineProps({
	name: {type: String, required: true},
	label: {type: String, required: true},
	value: {type: Object, required: true},
	isRequired: {type: Boolean, default: false},
	allErrors: {type: Object, default: () => ({})},
	/** In the API, of the list to choose from */
	path: {type: String, required: true},
	/** What the list has, e.g. `submissions`, as the API says it */
	selects: {type: String, required: true},
});

const emit = defineEmits(['change']);

const {t} = useLocalize();
const route = useRoute();
const {fieldErrors, errorId} = useFieldStatus(props);

const searchPhrase = ref('');
/** For the API, e.g. `{stages: ['review']}` */
const chosenFilters = ref({});
const currentPage = ref(1);
const {data, items, pagination, isLoading, fetch} = useFetchPaginated(
	useUrl(props.path).apiUrl,
	{
		query: computed(() => ({
			...(searchPhrase.value && {search: searchPhrase.value}),
			...chosenFilters.value,
		})),
		currentPage,
		pageSize: 20,
	},
);
// Also when somebody comes back from another tab, where they may have imported more.
watch(
	[searchPhrase, chosenFilters, currentPage, () => route.hash],
	() => fetch(),
	{immediate: true},
);

/** The API says what the list can be narrowed by. */
const filters = computed(() =>
	(data.value?.filters ?? []).map((filter) => ({
		...filter,
		value: [chosenFilters.value[filter.name]].flat()[0],
	})),
);

function search(phrase) {
	searchPhrase.value = phrase;
	currentPage.value = 1;
}

function filter(name, value) {
	const {isList} = filters.value.find((filter) => filter.name === name);
	chosenFilters.value = {
		...chosenFilters.value,
		[name]: isList && value ? [value] : value || undefined,
	};
	currentPage.value = 1;
}

const modes = computed(() => [
	{isAll: false, text: t('manager.importExport.choice.some')},
	{isAll: true, text: t('manager.importExport.choice.all')},
]);

const columns = computed(() => [
	{
		header: t('common.select'),
		headerSrOnly: true,
		component: 'ToolChoiceCellSelect',
		props: {ids: props.value.ids, onChoose: choose},
	},
	{
		header: t('common.title'),
		component: 'ToolChoiceCellTitle',
		props: {
			isSubmission: ['submissions', 'publishedArticles'].includes(
				props.selects,
			),
		},
	},
	{header: t('common.id'), props: {getText: ({id}) => id}},
]);

function change(changes) {
	emit('change', props.name, 'value', {...props.value, ...changes});
}

function choose(ids, isChosen) {
	const others = props.value.ids.filter((id) => !ids.includes(id));
	change({ids: isChosen ? [...others, ...ids] : others});
}

const isPageChosen = computed(
	() =>
		items.value.length > 0 &&
		items.value.every(({id}) => props.value.ids.includes(id)),
);

function choosePage() {
	choose(
		items.value.map(({id}) => id),
		!isPageChosen.value,
	);
}
</script>
