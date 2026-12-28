<template>
	<TableCell fit-content>
		<DropdownActions
			v-if="actions.length"
			:label="`${t('common.moreActions')}: ${task.title}`"
			button-variant="ellipsis"
			:actions="actions"
			@action="(name) => discussionManagerStore[name]({task})"
		/>
	</TableCell>
</template>

<script setup>
import {computed} from 'vue';
import DropdownActions from '@/components/DropdownActions/DropdownActions.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useDiscussionManagerStore} from './discussionManagerStore.js';

const props = defineProps({
	/** From the API */
	task: {type: Object, required: true},
});

const {t} = useLocalize();
const discussionManagerStore = useDiscussionManagerStore();
const actions = computed(() =>
	discussionManagerStore.getItemActions({task: props.task}),
);
</script>
