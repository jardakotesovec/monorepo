<template>
	<TableCell>
		<input
			v-if="getPossibleStages(userGroup.role).includes(stage)"
			:key="store.failures"
			type="checkbox"
			:checked="userGroup.stages.includes(stage)"
			:disabled="!userGroup.can.update"
			:aria-label="
				t('userAccess.roleInStage', {
					role: localize(userGroup.name),
					stage: stageName,
				})
			"
			@change="store.toggleStage({userGroup, stage})"
		/>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';
import {getPossibleStages} from './roleLevels.js';
import {useUserGroupManagerStore} from './userGroupManagerStore.js';

defineProps({
	userGroup: {type: Object, required: true},
	stage: {type: String, required: true},
	stageName: {type: String, required: true},
});

const {t, localize} = useLocalize();
const store = useUserGroupManagerStore();
</script>
