import {computed, ref, watch} from 'vue';
import {useRouter} from 'vue-router';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useAnnouncer} from '@/composables/useAnnouncer';
import {useDataChanged} from '@/composables/useDataChanged';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFetchPaginated} from '@/composables/useFetchPaginated';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';
import UserInvitationManagerCancelInvitationDialogBody from './UserInvitationManagerCancelInvitationDialogBody.vue';
import {useUserInvitationManagerConfig} from './useUserInvitationManagerConfig.js';

export const useUserInvitationManagerStore = defineComponentStore(
	'userInvitationManager',
	() => {
		const extender = useExtender();
		const config = extender.addFns(useUserInvitationManagerConfig());
		const {t} = useLocalize();
		const {openDialog} = useModal();
		const {announce} = useAnnouncer();
		const router = useRouter();

		const currentPage = ref(1);
		const setCurrentPage = (page) => (currentPage.value = page);
		const {
			items: invitations,
			pagination,
			fetch: fetchInvitations,
		} = useFetchPaginated(useUrl('invitations').apiUrl, {
			currentPage,
			setCurrentPage,
			pageSize: 5,
		});

		watch(
			currentPage,
			async () => {
				announce(t('common.loading'));
				await fetchInvitations();
				announce(t('common.loaded'));
			},
			{immediate: true},
		);

		useDataChanged(fetchInvitations);

		function createInvitation() {
			router.push({name: 'settings.access.invite'});
		}

		/** What was sent cannot be changed. The new invitation takes its place. */
		function editInvitation({invitation}) {
			openDialog({
				title: t('userInvitation.edit.title'),
				message: t('userInvitation.edit.message'),
				modalStyle: 'primary',
				actions: [
					{
						label: t('userInvitation.edit.title'),
						isPrimary: true,
						callback: (close) => {
							close();
							router.push({
								name: 'settings.access.editInvitation',
								params: {invitationId: invitation.id},
							});
						},
					},
					{
						label: t('common.cancel'),
						isWarnable: true,
						callback: (close) => close(),
					},
				],
			});
		}

		function cancelInvitation({invitation}) {
			const {fetch: cancel, isSuccess} = useFetch(
				useUrl(`invitations/${invitation.id}/cancel`).apiUrl,
				{method: 'POST'},
			);

			openDialog({
				title: t('invitation.cancelInvite.title'),
				bodyComponent: UserInvitationManagerCancelInvitationDialogBody,
				bodyProps: {invitation},
				modalStyle: 'negative',
				actions: [
					{
						label: t('invitation.cancelInvite.title'),
						isWarnable: true,
						callback: async (close) => {
							await cancel();
							close();
							if (isSuccess.value) {
								await fetchInvitations();
							}
						},
					},
					{
						label: t('userInvitation.cancel.goBack'),
						callback: (close) => close(),
					},
				],
			});
		}

		const columns = computed(() => config.getColumns());
		const getItemActions = ({invitation}) =>
			config.getItemActions({invitation});

		return {
			invitations,
			pagination,
			setCurrentPage,
			columns,
			getItemActions,
			createInvitation,
			editInvitation,
			cancelInvitation,
			extender,
		};
	},
);
