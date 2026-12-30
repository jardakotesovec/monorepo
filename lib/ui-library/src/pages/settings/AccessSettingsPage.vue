<template>
	<SettingsPage
		name="access"
		:title="t('navigation.access')"
		:get-tabs="getTabs"
		:is-about-submissions="false"
	/>
</template>

<script setup>
import {useDataChangedProvider} from '@/composables/useDataChangedProvider';
import {useLocalize} from '@/composables/useLocalize';
import {useSessionStore} from '@/stores/sessionStore';
import SettingsPage from './SettingsPage.vue';
import {formTab} from './settingsFormTab.js';
import NotifyUsers from './access/NotifyUsers.vue';
import RolesTab from './access/RolesTab.vue';
import UsersTab from './access/UsersTab.vue';
import {
	addOrcidFields,
	addSiteAccessFields,
	toOrcidRequest,
} from './access/accessForms.js';

const {t} = useLocalize();
const session = useSessionStore();
// The users and invitations name the roles.
useDataChangedProvider();

function getTabs() {
	const canConfigure = session.can('manageSettings');

	return [
		{id: 'users', label: t('manager.users'), component: UsersTab},
		{id: 'roles', label: t('manager.roles'), component: RolesTab},
		session.context.features.bulkEmails && {
			id: 'notify',
			label: t('manager.setup.notifyUsers'),
			component: NotifyUsers,
		},
		canConfigure &&
			formTab('access', t('manager.siteAccessOptions.siteAccessOptions'), {
				id: 'userAccess',
				group: 'access',
				addFields: addSiteAccessFields,
			}),
		canConfigure &&
			formTab('orcidSettings', t('orcid.displayName'), {
				id: 'orcid',
				group: 'orcid',
				addFields: addOrcidFields,
				toRequest: toOrcidRequest,
			}),
	].filter(Boolean);
}
</script>
