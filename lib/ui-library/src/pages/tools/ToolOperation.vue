<template>
	<p v-if="operation.description" class="mb-4 max-w-4xl text-base-normal">
		{{ operation.description }}
	</p>
	<Notification v-if="operation.notice" type="warning" class="mb-4 max-w-4xl">
		<span v-strip-unsafe-html="operation.notice" />
	</Notification>
	<BuiltForm
		:id="`tool_${tool.name}_${operation.name}`"
		:key="version"
		:build="(form) => buildToolForm(form, {tool, operation})"
		:context="{tool, operation}"
		@success="onStarted"
	/>
</template>

<script setup>
import {ref} from 'vue';
import BuiltForm from '@/components/Form/BuiltForm.vue';
import Notification from '@/components/Notification/Notification.vue';
import {useModal} from '@/composables/useModal';
import ToolRunModal from '@/managers/ToolRunManager/ToolRunModal.vue';
import {buildToolForm} from './toolForm.js';

/** One thing that a tool can do, e.g. import articles */
const props = defineProps({
	/** From the API */
	tool: {type: Object, required: true},
	/** One of its operations */
	operation: {type: Object, required: true},
});

const {openSideModal} = useModal();
const version = ref(0);

/** The form is empty again, so that nobody imports the same file twice by mistake. */
function onStarted(run) {
	version.value++;
	openSideModal(ToolRunModal, {run, title: props.operation.title});
}
</script>
