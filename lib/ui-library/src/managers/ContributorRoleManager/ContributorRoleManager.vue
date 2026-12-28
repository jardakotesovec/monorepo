<template>
	<ItemTable
		:label="t('manager.contributorRoles.title')"
		:items="contributorRoleManagerStore.roles"
		:columns="contributorRoleManagerStore.columns"
		:get-item-actions="contributorRoleManagerStore.getItemActions"
		:is-loading="contributorRoleManagerStore.isLoading"
		@action="(name, role) => contributorRoleManagerStore[name](role)"
	>
		<template #top-controls>
			<PkpButton @click="contributorRoleManagerStore.roleAdd()">
				{{ t('manager.contributorRoles.add') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useContributorRoleManagerStore} from './contributorRoleManagerStore.js';

const {t} = useLocalize();
const contributorRoleManagerStore = useContributorRoleManagerStore();
</script>
