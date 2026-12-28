import {computed, ref} from 'vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';

/** Choosing and deleting submissions that were begun and never completed. */
export function useDashboardBulkDelete({submissions, onDeleted}) {
	const {t} = useLocalize();
	const {openDialog} = useModal();

	const bulkDeleteSelectionEnabled = ref(false);
	const bulkDeleteSelectedItems = ref([]);

	const bulkDeletableIds = computed(() =>
		submissions.value
			.filter((submission) => submission.isDraft && submission.can?.delete)
			.map(({id}) => id),
	);

	function bulkDeleteSelectionEnable() {
		bulkDeleteSelectionEnabled.value = true;
	}

	function bulkDeleteReset() {
		bulkDeleteSelectionEnabled.value = false;
		bulkDeleteSelectedItems.value = [];
	}

	function bulkDeleteSelect(id, isSelected) {
		bulkDeleteSelectedItems.value = bulkDeleteSelectedItems.value
			.filter((other) => other !== id)
			.concat(isSelected ? [id] : []);
	}

	function bulkDeleteConfirm() {
		const {apiUrl} = useUrl('submissions');
		const {fetch, isSuccess} = useFetch(apiUrl, {
			method: 'DELETE',
			body: {ids: bulkDeleteSelectedItems.value},
		});

		openDialog({
			title: t('dashboard.submissions.incomplete.bulkDelete.confirm'),
			message: t('dashboard.submissions.incomplete.bulkDelete.body'),
			actions: [
				{
					label: t('common.confirm'),
					isPrimary: true,
					callback: async (close) => {
						await fetch();
						close();
						if (isSuccess.value) {
							bulkDeleteReset();
							onDeleted();
						}
					},
				},
				{
					label: t('common.cancel'),
					isWarnable: true,
					callback: (close) => close(),
				},
			],
			modalStyle: 'negative',
		});
	}

	return {
		bulkDeletableIds,
		bulkDeleteSelectionEnabled,
		bulkDeleteSelectionEnable,
		bulkDeleteSelectedItems,
		bulkDeleteSelect,
		bulkDeleteReset,
		bulkDeleteConfirm,
	};
}
