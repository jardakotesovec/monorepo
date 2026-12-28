<template>
	<TableCell is-row-header>
		{{ invitation.name }}
		<template v-if="invitation.orcid">
			<Icon icon="Orcid" class="h-4 w-4" :inline="true" />
			<span class="-screenReader">{{ t('orcid.displayName') }}</span>
		</template>
	</TableCell>
</template>

<script setup>
import Icon from '@/components/Icon/Icon.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({invitation: {type: Object, required: true}});

const {t} = useLocalize();
</script>
