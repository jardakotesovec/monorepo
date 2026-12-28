<template>
	<TabbedPage name="tools" :title="t('navigation.tools')" :get-tabs="getTabs" />
</template>

<script setup>
import TabbedPage from '@/components/TabbedPage/TabbedPage.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useSessionStore} from '@/stores/sessionStore';
import RightsReset from './RightsReset.vue';
import ToolList from './ToolList.vue';

const {t} = useLocalize();
const session = useSessionStore();

function getTabs() {
	return [
		{
			id: 'importexport',
			label: t('navigation.tools.importExport'),
			component: ToolList,
		},
		session.can('manageSettings') && {
			id: 'permissions',
			label: t('manager.setup.permissions'),
			component: RightsReset,
		},
	].filter(Boolean);
}
</script>
