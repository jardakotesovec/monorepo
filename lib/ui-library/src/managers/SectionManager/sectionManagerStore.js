import {computed} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useSavedOrdering} from '@/composables/useSavedOrdering';
import {useUrl} from '@/composables/useUrl';
import {buildSectionForm} from './sectionForm.js';
import {useSectionManagerConfig} from './useSectionManagerConfig.js';

export const useSectionManagerStore = defineComponentStore(
	'sectionManager',
	() => {
		const {t} = useLocalize();
		const {openForm} = useFormModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const extender = useExtender();
		const fns = extender.addFns(useSectionManagerConfig());

		const {
			data,
			isLoading,
			fetch: fetchSections,
		} = useFetch(useUrl('sections').apiUrl);
		const {data: editors, fetch: fetchEditors} = useFetch(
			useUrl('assignableEditors').apiUrl,
		);
		const {data: reviewForms, fetch: fetchReviewForms} = useFetch(
			useUrl('reviewForms').apiUrl,
		);
		fetchSections();
		const optionsLoaded = Promise.all([fetchEditors(), fetchReviewForms()]);

		const sections = computed(() => data.value?.data ?? []);
		const columns = computed(() => fns.getColumns());

		const ordering = useSavedOrdering({
			items: sections,
			apiUrl: useUrl('sections/order').apiUrl,
			name: 'sectionIds',
			onSaved: fetchSections,
		});

		function changed() {
			notify(t('common.changesSaved'), 'success');
			return fetchSections();
		}

		async function openSectionForm(title, section) {
			await optionsLoaded;
			openForm({
				id: 'section',
				title,
				context: {section},
				build: (form) =>
					buildSectionForm(form, {
						section,
						assignableEditors: editors.value?.data ?? [],
						reviewForms: reviewForms.value?.data ?? [],
					}),
				onSaved: fetchSections,
			});
		}

		function sectionAdd() {
			openSectionForm(t('manager.sections.create'));
		}

		function sectionEdit(section) {
			openSectionForm(t('common.edit'), section);
		}

		/** Whether authors can submit to it. */
		function sectionToggle(section) {
			confirmRequest({
				title: section.isInactive
					? t('grid.action.activate')
					: t('grid.action.deactivate'),
				message: section.isInactive
					? t('manager.sections.confirmActivateSection')
					: t('manager.sections.confirmDeactivateSection'),
				path: `sections/${section.id}`,
				method: 'PATCH',
				body: {isInactive: !section.isInactive},
				modalStyle: 'primary',
				onDone: changed,
			});
		}

		function sectionDelete(section) {
			confirmRequest({
				title: t('common.delete'),
				message: t('manager.sections.confirmDelete'),
				path: `sections/${section.id}`,
				onDone: changed,
			});
		}

		return {
			sections,
			columns,
			isLoading,
			ordering,
			extender,
			getItemActions: (section) => fns.getItemActions(section),
			sectionAdd,
			sectionEdit,
			sectionToggle,
			sectionDelete,
		};
	},
);
