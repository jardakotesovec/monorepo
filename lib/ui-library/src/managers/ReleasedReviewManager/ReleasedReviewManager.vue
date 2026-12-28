<template>
	<PkpTable v-if="reviews.length" data-cy="released-review-manager">
		<template #label>
			<h3>{{ t('user.role.reviewers') }}</h3>
		</template>
		<TableHeader>
			<TableColumn>{{ t('user.role.reviewer') }}</TableColumn>
			<TableColumn>{{ t('common.dateSubmitted') }}</TableColumn>
			<TableColumn>{{ t('reviewer.article.recommendation') }}</TableColumn>
			<TableColumn>
				<span class="sr-only">{{ t('grid.columns.actions') }}</span>
			</TableColumn>
		</TableHeader>
		<TableBody>
			<TableRow v-for="review in reviews" :key="review.id">
				<TableCell>{{ review.reviewerName }}</TableCell>
				<TableCell>{{ formatShortDate(review.submittedAt) }}</TableCell>
				<TableCell>{{ localize(review.recommendation?.title) }}</TableCell>
				<TableCell>
					<PkpButton
						is-link
						:aria-label="`${t('editor.review.readReview')}: ${review.reviewerName}`"
						@click="read(review)"
					>
						{{ t('editor.review.readReview') }}
					</PkpButton>
				</TableCell>
			</TableRow>
		</TableBody>
	</PkpTable>
</template>

<script setup>
import {computed} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableCell from '@/components/Table/TableCell.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TableRow from '@/components/Table/TableRow.vue';
import {useDataChanged} from '@/composables/useDataChanged';
import {useDate} from '@/composables/useDate';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';
import ReleasedReviewModal from './ReleasedReviewModal.vue';

/** The reviews of a round that the authors can read: open ones that an editor has confirmed */
const props = defineProps({
	submission: {type: Object, required: true},
	stage: {type: String, required: true},
	/** From `submissions/{id}/reviewRounds` */
	reviewRound: {type: Object, default: null},
});

const {t, localize} = useLocalize();
const {formatShortDate} = useDate();
const {openSideModal} = useModal();

const {data, fetch} = useFetch(
	useUrl(`submissions/${props.submission.id}/reviews`).apiUrl,
);
fetch();
useDataChanged(fetch);

const reviews = computed(() =>
	(data.value?.data ?? []).filter(
		({reviewRoundId}) => reviewRoundId === props.reviewRound?.id,
	),
);

function read(review) {
	openSideModal(ReleasedReviewModal, {submission: props.submission, review});
}
</script>
