<template>
	<div>
		<ItemTable
			:label="t('navigation.tools.jobs.failed')"
			:items="failedJobManagerStore.jobs"
			:columns="failedJobManagerStore.columns"
			:cells="cells"
			:get-item-title="(job) => job.name"
			:get-item-actions="failedJobManagerStore.getItemActions"
			:pagination="failedJobManagerStore.pagination"
			:is-loading="failedJobManagerStore.isLoading"
			:empty-text="t('admin.jobs.failed.none')"
			@action="(name, job) => failedJobManagerStore[name](job)"
			@set-page="failedJobManagerStore.setCurrentPage"
		>
			<template v-if="failedJobManagerStore.jobs.length" #top-controls>
				<PkpButton @click="failedJobManagerStore.jobRetryAll()">
					{{ t('admin.jobs.failed.action.redispatch.all') }}
				</PkpButton>
				<PkpButton
					:is-warnable="true"
					@click="failedJobManagerStore.jobDeleteAll()"
				>
					{{ t('common.deleteAll') }}
				</PkpButton>
			</template>
		</ItemTable>
		<p
			v-strip-unsafe-html="
				t('admin.jobs.failed.totalCount', {
					total: failedJobManagerStore.pagination.itemCount,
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
import {useLocalize} from '@/composables/useLocalize';
import FailedJobManagerCellName from './FailedJobManagerCellName.vue';
import {useFailedJobManagerStore} from './failedJobManagerStore.js';

const {t} = useLocalize();
const failedJobManagerStore = useFailedJobManagerStore();
const cells = {FailedJobManagerCellName};
</script>
