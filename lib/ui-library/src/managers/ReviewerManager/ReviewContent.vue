<template>
	<div class="space-y-6">
		<template v-if="review.form">
			<div v-if="!forAuthor && localize(review.form.description)">
				<div
					v-strip-unsafe-html="localize(review.form.description)"
					dir="auto"
					class="semantic-defaults text-lg-normal"
				></div>
			</div>
			<div v-for="question in questions" :key="question.id">
				<component :is="headingLevel" class="text-lg-bold">
					<span
						v-strip-unsafe-html="question.title"
						dir="auto"
						class="[&_p]:inline"
					></span>
					<span v-if="forAuthor && question.isRequired">*</span>
				</component>
				<p v-if="!question.texts.length" class="text-lg-normal">—</p>
				<ul v-else-if="question.texts.length > 1" class="list-disc ps-6">
					<li v-for="text in question.texts" :key="text" class="text-lg-normal">
						{{ text }}
					</li>
				</ul>
				<p v-else class="whitespace-pre-line text-lg-normal">
					{{ question.texts[0] }}
				</p>
			</div>
		</template>
		<div v-for="comment in review.comments" v-else :key="comment.id">
			<component :is="headingLevel" class="text-lg-bold">
				{{
					comment.isForAuthor
						? t('submission.comments.canShareWithAuthor')
						: t('submission.comments.cannotShareWithAuthor')
				}}
			</component>
			<div
				v-strip-unsafe-html="comment.text"
				dir="auto"
				class="semantic-defaults text-lg-normal"
			></div>
		</div>
		<p
			v-if="!review.form && !review.comments.length"
			class="text-lg-normal text-secondary"
		>
			{{ t('submission.comments.noComments') }}
		</p>
	</div>
</template>

<script setup>
import {computed} from 'vue';
import {useLocalize} from '@/composables/useLocalize';
import {getAnswerTexts} from './reviewFields';

/** The text of a review to read: comments, or the answers to the questions of the journal */
const props = defineProps({
	/** From the API: `comments` and `form` */
	review: {type: Object, required: true},
	/** For the heading of each part */
	headingLevel: {type: String, default: 'h3'},
	/** Authors get the questions alone. */
	forAuthor: {type: Boolean, default: false},
});

const {t, localize} = useLocalize();

const questions = computed(() =>
	props.review.form.questions.map((question) => ({
		id: question.id,
		title: localize(question.question),
		isRequired: question.isRequired,
		texts: getAnswerTexts(question, localize),
	})),
);
</script>
