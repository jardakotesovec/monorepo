<template>
	<SideModalBody>
		<template #title>{{ getStageTitle(stage) }}</template>
		<template #description>{{ t('discussion.description') }}</template>
		<template #post-description>
			<Badge v-bind="badge.props" class="mt-1">{{ badge.text }}</Badge>
		</template>
		<SideModalLayoutBasic>
			<BuiltForm
				id="discussion"
				:build="build"
				:start-at="startAt"
				warn-on-close
				@success="onSuccess"
			/>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {inject} from 'vue';
import Badge from '@/components/Badge/Badge.vue';
import BuiltForm from '@/components/Form/BuiltForm.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import {useLocalize} from '@/composables/useLocalize';
import {getStageTitle, getStatusBadge} from './discussions.js';
import {useProgressStore} from '@/stores/progressStore';

const props = defineProps({
	stage: {type: String, required: true},
	/** Null for a new one */
	task: {type: Object, default: null},
	build: {type: Function, required: true},
	/** The group of the form to begin with */
	startAt: {type: String, default: undefined},
	/** Is called with the answer of the API, when the window is closed. */
	onSaved: {type: Function, required: true},
});

const {t} = useLocalize();
const closeModal = inject('closeModal');
const {block} = useProgressStore();
const badge = getStatusBadge(props.task);

function onSuccess(task) {
	closeModal();
	block(() => props.onSaved(task));
}
</script>
