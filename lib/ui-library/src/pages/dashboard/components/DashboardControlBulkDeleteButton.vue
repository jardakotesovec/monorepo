<template>
	<template v-if="store.bulkDeleteSelectionEnabled">
		<PkpButton
			:is-disabled="!store.bulkDeleteSelectedItems.length"
			is-warnable
			@click="store.bulkDeleteConfirm"
		>
			{{ t('dashboard.submissions.incomplete.bulkDelete.button') }}
		</PkpButton>
		<PkpButton is-warnable @click="store.bulkDeleteReset">
			{{ t('common.cancel') }}
		</PkpButton>
	</template>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useDashboardPageStore} from '../dashboardPageStore';

const {t} = useLocalize();
const store = useDashboardPageStore();
</script>
