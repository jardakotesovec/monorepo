import {useLocalize} from '@/composables/useLocalize';

const {tk} = useLocalize();

/** For applications that give DOIs */
export const doiRoutes = [
	{
		path: '/dois',
		name: 'dois',
		component: () => import('@/pages/dois/DoisPage.vue'),
		meta: {
			title: tk('doi.manager.displayName'),
			requires: {permission: 'manageDois', feature: 'dois'},
		},
	},
];
