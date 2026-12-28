import {useLocalize} from '@/composables/useLocalize';
import {escapeHtml, stripHtml} from '@/utils/html';

const PREFIX = 'answer';

/**
 * The fields to write a review: two comments, or the questions of the review
 * form that the journal uses. For the reviewer and for editors who correct it.
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} review - From the API: `form`, `commentForAuthor`, `commentForEditor`
 * @param {Object} options
 * @param {string} options.groupId
 * @param {boolean} [options.withCommentForEditor]
 */
export function addReviewFields(
	form,
	review,
	{groupId, withCommentForEditor = true},
) {
	const {t, localize} = useLocalize();

	if (review.form) {
		review.form.questions.forEach((question) =>
			addQuestion(form, question, {groupId, localize}),
		);
		return;
	}

	form.addFieldRichTextArea('commentForAuthor', {
		groupId,
		label: t('submission.comments.canShareWithAuthor'),
		description: t('submission.comments.canShareWithAuthor.description'),
		size: 'large',
		value: review.commentForAuthor ?? '',
	});
	if (withCommentForEditor) {
		form.addFieldRichTextArea('commentForEditor', {
			groupId,
			label: t('submission.comments.cannotShareWithAuthor'),
			description: t('submission.comments.cannotShareWithAuthor.description'),
			size: 'large',
			value: review.commentForEditor ?? '',
		});
	}
}

function addQuestion(
	{addFieldText, addFieldTextArea, addFieldOptions, addFieldSelect},
	{id, type, question, description, isRequired, options, answer},
	{groupId, localize},
) {
	const name = `${PREFIX}${id}`;
	const field = {
		groupId,
		label: stripHtml(localize(question)),
		description: localize(description),
		isRequired,
	};
	const choices = () =>
		options.map(({value, label}) => ({value, label: localize(label)}));
	const withHtml = (choice) => ({...choice, label: escapeHtml(choice.label)});

	switch (type) {
		case 'smallText':
			return addFieldText(name, {...field, size: 'small', value: answer ?? ''});
		case 'text':
			return addFieldText(name, {...field, size: 'large', value: answer ?? ''});
		case 'textarea':
			return addFieldTextArea(name, {
				...field,
				size: 'large',
				value: answer ?? '',
			});
		case 'checkboxes':
			return addFieldOptions(name, 'checkbox', {
				...field,
				options: choices().map(withHtml),
				value: answer ?? [],
			});
		case 'radioButtons':
			return addFieldOptions(name, 'radio', {
				...field,
				options: choices().map(withHtml),
				value: answer,
			});
		case 'dropdown':
			return addFieldSelect(name, {
				...field,
				options: [{value: '', label: ''}, ...choices()],
				size: 'large',
				value: answer ?? '',
			});
	}
}

/** The values of the form as the API takes them: the answers by the ids of the questions */
export function toReviewRequest(values) {
	const others = {};
	const answers = {};

	Object.entries(values).forEach(([name, value]) => {
		const id = getQuestionId(name);
		if (id) {
			answers[id] = value === '' ? null : value;
		} else {
			others[name] = value;
		}
	});

	return {...others, ...(Object.keys(answers).length && {answers})};
}

/** The other way round for what is wrong: `answers.12` and `answers.12.0` are about the field `answer12`. */
export function toReviewFieldErrors(problem) {
	if (!problem?.errors) {
		return problem;
	}

	return {
		...problem,
		errors: Object.fromEntries(
			Object.entries(problem.errors).map(([key, texts]) => [
				key.replace(/^answers\.(\d+).*$/, `${PREFIX}$1`),
				texts,
			]),
		),
	};
}

function getQuestionId(name) {
	return name.match(new RegExp(`^${PREFIX}(\\d+)$`))?.[1];
}

/** What was answered, as texts to read */
export function getAnswerTexts({type, options, answer}, localize) {
	if (answer === null || answer === undefined || answer === '') {
		return [];
	}
	if (!options) {
		return [String(answer)];
	}

	const chosen = type === 'checkboxes' ? answer : [answer];
	return options
		.filter(({value}) => chosen.includes(value))
		.map(({label}) => localize(label));
}

/** Is there a question that needs an answer and has none? */
export function lacksAnswer(reviewForm) {
	return !!reviewForm?.questions.some(
		({isRequired, answer}) =>
			isRequired &&
			(Array.isArray(answer) ? !answer.length : (answer ?? '') === ''),
	);
}
