<template>
	<SideModalBody>
		<template #title>
			{{ t('manager.userComment.viewReportDetailsBy') }}
		</template>
		<template #description>{{ report.user.name }}</template>

		<div class="p-4">
			<div class="flex border border-light bg-secondary">
				<div class="min-w-0 flex-grow p-5">
					<UserCommentText
						:heading="t('manager.userComment.reportPreview')"
						:text="report.note"
						:created-at="report.createdAt"
						:user="report.user"
					/>
				</div>
				<div class="w-48 flex-shrink-0 border-s border-light p-4">
					<PkpButton is-warnable @click="userCommentStore.reportDelete(report)">
						{{ t('manager.userComment.deleteReport') }}
					</PkpButton>
				</div>
			</div>
		</div>
	</SideModalBody>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import {useLocalize} from '@/composables/useLocalize';
import UserCommentText from './UserCommentText.vue';
import {useUserCommentStore} from './userCommentStore.js';

defineProps({report: {type: Object, required: true}});

const {t} = useLocalize();
const userCommentStore = useUserCommentStore();
</script>
