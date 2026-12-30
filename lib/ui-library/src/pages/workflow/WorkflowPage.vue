<template>
	<SideModalBody>
		<template #pre-title>
			{{ submissionId }}
			<span class="ms-3">
				<Spinner
					size-variant="big"
					:message="t('common.refreshingData')"
					:class="isRefreshing ? '' : 'invisible'"
				/>
			</span>
		</template>
		<template #title>
			<span class="underline">{{ store.title }}</span>
		</template>
		<template v-if="submission" #description>
			<span v-strip-unsafe-html="submission.title" dir="auto"></span>
		</template>
		<template v-if="submission" #post-description>
			<StageBubble :extended-stage="store.extendedStage">
				<span class="text-lg-normal">{{ store.stageLabel }}</span>
			</StageBubble>
		</template>
		<template v-if="submission" #actions>
			<WorkflowItems
				:items="store.headerItems"
				class="flex flex-wrap gap-x-4 gap-y-2"
			/>
		</template>
		<SideModalLayoutMenu2Columns
			v-if="submission"
			:hide-heading="store.isFocusedContent"
			:hide-controls="store.isFocusedContent"
		>
			<template #menu>
				<nav :aria-label="t('manager.workflow')">
					<SideMenu v-bind="store.sideMenuProps" width-variant="compact" />
				</nav>
			</template>
			<template #heading>
				<h2>{{ store.selection.title }}</h2>
			</template>
			<template
				v-if="store.publicationControlsLeft.length"
				#publication-controls-left
			>
				<WorkflowItems
					:items="store.publicationControlsLeft"
					class="flex flex-col gap-y-2"
					data-cy="workflow-controls-left"
				/>
			</template>
			<template
				v-if="store.publicationControlsRight.length"
				#publication-controls-right
			>
				<WorkflowItems
					:items="store.publicationControlsRight"
					class="flex gap-x-3"
					data-cy="workflow-controls-right"
				/>
			</template>
			<template #primary>
				<WorkflowItems
					:items="store.primaryItems"
					class="flex flex-col bg-secondary"
					:class="store.isFocusedContent ? '' : 'gap-y-5 p-5'"
					data-cy="workflow-primary-items"
				/>
			</template>
			<template v-if="store.actionItems.length" #actions>
				<WorkflowItems
					:items="store.actionItems"
					class="flex flex-col items-start space-y-3 p-4"
					data-cy="workflow-action-items"
				/>
			</template>
			<template v-if="store.secondaryItems.length" #secondary>
				<WorkflowItems
					:items="store.secondaryItems"
					class="flex flex-col space-y-4 p-4"
					data-cy="workflow-secondary-items"
				/>
			</template>
		</SideModalLayoutMenu2Columns>
	</SideModalBody>
</template>

<script setup>
import {computed, provide} from 'vue';
import {storeToRefs} from 'pinia';
import SideMenu from '@/components/SideMenu/SideMenu.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutMenu2Columns from '@/components/Modal/SideModalLayoutMenu2Columns.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import StageBubble from '@/components/StageBubble/StageBubble.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useProgressStore} from '@/stores/progressStore';
import WorkflowItems from './components/WorkflowItems.vue';
import {hasPublicationTab} from './publication/publicationTabs.js';
import {useWorkflowStore} from './workflowStore';

const props = defineProps({
	submissionId: {type: Number, required: true},
	/** From which list it was opened: authors and those who are also editors find there what is for authors. */
	list: {
		type: String,
		required: true,
		validator: (list) =>
			['editorial', 'reviewAssignments', 'mySubmissions'].includes(list),
	},
	/** Who wrote it, if that is known before the submission is loaded. */
	title: {type: String, default: ''},
});

const {t} = useLocalize();
const store = useWorkflowStore(props);
const {submission} = storeToRefs(store);

/** For the lists of files: the text of one can be edited here, where versions have a text. */
if (hasPublicationTab('bodyText')) {
	provide('sendFileToEditor', (file) =>
		store.runAction('fileSendToEditor', {file}),
	);
}

const progressStore = useProgressStore();
const isRefreshing = computed(() =>
	progressStore.screensInProgress.includes('modal_1'),
);
</script>
