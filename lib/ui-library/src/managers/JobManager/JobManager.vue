<template>
	<div>
		<Notification v-if="!jobManagerStore.isQueueReadable" class="mb-4">
			{{ t('admin.jobs.notReadable') }}
		</Notification>
		<ItemTable
			v-else
			:label="t('navigation.tools.jobs')"
			:items="jobManagerStore.jobs"
			:columns="jobManagerStore.columns"
			:pagination="jobManagerStore.pagination"
			:is-loading="jobManagerStore.isLoading"
			:empty-text="t('admin.jobs.none')"
			@set-page="jobManagerStore.setCurrentPage"
		>
			<template #top-controls>
				<PkpButton @click="jobManagerStore.fetch()">
					{{ t('common.refresh') }}
				</PkpButton>
			</template>
		</ItemTable>
		<p
			v-if="jobManagerStore.isQueueReadable"
			v-strip-unsafe-html="
				t('admin.jobs.totalCount', {
					total: jobManagerStore.pagination.itemCount,
				})
			"
			class="mt-4"
			role="status"
		></p>
	</div>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import Notification from '@/components/Notification/Notification.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useJobManagerStore} from './jobManagerStore.js';

const {t} = useLocalize();
const jobManagerStore = useJobManagerStore();
</script>
