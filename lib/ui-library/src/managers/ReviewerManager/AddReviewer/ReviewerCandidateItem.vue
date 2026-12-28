<template>
	<div
		class="listPanel__item--reviewer"
		:class="{'-isAssigned': candidate.isAssigned}"
	>
		<div class="listPanel__itemSummary">
			<div class="listPanel__itemIdentity">
				<div class="listPanel__itemTitle">
					<Badge
						v-if="statistics.activeReviews && canSelect"
						class="listPanel__item--reviewer__active"
					>
						{{
							t('reviewer.list.activeReviews', {
								count: statistics.activeReviews,
							})
						}}
					</Badge>
					{{ candidate.name }}
					<span
						v-if="rating && canSelect"
						class="listPanel__item--reviewer__rating"
					>
						<Icon
							v-for="star in 5"
							:key="star"
							:icon="star <= rating ? 'StarTicked' : 'Star'"
							class="h-4 w-4 text-stage-in-review"
						/>
						<span class="-screenReader">
							{{ t('reviewer.list.reviewerRating', {rating}) }}
						</span>
					</span>
				</div>

				<div
					v-if="localize(candidate.affiliation)"
					class="listPanel__item--reviewer__affiliation"
				>
					{{ localize(candidate.affiliation) }}
				</div>
				<div v-if="candidate.orcid" class="listPanel__item--reviewer__orcid">
					<a :href="candidate.orcid" target="_blank">
						<Icon
							:icon="
								candidate.isOrcidVerified ? 'Orcid' : 'OrcidUnauthenticated'
							"
							:inline="true"
							class="me-1 w-6"
						/>
						{{ candidate.orcid }}
						<span v-if="!candidate.isOrcidVerified" class="sr-only">
							{{ t('orcid.unauthenticated') }}
						</span>
					</a>
				</div>

				<div
					v-if="candidate.isAssigned"
					class="listPanel__item--reviewer__notice"
				>
					<Icon icon="Error" class="me-1 h-4 w-4" :inline="true" />
					<span class="align-middle">
						{{ t('reviewer.list.currentlyAssigned') }}
					</span>
				</div>
				<div
					v-else-if="candidate.reviewedPreviousRound"
					class="listPanel__item--reviewer__notice"
				>
					<Icon icon="Pin" class="me-1 h-3 w-3" :inline="true" />
					<span class="align-middle">
						{{ t('reviewer.list.assignedToLastRound') }}
					</span>
				</div>
				<div v-if="isLocked" class="listPanel__item--reviewer__notice">
					<Icon icon="Lock" class="me-1 h-3 w-3" :inline="true" />
					<span class="align-middle">
						{{ t('reviewer.list.warnOnAssign') }}
					</span>
					<button
						type="button"
						class="listPanel__item--reviewer__noticeAction"
						@click="unlock"
					>
						{{ t('reviewer.list.warnOnAssignUnlock') }}
						<span class="-screenReader">{{ candidate.name }}</span>
					</button>
				</div>

				<!-- The details below say the same in words. -->
				<div
					v-else-if="canSelect"
					class="listPanel__item--reviewer__brief"
					aria-hidden="true"
				>
					<span class="listPanel__item--reviewer__complete">
						<Icon icon="Complete" class="h-4 w-4 text-default" :inline="true" />
						<span class="align-middle">{{ statistics.completedReviews }}</span>
					</span>
					<span class="listPanel__item--reviewer__last">
						<Icon icon="History" class="h-4 w-4 text-default" :inline="true" />
						<span class="align-middle">{{ lastAssigned }}</span>
					</span>
					<span v-if="interests" class="listPanel__item--reviewer__interests">
						<Icon icon="Book" class="h-4 w-4 text-default" :inline="true" />
						<span class="align-middle">{{ interests }}</span>
					</span>
				</div>
				<div v-if="candidate.sharesAffiliation && canSelect" class="mt-1">
					<Badge size-variant="compact" color-variant="attention">
						{{ t('reviewer.list.reviewerSameInstitution') }}
					</Badge>
				</div>
			</div>

			<div class="listPanel__itemActions">
				<PkpButton v-if="canSelect" ref="selectButton" @click="emit('select')">
					<span aria-hidden="true">
						{{
							candidate.reviewedPreviousRound
								? t('reviewer.list.reassign')
								: selectLabel
						}}
					</span>
					<span class="-screenReader">
						{{
							candidate.reviewedPreviousRound
								? t('reviewer.list.reassign.withName', {name: candidate.name})
								: t('common.selectWithName', {name: candidate.name})
						}}
					</span>
				</PkpButton>
				<Expander
					:is-expanded="isExpanded"
					:item-name="candidate.name"
					@toggle="isExpanded = !isExpanded"
				/>
			</div>
		</div>
		<div
			v-if="isExpanded"
			class="listPanel__itemExpanded listPanel__itemExpanded--reviewer"
		>
			<List>
				<ListItem v-for="{icon, value, label} in details" :key="label">
					<template #value>
						<Icon
							:icon="icon"
							class="me-1 h-4 w-4 text-default"
							:inline="true"
						/>
						{{ value }}
					</template>
					{{ label }}
				</ListItem>
				<ListItem v-if="interests">
					<div class="listPanel__item--reviewer__detailHeading">
						<Icon
							icon="Book"
							class="me-1 h-4 w-4 text-default"
							:inline="true"
						/>
						{{ t('reviewer.list.reviewInterests') }}
					</div>
					{{ interests }}
				</ListItem>
				<ListItem v-if="candidate.editorialNotes">
					<div class="listPanel__item--reviewer__detailHeading">
						{{ t('user.gossip') }}
					</div>
					<div
						v-strip-unsafe-html="candidate.editorialNotes"
						dir="auto"
						class="semantic-defaults"
					></div>
				</ListItem>
				<ListItem v-if="localize(candidate.biography)">
					<div class="listPanel__item--reviewer__detailHeading">
						{{ t('reviewer.list.biography') }}
					</div>
					<div
						v-strip-unsafe-html="localize(candidate.biography)"
						dir="auto"
						class="semantic-defaults"
					></div>
				</ListItem>
			</List>
		</div>
	</div>
</template>

<script setup>
import {computed, nextTick, ref} from 'vue';
import Badge from '@/components/Badge/Badge.vue';
import PkpButton from '@/components/Button/Button.vue';
import Expander from '@/components/Expander/Expander.vue';
import Icon from '@/components/Icon/Icon.vue';
import List from '@/components/List/List.vue';
import ListItem from '@/components/List/ListItem.vue';
import {useLocalize} from '@/composables/useLocalize';
import {getDaysSince} from './reviewerCandidateFilters';

const props = defineProps({
	/** From `reviewerCandidates` of the submission */
	candidate: {type: Object, required: true},
	selectLabel: {type: String, required: true},
});
const emit = defineEmits(['select']);

const {t, localize} = useLocalize();

const isExpanded = ref(false);
const isUnlocked = ref(false);
const selectButton = ref(null);
const statistics = props.candidate.statistics;
const rating = Math.round(statistics.averageRating ?? 0);
const interests = props.candidate.interests.join(
	t('common.commaListSeparator'),
);
const daysSinceAssigned = getDaysSince(statistics.lastAssignedAt);

/** Who knows the authors cannot review anonymously, so the editor has to want it. */
const isLocked = computed(
	() =>
		props.candidate.knowsAuthors &&
		!props.candidate.isAssigned &&
		!isUnlocked.value,
);
const canSelect = computed(
	() => !props.candidate.isAssigned && !isLocked.value,
);

const lastAssigned = computed(() => {
	if (daysSinceAssigned === null) {
		return t('reviewer.list.neverAssigned');
	}
	if (daysSinceAssigned === 0) {
		return t('reviewer.list.assignedToday');
	}
	return daysSinceAssigned > 1
		? t('reviewer.list.daysSinceLastAssignment', {days: daysSinceAssigned})
		: t('reviewer.list.daySinceLastAssignment');
});

const details = [
	{
		icon: 'Clock',
		value: statistics.activeReviews,
		label: t('reviewer.list.activeReviewsDescription'),
	},
	{
		icon: 'Complete',
		value: statistics.completedReviews,
		label: t('reviewer.list.completedReviews'),
	},
	{
		icon: 'Cancel',
		value: statistics.declinedReviews,
		label: t('reviewer.list.declinedReviews'),
	},
	{
		icon: 'Declined',
		value: statistics.cancelledReviews,
		label: t('reviewer.list.cancelledReviews'),
	},
	{
		icon: 'History',
		value: daysSinceAssigned ?? '—',
		label: t('reviewer.list.daysSinceLastAssignmentDescription'),
	},
	{
		icon: 'Calendar',
		value: statistics.averageDaysToComplete ?? '—',
		label: t('reviewer.list.averageCompletion'),
	},
];

/** The focus goes on to the button that takes the place of this one. */
async function unlock() {
	isUnlocked.value = true;
	await nextTick();
	selectButton.value?.$el.focus();
}
</script>

<style lang="less">
@import '../../../styles/_import';

.listPanel__item--reviewer__active {
	margin-inline-end: 0.25rem;
	font-weight: @normal;
}

.listPanel__item--reviewer__rating {
	margin-inline-start: 0.25rem;
	color: @star-off;
}

.listPanel__item--reviewer__orcid {
	font-size: @font-tiny;
	text-decoration: none;
}

.listPanel__item--reviewer__brief > * {
	display: inline-block;
	margin-top: 0.5em;
	margin-inline-end: 1em;
	font-size: @font-tiny;
}

.listPanel__item--reviewer__complete {
	min-width: 4em;
}

.listPanel__item--reviewer__last {
	min-width: 9em;
}

.listPanel__item--reviewer__detailHeading {
	margin-bottom: 0.5em;
	font-weight: @bold;
}

// Reviewer locked or already assigned
.listPanel__item--reviewer__notice {
	font-size: @font-tiny;
}

// Make the button look like a link
.listPanel__item--reviewer__noticeAction {
	border: none;
	padding: 0;
	background: transparent;
	color: @primary;
	text-decoration: underline;
	cursor: pointer;

	&:hover,
	&:focus {
		color: @primary-lift;
	}
}
</style>
