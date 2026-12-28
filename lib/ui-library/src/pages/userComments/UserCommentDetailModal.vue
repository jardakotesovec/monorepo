<template>
	<SideModalBody>
		<template #pre-title>
			<span class="me-1">{{ comment.publication.submissionId }}.</span>
			<span>{{ comment.publication.authorsShort }}</span>
			<span>{{ t('common.semicolonListSeparator') }}</span>
			<span
				v-strip-unsafe-html="localize(comment.publication.title)"
				dir="auto"
			></span>
		</template>
		<template #title>
			{{ t('manager.userComment.viewDetailsCommentBy') }}
		</template>
		<template #description>{{ comment.author.name }}</template>

		<div class="p-4">
			<div class="flex border border-light bg-secondary">
				<div class="min-w-0 flex-grow space-y-6 p-5">
					<UserCommentText
						:heading="t('manager.userComment.commentPreview')"
						:text="comment.text"
						:created-at="comment.createdAt"
						:user="comment.author"
					/>
					<ItemTable
						:label="t('manager.userComment.reports')"
						:description="t('manager.userComment.report.description')"
						:items="userCommentStore.reports"
						:columns="userCommentStore.reportColumns"
						:get-item-actions="userCommentStore.getReportItemActions"
						:is-loading="userCommentStore.isReportsLoading"
						:empty-text="t('manager.userComment.report.noReports')"
						@action="(name, report) => userCommentStore[name](report)"
					/>
				</div>
				<div class="w-80 flex-shrink-0 border-s border-light">
					<p class="border-b border-light p-4 text-lg-normal">
						<template v-if="isApproved && comment.moderatorName">
							{{
								t('manager.userComment.approved.note', {
									approvedBy: comment.moderatorName,
									approvedAt: formatShortDate(comment.approvedAt),
								})
							}}
						</template>
						<template v-else-if="!isApproved">
							{{ t('manager.userComment.approval.warning') }}
						</template>
					</p>
					<div class="flex flex-col items-start space-y-4 p-4">
						<PkpButton
							:is-primary="!isApproved"
							:is-disabled="isApproved"
							@click="userCommentStore.commentApprove(comment)"
						>
							{{ t('manager.userComment.approveComment') }}
						</PkpButton>
						<PkpButton
							v-if="comment.can.delete"
							is-warnable
							@click="userCommentStore.commentDelete(comment)"
						>
							{{ t('manager.userComment.deleteComment') }}
						</PkpButton>
						<PkpButton
							:is-disabled="comment.status === 'hidden'"
							@click="userCommentStore.commentHide(comment)"
						>
							{{ t('manager.userComment.hideComment') }}
						</PkpButton>
					</div>
				</div>
			</div>
		</div>
	</SideModalBody>
</template>

<script setup>
import {computed} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';
import UserCommentText from './UserCommentText.vue';
import {useUserCommentStore} from './userCommentStore.js';

const props = defineProps({comment: {type: Object, required: true}});

const {t, localize} = useLocalize();
const {formatShortDate} = useDate();
const userCommentStore = useUserCommentStore();
const isApproved = computed(() => props.comment.status === 'approved');
</script>
