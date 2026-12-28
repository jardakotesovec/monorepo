<template>
	<div class="flex flex-col gap-8">
		<div>
			<ItemTable
				:label="t('manager.navigationMenus')"
				:items="navigationMenuManagerStore.menus"
				:columns="navigationMenuManagerStore.menuColumns"
				:get-item-actions="navigationMenuManagerStore.getMenuActions"
				:is-loading="navigationMenuManagerStore.isLoading"
				@action="(name, menu) => navigationMenuManagerStore[name](menu)"
			>
				<template #top-controls>
					<PkpButton @click="navigationMenuManagerStore.menuAdd()">
						{{ t('grid.action.addNavigationMenu') }}
					</PkpButton>
				</template>
			</ItemTable>
		</div>
		<div>
			<ItemTable
				:label="t('manager.navigationMenuItems')"
				:items="navigationMenuManagerStore.menuItems"
				:columns="navigationMenuManagerStore.menuItemColumns"
				:get-item-actions="navigationMenuManagerStore.getMenuItemActions"
				:is-loading="navigationMenuManagerStore.isLoading"
				@action="(name, item) => navigationMenuManagerStore[name](item)"
			>
				<template #top-controls>
					<PkpButton @click="navigationMenuManagerStore.menuItemAdd()">
						{{ t('grid.action.addNavigationMenuItem') }}
					</PkpButton>
				</template>
			</ItemTable>
		</div>
	</div>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useNavigationMenuManagerStore} from './navigationMenuManagerStore.js';

const {t} = useLocalize();
const navigationMenuManagerStore = useNavigationMenuManagerStore();
</script>
