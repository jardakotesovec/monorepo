import {computed} from 'vue';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useSavedOrdering} from '@/composables/useSavedOrdering';
import {useUrl} from '@/composables/useUrl';
import {useSectionManagerConfig} from '@/managers/SectionManager/useSectionManagerConfig.js';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {buildSectionForm} from './sectionForm.js';

/** The sections of a server, each with a page of its own. The table is that of a journal, the form is not. */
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
		fetchSections();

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

		function openSectionForm(title, section) {
			openForm({
				id: 'section',
				title,
				context: {section},
				build: (form) => buildSectionForm(form, {section}),
				onSaved: fetchSections,
			});
		}

		/** Whether authors can submit to it. */
		function sectionToggle({id, isInactive}) {
			confirmRequest({
				title: isInactive
					? t('grid.action.activate')
					: t('grid.action.deactivate'),
				message: isInactive
					? t('manager.sections.confirmActivateSection')
					: t('manager.sections.confirmDeactivateSection'),
				path: `sections/${id}`,
				method: 'PATCH',
				body: {isInactive: !isInactive},
				modalStyle: 'primary',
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
			sectionAdd: () => openSectionForm(t('manager.sections.create')),
			sectionEdit: (section) => openSectionForm(t('common.edit'), section),
			sectionToggle,
			sectionDelete: ({id}) =>
				confirmRequest({
					title: t('common.delete'),
					message: t('manager.sections.confirmDelete'),
					path: `sections/${id}`,
					onDone: changed,
				}),
		};
	},
);
