<template>
	<TableCell>
		<Badge v-if="item.isPrimaryContact" is-primary>
			{{ t('author.users.contributor.principalContact') }}
		</Badge>
		<PkpButton
			v-else-if="canUpdate"
			is-link
			:aria-label="`${t('author.users.contributor.setPrincipalContact')}: ${item.name}`"
			@click="emit('action', 'contributorSetPrimaryContact')"
		>
			{{ t('author.users.contributor.setPrincipalContact') }}
		</PkpButton>
	</TableCell>
</template>

<script setup>
import Badge from '@/components/Badge/Badge.vue';
import PkpButton from '@/components/Button/Button.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({
	item: {type: Object, required: true},
	canUpdate: {type: Boolean, default: false},
});
const emit = defineEmits(['action']);

const {t} = useLocalize();
</script>
