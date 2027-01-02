import {computed, ref, watch} from 'vue';
import {useRouter} from 'vue-router';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFetchPaginated} from '@/composables/useFetchPaginated';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useRouteFilters} from '@/composables/useRouteFilters';
import {useRouteList} from '@/composables/useRouteList';
import {useSavedOrdering} from '@/composables/useSavedOrdering';
import {useSelectFilters} from '@/composables/useSelectFilters';
import {useUrl} from '@/composables/useUrl';
import {toCategoryOptions} from '@/pages/workflow/publication/categoryOptions.js';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {loadAll} from '@/utils/loadData.js';
import {buildEntriesForm} from './entriesForm.js';
import {useCatalogManagerConfig} from './useCatalogManagerConfig.js';

/**
 * The books that are online, and what is chosen for one page of the catalog: that of all
 * books, or of the series or category in the address.
 */
export const useCatalogManagerStore = defineComponentStore(
	'catalogManager',
	() => {
		const {t, localize} = useLocalize();
		const router = useRouter();
		const {openForm} = useFormModal();
		const {searchPhrase, currentPage, query, setSearchPhrase, setCurrentPage} =
			useRouteList();
		const {setFilters} = useRouteFilters();
		const extender = useExtender();
		const fns = extender.addFns(useCatalogManagerConfig());

		/**
		 * The page of the catalog
		 */
		const {data: series, fetch: fetchSeries} = useFetch(
			useUrl('sections').apiUrl,
		);
		const {data: categories, fetch: fetchCategories} = useFetch(
			useUrl('categories').apiUrl,
		);
		fetchSeries();
		fetchCategories();

		const {filters, filterQuery: place} = useSelectFilters(() =>
			[
				{
					name: 'sectionId',
					label: t('series.series'),
					options: (series.value?.data ?? []).map(({id, fullTitle}) => ({
						value: id,
						label: fullTitle,
					})),
				},
				{
					name: 'categoryId',
					label: t('catalog.manage.category'),
					options: toCategoryOptions(categories.value?.data ?? [], localize)
						.options,
				},
			].map((filter) => ({...filter, allLabel: t('common.all')})),
		);
		const placeName = computed(
			() =>
				filters.value
					.flatMap(({options, value}) =>
						options.filter((option) => option.value === value),
					)
					.at(0)?.label ?? t('navigation.catalog.allMonographs'),
		);

		function getKindOfPlace({sectionId, categoryId}) {
			if (sectionId) {
				return 'series';
			}
			return categoryId ? 'category' : 'catalog';
		}

		/** One or the other: a book is featured in a series or in a category. */
		function setPlace(name, value) {
			setFilters({
				sectionId: undefined,
				categoryId: undefined,
				[name]: value || undefined,
			});
		}

		/**
		 * Its books
		 */
		const {
			items: books,
			pagination,
			isLoading,
			fetch: fetchBooks,
		} = useFetchPaginated(useUrl('catalog').apiUrl, {
			query: computed(() => ({...query.value, ...place.value})),
			currentPage,
			setCurrentPage,
			pageSize: 30,
		});
		watch([searchPhrase, currentPage, place], fetchBooks, {immediate: true});

		/** On this page only */
		async function change({id}, changes) {
			const {fetch} = useFetch(useUrl(`catalog/${id}`, place).apiUrl, {
				method: 'PATCH',
				body: changes,
			});
			await fetch();
			await fetchBooks();
		}

		/**
		 * The order of the featured ones. All of them, also those on the next pages of the list
		 */
		const featured = ref(null);
		const ordering = useSavedOrdering({
			items: computed(() => featured.value ?? books.value),
			apiUrl: useUrl('catalog/order', place).apiUrl,
			name: 'submissionIds',
			onSaved: fetchBooks,
		});
		const {startSorting} = ordering;
		ordering.startSorting = async () => {
			featured.value = await loadAll('catalog', {
				...place.value,
				isFeatured: 1,
			});
			if (featured.value) {
				startSorting();
			}
			featured.value = null;
		};
		const canOrder = computed(
			() => books.value.filter(({isFeatured}) => isFeatured).length > 1,
		);

		return {
			books,
			pagination: computed(() =>
				ordering.sortingEnabled ? null : pagination.value,
			),
			isLoading,
			columns: computed(() =>
				fns.getColumns({
					isOrdering: ordering.sortingEnabled,
					place: getKindOfPlace(place.value),
				}),
			),
			getItemActions: (book) => fns.getItemActions(book),
			searchPhrase,
			setSearchPhrase,
			setCurrentPage,
			filters: computed(() => (ordering.sortingEnabled ? [] : filters.value)),
			setPlace,
			placeName,
			ordering: computed(() =>
				canOrder.value || ordering.sortingEnabled ? ordering : null,
			),
			extender,

			featureToggle: (book) => change(book, {isFeatured: !book.isFeatured}),
			newReleaseToggle: (book) =>
				change(book, {isNewRelease: !book.isNewRelease}),
			submissionOpen({id}) {
				window.location.href = router.resolve({
					name: 'dashboard.editorial',
					query: {workflowSubmissionId: id},
				}).href;
			},
			entryOpen({url}) {
				window.location.href = url;
			},
			entriesAdd: () =>
				openForm({
					id: 'catalogEntries',
					title: t('submission.catalogEntry.new'),
					build: buildEntriesForm,
					onSaved: fetchBooks,
				}),
		};
	},
);
