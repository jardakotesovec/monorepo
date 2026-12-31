import {computed, ref} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import ProfileContact from './ProfileContact.vue';
import ProfileForm from './ProfileForm.vue';
import ProfileIdentity from './ProfileIdentity.vue';
import ProfileTokens from './ProfileTokens.vue';
import {useProfileForms} from './useProfileForms.js';

/** The own account */
export const useProfilePageStore = defineComponentStore('profilePage', () => {
	const extender = useExtender();
	const {t} = useLocalize();
	const session = useSessionStore();
	const profile = ref(null);

	const {data, fetch} = useFetch(useUrl('me/profile').apiUrl);

	async function load() {
		await fetch();
		profile.value = data.value?.data ?? null;
	}
	load();

	const forms = useProfileForms(profile);
	const formTab = (id, label, build, props = {}) => ({
		id,
		label,
		component: ProfileForm,
		props: {id, build, ...props},
	});

	const {getTabs} = extender.addFns({
		getTabs: () => {
			// Signing in and keys belong to the person alone, not to who works in their name.
			const isOwner = !session.user.impersonator;

			return [
				{
					id: 'identity',
					label: t('user.profile.identity'),
					component: ProfileIdentity,
				},
				{
					id: 'contact',
					label: t('user.profile.contact'),
					component: ProfileContact,
				},
				formTab('roles', t('user.roles'), forms.buildRoles),
				formTab('publicProfile', t('user.profile.public'), forms.buildPublic),
				isOwner &&
					formTab('changePassword', t('user.password'), forms.buildPassword, {
						startsAgain: true,
					}),
				formTab(
					'notificationSettings',
					t('notification.notifications'),
					forms.buildNotifications,
					{description: t('account.delivery.description')},
				),
				isOwner && {
					id: 'apiSettings',
					label: t('user.apiKey'),
					component: ProfileTokens,
				},
			].filter(Boolean);
		},
	});
	const tabs = computed(() => getTabs());

	const changedForms = ref(new Set());

	function setChanged(id, isChanged) {
		changedForms.value[isChanged ? 'add' : 'delete'](id);
	}

	/** The name and the initials are in the header too. */
	async function onSaved() {
		await Promise.all([load(), session.reload()]);
	}

	return {
		profile,
		load,
		forms,
		tabs,
		changedForms,
		setChanged,
		onSaved,
		extender,
	};
});
