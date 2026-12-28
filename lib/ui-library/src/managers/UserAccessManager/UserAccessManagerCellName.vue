<template>
	<TableCell is-row-header>
		{{ user.name }}
		<template v-if="user.orcid">
			<Icon icon="Orcid" class="h-4 w-4" :inline="true" />
			<span class="-screenReader">{{ t('orcid.displayName') }}</span>
		</template>
		<template v-if="user.isDisabled">
			<Icon icon="DisableUser" class="h-4 w-4 text-negative" :inline="true" />
			<span class="-screenReader">{{ t('userAccess.isDisabled') }}</span>
		</template>
	</TableCell>
</template>

<script setup>
import Icon from '@/components/Icon/Icon.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({user: {type: Object, required: true}});

const {t} = useLocalize();
</script>
