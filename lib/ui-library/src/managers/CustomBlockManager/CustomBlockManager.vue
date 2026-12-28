<template>
	<div>
		<ItemTable
			:label="t('plugins.generic.customBlockManager.customBlocks')"
			item-key="key"
			:items="customBlockManagerStore.blocks"
			:columns="customBlockManagerStore.columns"
			:get-item-actions="customBlockManagerStore.getItemActions"
			:is-loading="customBlockManagerStore.isLoading"
			:empty-text="t('plugins.generic.customBlockManager.noneCreated')"
			@action="(name, block) => customBlockManagerStore[name](block)"
		>
			<template #top-controls>
				<PkpButton @click="customBlockManagerStore.customBlockAdd()">
					{{ t('plugins.generic.customBlockManager.addBlock') }}
				</PkpButton>
			</template>
		</ItemTable>
	</div>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useCustomBlockManagerStore} from './customBlockManagerStore.js';

const {t} = useLocalize();
const customBlockManagerStore = useCustomBlockManagerStore();
</script>
