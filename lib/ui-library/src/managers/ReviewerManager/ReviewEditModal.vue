<template>
	<SideModalBody>
		<template #title>{{ t('editor.review.modifyReview') }}</template>
		<template #description>
			<span v-strip-unsafe-html="submission.title"></span>
		</template>
		<SideModalLayoutBasic>
			<h2 class="text-2xl-bold">{{ reviewerName }}</h2>
			<p class="mb-6 mt-1 text-lg-normal text-secondary">
				{{
					reviewAssignment.submittedAt
						? t('editor.review.modifyReview.description')
						: t('editor.review.submitForReviewer.description')
				}}
			</p>
			<BuiltForm
				id="reviewEdit"
				:build="build"
				warn-on-close
				@cancel="closeModal()"
				@success="onSuccess"
			/>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {inject, markRaw, onUnmounted} from 'vue';
import BuiltForm from '@/components/Form/BuiltForm.vue';
import FieldRichTextareaDisplay from '@/components/Form/display/FieldRichTextareaDisplay.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import {useDataChangedProvider} from '@/composables/useDataChangedProvider';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import FileManager from '@/managers/FileManager/FileManager.vue';
import {
	addCompetingInterestsFields,
	toCompetingInterests,
} from './competingInterestsFields';
import {
	addReviewFields,
	toReviewFieldErrors,
	toReviewRequest,
} from './reviewFields';
import {getReviewerName} from './reviewerName';
import {useProgressStore} from '@/stores/progressStore';

/** An editor corrects a review, or writes down one that came in another way. */
const props = defineProps({
	/** From `submissions/{id}` */
	submission: {type: Object, required: true},
	reviewAssignment: {type: Object, required: true},
	/** From `review` of the assignment */
	review: {type: Object, required: true},
	/** Files are saved at once, also if the form is not. */
	onFilesClosed: {type: Function, required: true},
	onSaved: {type: Function, required: true},
});

const closeModal = inject('closeModal');
const {block} = useProgressStore();
const {t, localize} = useLocalize();
const {notify} = useNotify();
const {openDialog} = useModal();
useDataChangedProvider();
onUnmounted(props.onFilesClosed);

const reviewerName = getReviewerName(props.reviewAssignment, t);
const path = `submissions/${props.submission.id}/reviewAssignments/${props.reviewAssignment.id}/review`;

function build(form) {
	const {review, reviewAssignment, submission} = props;
	const lastComment = (forAuthor) =>
		review.comments.findLast(({isForAuthor}) => isForAuthor === forAuthor)
			?.text;

	form.initEmptyForm('reviewEdit', {
		customSubmit: save,
		toRequest: (values) => toReviewRequest(toCompetingInterests(values)),
	});
	form.addPage('default', {
		submitButton: {label: t('common.saveChanges')},
		cancelButton: {label: t('common.cancel')},
	});

	if (
		review.competingInterests.isAnswered ||
		review.competingInterests.isAsked
	) {
		addCompetingInterestsFields(form, review.competingInterests);
	}

	form.addGroup('review', {
		label: localize(review.form?.title) || t('editor.review.reviewerComments'),
		description:
			localize(review.form?.description) ||
			(review.form ? t('editor.review.reviewerForm.description.default') : ''),
	});
	addReviewFields(
		form,
		{form: review.form, commentForAuthor: lastComment(true)},
		{groupId: 'review', withCommentForEditor: false},
	);
	if (!review.form) {
		// What the reviewer told the editors stays as it is.
		form.addField('commentForEditor', {
			component: markRaw(FieldRichTextareaDisplay),
			componentProps: {
				class: 'mt-6',
				field: {
					label: t('submission.comments.cannotShareWithAuthor'),
					value: lastComment(false),
				},
				headingElement: 'h3',
				displayLocale: '',
			},
			groupId: 'review',
			isInert: true,
		});
	}

	form.addGroup('files');
	form.addField('files', {
		component: markRaw(FileManager),
		componentProps: {
			namespace: 'REVIEWER_ATTACHMENT_FILES',
			stage: reviewAssignment.stage,
			submission,
			reviewAssignmentId: reviewAssignment.id,
		},
		groupId: 'files',
		isInert: true,
	});

	if (review.recommendations.length) {
		form.addGroup('recommendation', {
			label: t('editor.review.reviewerRecommendation'),
			description: t('editor.review.reviewerRecommendation.description'),
		});
		form.addFieldSelect('recommendationId', {
			groupId: 'recommendation',
			label: t('reviewer.article.recommendation'),
			options: review.recommendations.map(({id, title}) => ({
				value: id,
				label: localize(title),
			})),
			isRequired: true,
			value: review.recommendation?.id ?? null,
		});
	}
}

async function save(body) {
	const {isConfirmed, isReviewPubliclyVisible} = props.reviewAssignment;
	if (isConfirmed && isReviewPubliclyVisible && !(await confirmChanges())) {
		return {};
	}

	const {data, validationError, fetch} = useFetch(useUrl(path).apiUrl, {
		method: 'PATCH',
		body,
		expectValidationError: true,
	});
	await fetch();
	return {
		data: data.value?.data,
		validationError: toReviewFieldErrors(validationError.value),
	};
}

/** Readers see the changes at once. */
function confirmChanges() {
	return new Promise((resolve) => {
		const answerWith = (answer) => (close) => {
			resolve(answer);
			close();
		};
		openDialog({
			title: t('editor.review.saveChanges.title'),
			message: t('editor.review.saveChanges.message'),
			modalStyle: 'primary',
			close: () => resolve(false),
			actions: [
				{
					label: t('common.saveChanges'),
					isPrimary: true,
					callback: answerWith(true),
				},
				{
					label: t('common.cancel'),
					isWarnable: true,
					callback: answerWith(false),
				},
			],
		});
	});
}

function onSuccess() {
	closeModal();
	notify(t('common.changesSaved'), 'success');
	block(() => props.onSaved());
}
</script>
