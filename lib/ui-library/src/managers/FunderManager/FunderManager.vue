<template>
	<ItemTable
		:label="t('submission.funders')"
		:description="t('submission.funders.description')"
		:items="funderManagerStore.funders"
		:columns="funderManagerStore.columns"
		:cells="{FunderManagerCellFunder}"
		:get-item-title="({displayName}) => displayName"
		:get-item-actions="funderManagerStore.getItemActions"
		:ordering="funderManagerStore.ordering"
		:is-loading="funderManagerStore.isLoading"
		:empty-text="t('submission.funders.emptyFunders')"
		@action="(name, funder) => funderManagerStore[name]({funder})"
	>
		<template v-if="submission.can.updateFunders" #top-controls>
			<PkpButton @click="funderManagerStore.funderAdd()">
				{{ t('submission.funders.action.addFunder') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import FunderManagerCellFunder from './FunderManagerCellFunder.vue';
import {useFunderManagerStore} from './funderManagerStore.js';

const props = defineProps({
	/** As the API gives it. Funders belong to the submission, all versions have the same. */
	submission: {type: Object, required: true},
	/** A version, for the languages in which names are written */
	publication: {type: Object, required: true},
});

const {t} = useLocalize();
const funderManagerStore = useFunderManagerStore(props);
</script>
