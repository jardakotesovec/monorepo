<template>
	<ItemTable
		:label="t('submission.informationCenter.history')"
		:items="activityManagerStore.entries"
		item-key="key"
		:columns="activityManagerStore.columns"
		:cells="{ActivityManagerCellEvent}"
		:get-item-actions="activityManagerStore.getItemActions"
		:pagination="activityManagerStore.pagination"
		:is-loading="activityManagerStore.isLoading"
		:empty-text="t('informationCenter.history.noItems')"
		@action="(name, entry) => activityManagerStore[name](entry)"
		@set-page="activityManagerStore.setPage"
	/>
</template>

<script setup>
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import ActivityManagerCellEvent from './ActivityManagerCellEvent.vue';
import {useActivityManagerStore} from './activityManagerStore.js';

const props = defineProps({
	submission: {type: Object, required: true},
	/** Of the history in the API, e.g. `submissions/9/files/4/activity` */
	path: {type: String, required: true},
	/** What is the case now, as entries before the first one: `{kind: 'state', id, occurredAt, text}` */
	present: {type: Array, default: () => []},
});

const {t} = useLocalize();
const activityManagerStore = useActivityManagerStore(
	props,
	props.path.replaceAll('/', '_'),
);
</script>
