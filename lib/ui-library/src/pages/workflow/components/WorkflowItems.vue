<template>
	<div>
		<component
			:is="store.getComponent(item.component)"
			v-for="(item, index) in items"
			:key="`${index}-${item.component}-${item.key}`"
			v-bind="item.props"
		/>
	</div>
</template>

<script setup>
import {useWorkflowStore} from '../workflowStore';

defineProps({
	/** From useWorkflowConfig.js */
	items: {type: Array, required: true},
});

const store = useWorkflowStore();
</script>
