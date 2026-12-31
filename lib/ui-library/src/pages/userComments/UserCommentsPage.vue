<template>
	<h1 class="app__pageHeading">{{ t('manager.userComment.comments') }}</h1>
	<PkpTabs
		v-model:active-tab="userCommentStore.activeTab"
		:label="t('manager.userComment.userComments')"
	>
		<PkpTab
			v-for="tab in userCommentStore.tabs"
			:id="tab.id"
			:key="tab.id"
			:label="tab.label"
		>
			<ItemTable
				v-if="tab.id === userCommentStore.activeTab"
				:label="t('manager.userComment.userComments')"
				:items="userCommentStore.comments"
				:columns="userCommentStore.commentColumns"
				:cells="{UserCommentCellSubmission}"
				:get-item-title="(comment) => comment.author.name"
				:get-item-actions="userCommentStore.getCommentItemActions"
				:is-loading="userCommentStore.isLoading"
				:pagination="userCommentStore.pagination"
				@action="(name, comment) => userCommentStore[name](comment)"
				@set-page="userCommentStore.setCurrentPage"
			/>
		</PkpTab>
	</PkpTabs>
</template>

<script setup>
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import PkpTab from '@/components/Tabs/Tab.vue';
import PkpTabs from '@/components/Tabs/Tabs.vue';
import {useLocalize} from '@/composables/useLocalize';
import UserCommentCellSubmission from './UserCommentCellSubmission.vue';
import {useUserCommentStore} from './userCommentStore.js';

const {t} = useLocalize();
const userCommentStore = useUserCommentStore();
</script>
