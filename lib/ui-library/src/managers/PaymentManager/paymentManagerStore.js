import {computed, watch} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useDownload} from '@/composables/useDownload';
import {useExtender} from '@/composables/useExtender';
import {useFetchPaginated} from '@/composables/useFetchPaginated';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useNotify} from '@/composables/useNotify';
import {useRouteList} from '@/composables/useRouteList';
import {useSelectFilters} from '@/composables/useSelectFilters';
import {useUrl} from '@/composables/useUrl';
import {escapeHtml} from '@/utils/html';
import PaymentDetailsModal from './PaymentDetailsModal.vue';
import {usePaymentManagerConfig} from './usePaymentManagerConfig.js';

/** What the journal received, `paymentManager_received`, or waits for, `paymentManager_open` */
export const usePaymentManagerStore = defineComponentStore(
	'paymentManager',
	(props) => {
		const {t} = useLocalize();
		const {openSideModal} = useModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const {download, isDownloading} = useDownload();
		const extender = useExtender();
		const fns = extender.addFns(usePaymentManagerConfig());
		const {
			searchPhrase,
			currentPage,
			query: searchQuery,
			setSearchPhrase,
			setCurrentPage,
		} = useRouteList();
		const {filters, filterQuery, isFiltered, setFilter} = useSelectFilters(() =>
			fns.getFilters(props),
		);
		const query = computed(() => ({
			...searchQuery.value,
			...filterQuery.value,
		}));

		const {
			items: payments,
			pagination,
			isLoading,
			fetch: fetchPayments,
		} = useFetchPaginated(
			useUrl(props.isOpen ? 'openPayments' : 'payments').apiUrl,
			{query, currentPage, setCurrentPage, pageSize: 30},
		);
		watch([() => JSON.stringify(query.value), currentPage], fetchPayments, {
			immediate: true,
		});

		const columns = computed(() => fns.getColumns(props));

		function changed() {
			notify(t('common.changesSaved'), 'success');
			return fetchPayments();
		}

		function describe({user, item, amount, currency}) {
			return escapeHtml(
				[user?.name, item.name, `${amount} ${currency ?? ''}`.trim()]
					.filter(Boolean)
					.join(' · '),
			);
		}

		/** The money has arrived, e.g. in the bank account. */
		function paymentConfirm(payment) {
			confirmRequest({
				title: t('manager.payment.confirm'),
				message: `<p>${t('manager.payment.confirm.description')}</p><p>${describe(payment)}</p>`,
				path: `openPayments/${payment.id}/confirm`,
				method: 'POST',
				modalStyle: 'primary',
				onDone: changed,
			});
		}

		function paymentDelete(payment) {
			confirmRequest({
				title: t('common.delete'),
				message: `<p>${t('manager.payment.confirmDelete')}</p><p>${describe(payment)}</p>`,
				path: `openPayments/${payment.id}`,
				onDone: changed,
			});
		}

		function paymentView(payment) {
			openSideModal(PaymentDetailsModal, {payment});
		}

		return {
			payments,
			columns,
			filters,
			setFilter,
			isLimited: computed(() => !!searchPhrase.value || isFiltered.value),
			pagination,
			isLoading,
			searchPhrase,
			setSearchPhrase,
			setCurrentPage,
			isDownloading,
			exportCsv: () => download('payments', {query: query.value}),
			extender,
			getItemActions: (payment) => fns.getItemActions(payment, props),
			paymentConfirm,
			paymentDelete,
			paymentView,
		};
	},
);
