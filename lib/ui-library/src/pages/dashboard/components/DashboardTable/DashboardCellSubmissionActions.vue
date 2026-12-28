<template>
	<TableCell>
		<PkpButton
			v-if="store.canOpenSubmission({submission: item})"
			class="-ms-3"
			:aria-describedby="`submission-title-${item.id}`"
			is-link
			@click="store.openWorkflow(item.id)"
		>
			{{ t('common.view') }}
		</PkpButton>
	</TableCell>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useDashboardPageStore} from '../../dashboardPageStore';

defineProps({item: {type: Object, required: true}});

const {t} = useLocalize();

const store = useDashboardPageStore();
</script>
