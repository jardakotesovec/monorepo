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
import {buildIssueGalleyForm} from './issueGalleyForm.js';
import {useIssueGalleyManagerConfig} from './useIssueGalleyManagerConfig.js';

/** Files with a whole issue, e.g. a PDF of it */
export const useIssueGalleyManagerStore = defineComponentStore(
	'issueGalleyManager',
	(props) => {
		const {t} = useLocalize();
		const {openForm} = useFormModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const extender = useExtender();
		const fns = extender.addFns(useIssueGalleyManagerConfig());

		const path = `issues/${props.issue.id}/galleys`;
		const {
			data,
			isLoading,
			fetch: fetchGalleys,
		} = useFetch(useUrl(path).apiUrl);
		fetchGalleys();

		const galleys = computed(() => data.value?.data ?? []);
		const columns = computed(() => fns.getColumns({issue: props.issue, path}));
		const ordering = useSavedOrdering({
			items: galleys,
			apiUrl: useUrl(`${path}/order`).apiUrl,
			name: 'galleyIds',
			onSaved: fetchGalleys,
		});

		function openGalleyForm(title, galley) {
			openForm({
				id: 'issueGalley',
				title,
				build: (form) =>
					buildIssueGalleyForm(form, {issue: props.issue, path, galley}),
				onSaved: fetchGalleys,
			});
		}

		function issueGalleyAdd() {
			openGalleyForm(t('grid.action.addIssueGalley'));
		}

		function issueGalleyEdit(galley) {
			openGalleyForm(t('editor.issues.editIssueGalley'), galley);
		}

		function issueGalleyDelete({id}) {
			confirmRequest({
				title: t('common.delete'),
				message: t('editor.issues.confirmDeleteGalley'),
				path: `${path}/${id}`,
				onDone: () => {
					notify(t('common.changesSaved'), 'success');
					return fetchGalleys();
				},
			});
		}

		return {
			galleys,
			columns,
			isLoading,
			ordering,
			extender,
			getItemActions: (galley) =>
				fns.getItemActions({galley, issue: props.issue}),
			issueGalleyAdd,
			issueGalleyEdit,
			issueGalleyDelete,
		};
	},
);
