import {computed} from 'vue';
import {useExtender} from '@/composables/useExtender';
import {useLocalize} from '@/composables/useLocalize';
import {useSubmissionParts} from '@/composables/useSubmissionParts';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {buildFunderForm} from './funderForm.js';
import {useFunderManagerConfig} from './useFunderManagerConfig.js';

/** Who paid for the research, with the grants */
export const useFunderManagerStore = defineComponentStore(
	'funderManager',
	(props) => {
		const {t} = useLocalize();
		const extender = useExtender();
		const fns = extender.addFns(useFunderManagerConfig());

		const path = `submissions/${props.submission.id}/funders`;
		const {
			items: funders,
			isLoading,
			ordering,
			openPartForm,
			confirmDeletePart,
		} = useSubmissionParts(path, 'funderIds');

		const columns = computed(() => fns.getColumns());

		function openFunderForm(title, funder) {
			openPartForm({
				id: 'funder',
				title,
				build: (form) =>
					buildFunderForm(form, {
						path,
						publication: props.publication,
						funder,
					}),
			});
		}

		function funderAdd() {
			openFunderForm(t('submission.funders.addFunder.title'));
		}

		function funderEdit({funder}) {
			openFunderForm(t('submission.funders.editFunder.title'), funder);
		}

		function funderDelete({funder}) {
			confirmDeletePart(funder, {
				title: t('common.delete'),
				message: t('common.confirmDelete'),
			});
		}

		return {
			funders,
			columns,
			isLoading,
			ordering: computed(() =>
				props.submission.can.updateFunders ? ordering : null,
			),
			extender,
			getItemActions: (funder) =>
				fns.getItemActions({funder, submission: props.submission}),
			funderAdd,
			funderEdit,
			funderDelete,
		};
	},
);
