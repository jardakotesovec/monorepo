import {computed} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';

/**
 * The start page of the administration
 *
 * Plugins add a panel with
 * `storeExtend('adminPage', ({store}) => store.extender.extendFn('getPanels', (panels) => [...panels, {…}]))`.
 */
export const useAdminPageStore = defineComponentStore('adminPage', () => {
	const {t} = useLocalize();
	const {notify} = useNotify();
	const {confirmRequest} = useConfirmedRequest();
	const extender = useExtender();
	const fns = extender.addFns({getPanels});

	/** `{id, title, description, actions: [{label, route}, {label, callback}]}` */
	function getPanels() {
		return [
			{
				id: 'siteManagement',
				title: t('admin.siteManagement'),
				description: t('admin.siteManagement.description'),
				actions: [
					{label: t('admin.hostedContexts'), route: 'contexts'},
					{label: t('admin.siteSettings'), route: 'siteSettings'},
				],
			},
			{
				id: 'systemInformation',
				title: t('admin.systemInformation'),
				description: t('admin.systemInformation.description'),
				actions: [
					{label: t('admin.systemInformation.view'), route: 'systemInfo'},
				],
			},
			{
				id: 'sessions',
				title: t('admin.expireSessions'),
				description: t('admin.expireSessions.description'),
				actions: [{label: t('admin.expireSessions'), callback: endSessions}],
			},
			{
				id: 'cache',
				title: t('admin.deleteCache'),
				description: t('admin.deleteCache.description'),
				actions: [{label: t('admin.deleteCache'), callback: clearCache}],
			},
			{
				id: 'jobs',
				title: t('navigation.tools.jobs'),
				description: t('navigation.tools.jobs.description'),
				actions: [
					{label: t('navigation.tools.jobs.view'), route: 'jobs'},
					{
						label: t('navigation.tools.jobs.failed.view'),
						route: 'failedJobs',
					},
				],
			},
		];
	}

	function endSessions() {
		confirmRequest({
			title: t('admin.expireSessions'),
			message: t('admin.confirmExpireSessions'),
			path: 'sessions',
			confirmLabel: t('admin.expireSessions'),
			// The own session is one of them.
			onDone: () => useUrl('login').redirectToPage(),
		});
	}

	async function clearCache() {
		const {fetch, isSuccess} = useFetch(useUrl('cache').apiUrl, {
			method: 'DELETE',
		});
		await fetch();
		if (isSuccess.value) {
			notify(t('admin.cacheDeleted'), 'success');
		}
	}

	return {panels: computed(() => fns.getPanels()), extender};
});
