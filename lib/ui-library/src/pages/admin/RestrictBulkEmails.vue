<template>
	<SettingsForm
		v-if="session.journal.features.bulkEmails"
		id="restrictBulkEmails"
		group="emails"
		:add-fields="addFields"
		:to-request="
			({disableBulkEmailUserGroups}) => ({disableBulkEmailUserGroups})
		"
	/>
	<p
		v-else
		v-strip-unsafe-html="
			t('admin.settings.disableBulkEmailRoles.contextDisabled', {
				siteSettingsUrl,
			})
		"
		class="p-4"
	></p>
</template>

<script setup>
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import {escapeHtml} from '@/utils/html';
import SettingsForm from '../settings/SettingsForm.vue';

/** The roles to which the managers of the journal cannot write all at once. */
const {t, localize} = useLocalize();
const session = useSessionStore();
const siteSettingsUrl = `${pkp.site.baseUrl}/index/admin/settings#setup/bulkEmails`;

async function addFields({addFieldOptions}) {
	const {data, fetch} = useFetch(useUrl('userGroups').apiUrl);
	await fetch();

	addFieldOptions('disableBulkEmailUserGroups', 'checkbox', {
		label: t('admin.settings.disableBulkEmailRoles.label'),
		description: t('admin.settings.disableBulkEmailRoles.description', {
			siteSettingsUrl,
		}),
		options: (data.value?.data ?? []).map(({id, name}) => ({
			value: id,
			label: escapeHtml(localize(name)),
		})),
	});
}
</script>
