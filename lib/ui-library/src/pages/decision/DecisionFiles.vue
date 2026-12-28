<template>
	<h2 class="text-xl-bold">{{ step.label }}</h2>
	<p class="mb-4 mt-2 text-base-normal">{{ store.decision.files.hint }}</p>
	<FieldError
		v-if="errors"
		id="decision-files-error"
		class="mb-4"
		:messages="errors"
	/>
	<div class="space-y-8">
		<FileSelection
			v-for="list in lists"
			:key="list.key"
			:groups="[list]"
			:model-value="store.input.fileIds"
			@update:model-value="(fileIds) => store.changeInput(step.id, {fileIds})"
		>
			<template #label>{{ list.label }}</template>
		</FileSelection>
	</div>
</template>

<script setup>
import {computed} from 'vue';
import FileSelection from '@/components/FileSelection/FileSelection.vue';
import FieldError from '@/components/Form/FieldError.vue';
import {useLocalize} from '@/composables/useLocalize';
import {
	getFileList,
	getGroupTitleKey,
} from '@/managers/FileManager/fileLists.js';
import {useDecisionPageStore} from './decisionPageStore.js';

const props = defineProps({
	step: {type: Object, required: true},
});

const {t} = useLocalize();
const store = useDecisionPageStore();

const errors = computed(() => store.errors[props.step.id]?.fileIds);
const lists = computed(() =>
	store.decision.files.lists.map(({fileStage, files}) => ({
		key: fileStage,
		label: t(getGroupTitleKey(getFileList(fileStage))),
		files,
	})),
);
</script>
