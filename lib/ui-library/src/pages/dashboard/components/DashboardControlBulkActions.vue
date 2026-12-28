<template>
	<DropdownActions
		v-if="store.canBulkDelete"
		:label="t('common.moreActions')"
		button-variant="ellipsis"
		:actions="actions"
		direction="right"
		@action="store.bulkDeleteSelectionEnable"
	/>
</template>

<script setup>
import {computed} from 'vue';
import DropdownActions from '@/components/DropdownActions/DropdownActions.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useDashboardPageStore} from '../dashboardPageStore';

const {t} = useLocalize();
const store = useDashboardPageStore();

const actions = computed(() => [
	{
		label: t('dashboard.submissions.incomplete.bulkDelete.button'),
		name: 'bulkDelete',
		isWarnable: true,
		icon: 'Cancel',
		disabled: !store.bulkDeletableIds.length,
	},
]);
</script>
