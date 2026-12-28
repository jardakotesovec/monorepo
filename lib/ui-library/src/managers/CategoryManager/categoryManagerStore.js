import {computed, ref} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';
import {buildCategoryTree, countSubcategories} from './categoryTree.js';
import {buildCategoryForm} from './categoryForm.js';
import {useCategoryManagerConfig} from './useCategoryManagerConfig.js';
import CategoryDeleteDialogBody from './CategoryDeleteDialogBody.vue';

export const useCategoryManagerStore = defineComponentStore(
	'categoryManager',
	() => {
		const {t, localize} = useLocalize();
		const {openDialog} = useModal();
		const {openForm} = useFormModal();
		const extender = useExtender();
		const config = extender.addFns(useCategoryManagerConfig());

		const {apiUrl} = useUrl('categories');
		const {data, fetch: fetchCategories, isLoading} = useFetch(apiUrl);
		const {apiUrl: editorsUrl} = useUrl('assignableEditors');
		const {data: editors, fetch: fetchEditors} = useFetch(editorsUrl);
		fetchCategories();
		const editorsLoaded = fetchEditors();

		const categories = computed(() =>
			buildCategoryTree(data.value?.data ?? []),
		);
		const columns = computed(() => config.getColumns());

		const expandedIds = ref(new Set());
		const isExpanded = (id) => expandedIds.value.has(id);

		function toggleExpanded(id) {
			if (!expandedIds.value.delete(id)) {
				expandedIds.value.add(id);
			}
		}

		async function openCategoryForm(title, {category, parentId}) {
			await editorsLoaded;
			openForm({
				id: 'category',
				title,
				context: {category},
				build: (form) =>
					buildCategoryForm(form, {
						category,
						parentId,
						categories: data.value?.data ?? [],
						assignableEditors: editors.value?.data ?? [],
					}),
				message: t('manager.category.saved'),
				onSaved: async (saved) => {
					await fetchCategories();
					if (saved.parentId) {
						expandedIds.value.add(saved.parentId);
					}
				},
			});
		}

		/** Without a category, the new one is at the top. */
		function categoryAdd(parent = null) {
			openCategoryForm(t('grid.category.add'), {parentId: parent?.id});
		}

		function categoryEdit(category) {
			openCategoryForm(t('grid.category.edit'), {category});
		}

		function categoryDelete(category) {
			const title = localize(category.title);
			const subCategoryCount = countSubcategories(category);
			const {apiUrl} = useUrl(`categories/${category.id}`);
			const {fetch, isSuccess} = useFetch(apiUrl, {method: 'DELETE'});

			openDialog({
				title: t('manager.category.delete.confirmationTitle', {title}),
				modalStyle: 'negative',
				bodyComponent: CategoryDeleteDialogBody,
				bodyProps: {
					title,
					subCategoryCount,
					onConfirm: async () => {
						await fetch();
						if (isSuccess.value) {
							openDialog({
								title: t('manager.category.deleted'),
								message: t('manager.category.deleted.description', {
									title,
									subCategoryCount,
								}),
								actions: [
									{
										label: t('manager.category.backToCategories'),
										callback: (close) => close(),
									},
								],
								modalStyle: 'primary',
							});
							await fetchCategories();
						}
					},
				},
			});
		}

		return {
			categories,
			columns,
			isLoading,
			isExpanded,
			toggleExpanded,
			getItemActions: config.getItemActions,
			categoryAdd,
			categoryEdit,
			categoryDelete,
			extender,
		};
	},
);
