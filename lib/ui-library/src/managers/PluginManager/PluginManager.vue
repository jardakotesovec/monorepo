<template>
	<div>
		<Notification
			v-if="pluginManagerStore.unreadable"
			type="warning"
			class="mb-4"
		>
			{{
				t('manager.plugins.unreadable', {
					names: pluginManagerStore.unreadable,
				})
			}}
		</Notification>
		<ItemTable
			:label="t('manager.plugins.installed')"
			item-key="name"
			:items="pluginManagerStore.plugins"
			:columns="pluginManagerStore.columns"
			:cells="cells"
			:get-item-title="(plugin) => plugin.title"
			:get-item-actions="pluginManagerStore.getItemActions"
			:is-loading="pluginManagerStore.isLoading"
			:empty-text="
				pluginManagerStore.searchPhrase
					? t('common.noItemsFound')
					: session.context
						? t('manager.plugins.noneInstalled')
						: t('manager.plugins.noneForSite')
			"
			@action="(name, plugin) => pluginManagerStore[name](plugin)"
		>
			<template #top-controls>
				<Search
					:search-phrase="pluginManagerStore.searchPhrase"
					@search-phrase-changed="pluginManagerStore.setSearchPhrase"
				/>
			</template>
		</ItemTable>
	</div>
</template>

<script setup>
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import Notification from '@/components/Notification/Notification.vue';
import Search from '@/components/Search/Search.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useSessionStore} from '@/stores/sessionStore';
import PluginManagerCellName from './PluginManagerCellName.vue';
import {usePluginManagerStore} from './pluginManagerStore.js';

const {t} = useLocalize();
const session = useSessionStore();
const pluginManagerStore = usePluginManagerStore();
const cells = {PluginManagerCellName};
</script>
