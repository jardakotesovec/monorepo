<template>
	<TableCell>
		<template v-if="requestStore.response">
			<p class="text-base-bold">
				{{
					requestStore.response.confirmedBy
						? t('editor.submission.reviewRound.authorResponse.completedBy', {
								userFullName: requestStore.response.confirmedBy,
							})
						: requestStore.response.isConfirmed
							? `${t('semicolon', {label: t('submission.reviewRound.authorResponse.completedOn')})} ${formatShortDate(requestStore.response.confirmedAt)}`
							: t('editor.submission.reviewRound.authorResponse.submittedOn', {
									date: formatShortDate(requestStore.response.submittedAt),
								})
				}}
			</p>
			<Badge v-if="requestStore.response.lastModifiedBy" class="mt-1">
				{{
					t('editor.submission.reviewRound.authorResponse.lastModifiedBy', {
						userFullName: requestStore.response.lastModifiedBy,
					})
				}}
			</Badge>
		</template>
		<template v-else-if="reviewRound.can.requestAuthorResponse">
			<p class="text-base-bold">
				{{ t('editor.submission.reviewRound.authorResponse.readyToInvite') }}
			</p>
			<p>
				{{ t('editor.submission.reviewRound.authorResponse.editorCanRequest') }}
			</p>
		</template>
		<template v-else-if="reviewRound.authorResponse.requestedAt">
			<p class="text-base-bold">
				{{
					t('editor.submission.reviewRound.authorResponse.responseRequested')
				}}
			</p>
			<p>
				{{
					t('editor.submission.reviewRound.authorResponse.requestSentOn', {
						date: formatShortDate(reviewRound.authorResponse.requestedAt),
					})
				}}
				{{ t('editor.submission.reviewRound.authorResponse.awaitingResponse') }}
			</p>
		</template>
		<template v-else>
			{{ t('submission.dashboard.view.awaitingReviewsOrConfirmation') }}
		</template>
	</TableCell>
</template>

<script setup>
import Badge from '@/components/Badge/Badge.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';
import {useAuthorResponseRequestManagerStore} from './authorResponseRequestManagerStore';

defineProps({
	author: {type: Object, required: true},
	reviewRound: {type: Object, required: true},
});

const {t} = useLocalize();
const {formatShortDate} = useDate();
const requestStore = useAuthorResponseRequestManagerStore();
</script>
