<template>
	<SideModalBody>
		<template #title>
			{{
				t('editor.issues.editIssue', {
					issueIdentification: issueStore.issue.identification,
				})
			}}
		</template>
		<SideModalLayoutBasic>
			<PkpTabs
				v-model:active-tab="activeTab"
				:label="issueStore.issue.identification"
			>
				<PkpTab
					v-for="tab in issueStore.tabs"
					:id="tab.id"
					:key="tab.id"
					:label="tab.label"
				>
					<component
						:is="tabComponents[tab.component] ?? tab.component"
						v-if="openedTabs.has(tab.id)"
						:issue="issueStore.issue"
						v-bind="tab.props"
						@changed="issueStore.changed"
					/>
				</PkpTab>
			</PkpTabs>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {ref, watch} from 'vue';
import PkpTab from '@/components/Tabs/Tab.vue';
import PkpTabs from '@/components/Tabs/Tabs.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import {useLocalize} from '@/composables/useLocalize';
import IssueContentsManager from './IssueContentsManager.vue';
import IssueForm from './IssueForm.vue';
import IssueGalleyManager from './IssueGalleyManager.vue';
import IssueIdentifiers from './IssueIdentifiers.vue';
import {useIssueStore} from './issueStore.js';

const props = defineProps({
	/** From the API */
	issue: {type: Object, required: true},
	/** Is called after every change, as the list shows the issue too. */
	onChanged: {type: Function, required: true},
});

const {t} = useLocalize();
const issueStore = useIssueStore(props);
const tabComponents = {
	IssueContentsManager,
	IssueForm,
	IssueGalleyManager,
	IssueIdentifiers,
};

const activeTab = ref(issueStore.tabs[0].id);

/** What is in a tab is loaded when it is first opened, and stays as the user left it. */
const openedTabs = ref(new Set());
watch(activeTab, (id) => openedTabs.value.add(id), {immediate: true});
</script>
