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
import {buildSubscriptionTypeForm} from './subscriptionTypeForm.js';
import {useSubscriptionTypeManagerConfig} from './useSubscriptionTypeManagerConfig.js';

/** What readers and institutions can subscribe to */
export const useSubscriptionTypeManagerStore = defineComponentStore(
	'subscriptionTypeManager',
	() => {
		const {t} = useLocalize();
		const {openForm} = useFormModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const extender = useExtender();
		const fns = extender.addFns(useSubscriptionTypeManagerConfig());

		const {
			data,
			isLoading,
			fetch: fetchTypes,
		} = useFetch(useUrl('subscriptionTypes').apiUrl);
		fetchTypes();

		const subscriptionTypes = computed(() => data.value?.data ?? []);
		const columns = computed(() => fns.getColumns());

		const ordering = useSavedOrdering({
			items: subscriptionTypes,
			apiUrl: useUrl('subscriptionTypes/order').apiUrl,
			name: 'subscriptionTypeIds',
			onSaved: fetchTypes,
		});

		function openTypeForm(title, type) {
			openForm({
				id: 'subscriptionType',
				title,
				build: (form) => buildSubscriptionTypeForm(form, type),
				onSaved: fetchTypes,
			});
		}

		function subscriptionTypeAdd() {
			openTypeForm(t('manager.subscriptionTypes.create'));
		}

		function subscriptionTypeEdit(type) {
			openTypeForm(t('manager.subscriptionTypes.edit'), type);
		}

		function subscriptionTypeDelete({id, subscriptionCount}) {
			confirmRequest({
				title: t('common.delete'),
				message: subscriptionCount
					? t('manager.subscriptionTypes.confirmDelete')
					: t('manager.subscriptionTypes.confirmDelete.unused'),
				path: `subscriptionTypes/${id}`,
				onDone: () => {
					notify(t('common.changesSaved'), 'success');
					return fetchTypes();
				},
			});
		}

		return {
			subscriptionTypes,
			columns,
			isLoading,
			ordering,
			extender,
			getItemActions: (type) => fns.getItemActions(type),
			subscriptionTypeAdd,
			subscriptionTypeEdit,
			subscriptionTypeDelete,
		};
	},
);
