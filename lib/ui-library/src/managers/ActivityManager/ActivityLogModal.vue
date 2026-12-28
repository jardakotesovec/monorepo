<template>
	<SideModalBody>
		<template #title>{{ title }}</template>
		<SideModalLayoutBasic>
			<Tabs :label="title">
				<Tab id="history" :label="t('submission.informationCenter.history')">
					<!-- Posting a note is part of the history. -->
					<ActivityManager
						:key="postedNotes"
						:submission="submission"
						:path="`${path}/activity`"
					/>
				</Tab>
				<Tab id="notes" :label="t('submission.informationCenter.notes')">
					<NoteManager :path="`${path}/notes`" @posted="postedNotes++" />
				</Tab>
			</Tabs>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {ref} from 'vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import Tab from '@/components/Tabs/Tab.vue';
import Tabs from '@/components/Tabs/Tabs.vue';
import {useLocalize} from '@/composables/useLocalize';
import NoteManager from '@/managers/NoteManager/NoteManager.vue';
import ActivityManager from './ActivityManager.vue';

defineProps({
	title: {type: String, required: true},
	submission: {type: Object, required: true},
	/** Of what has the history and the notes: the submission or one of its files */
	path: {type: String, required: true},
});

const {t} = useLocalize();
const postedNotes = ref(0);
</script>
