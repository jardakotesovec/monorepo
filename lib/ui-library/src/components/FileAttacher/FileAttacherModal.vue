<template>
	<SideModalBody>
		<template #title>{{ t('common.attachFiles') }}</template>
		<SideModalLayoutBasic>
			<Tabs v-if="sources.length > 1" :label="t('common.attachFiles')">
				<Tab
					v-for="source in sources"
					:id="`attach-${source.type}`"
					:key="source.type"
					:label="labels[source.type]"
				>
					<component
						:is="components[source.type]"
						v-bind="source.props"
						v-model:attachments="chosen[source.type]"
					/>
				</Tab>
			</Tabs>
			<component
				:is="components[sources[0].type]"
				v-else
				v-bind="sources[0].props"
				v-model:attachments="chosen[sources[0].type]"
			/>
			<ButtonRow class="mt-4">
				<PkpButton is-warnable @click="closeModal()">
					{{ t('common.cancel') }}
				</PkpButton>
				<PkpButton is-primary @click="attach">
					{{ t('common.attachFiles') }}
				</PkpButton>
			</ButtonRow>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {inject, reactive} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import ButtonRow from '@/components/ButtonRow/ButtonRow.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import Tab from '@/components/Tabs/Tab.vue';
import Tabs from '@/components/Tabs/Tabs.vue';
import {useLocalize} from '@/composables/useLocalize';
import FileAttacherLibrary from './FileAttacherLibrary.vue';
import FileAttacherSubmissionFiles from './FileAttacherSubmissionFiles.vue';
import FileAttacherUpload from './FileAttacherUpload.vue';

const props = defineProps({
	/** From where files can be taken, `[{type, props}]`. See useAttachments() */
	sources: {type: Array, required: true},
	/** What is attached already, see toAttachment() */
	attachments: {type: Array, required: true},
	/** Is called with what shall be attached now */
	onAttach: {type: Function, required: true},
});

const {t} = useLocalize();
const closeModal = inject('closeModal');

const components = {
	upload: FileAttacherUpload,
	submissionFile: FileAttacherSubmissionFiles,
	libraryFile: FileAttacherLibrary,
};
const labels = {
	upload: t('common.upload.addFile'),
	submissionFile: t('workflow.files'),
	libraryFile: t('email.addAttachment.libraryFiles'),
};

const chosen = reactive(
	Object.fromEntries(
		props.sources.map(({type}) => [
			type,
			props.attachments.filter(({source}) => source === type),
		]),
	),
);

function attach() {
	const types = props.sources.map(({type}) => type);

	props.onAttach([
		...props.attachments.filter(({source}) => !types.includes(source)),
		...types.flatMap((type) => chosen[type]),
	]);
	closeModal();
}
</script>
