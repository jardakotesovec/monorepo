import {
	getSubmissionFileSources,
	useAttachments,
} from '@/components/FileAttacher/useAttachments';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLetterFields} from '@/composables/useLetterFields';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';
import {toFormLocales} from '@/utils/languages';

/** Of the reviewers and of the authors in the round, as an editor can send them */
const AttachableFiles = {
	internalReview: [
		'reviewAttachment',
		'internalReviewFile',
		'internalReviewRevision',
	],
	review: ['reviewAttachment', 'reviewFile', 'reviewRevision'],
};

/** Asking the authors to answer the reviews of a round, the answer, and correcting it */
export function useAuthorResponseForms() {
	const {t} = useLocalize();
	const {openDialog} = useModal();
	const {openForm} = useFormModal();
	const {addLetterFields, toLetterRequest, toLetterFieldErrors} =
		useLetterFields();

	const getPath = ({submission, reviewRound}) =>
		`submissions/${submission.id}/reviewRounds/${reviewRound.id}/authorResponse`;

	/** null if the API refused */
	async function load(path) {
		const {data, fetch} = useFetch(useUrl(path).apiUrl);
		await fetch();
		return data.value?.data ?? null;
	}

	async function send(path, method, body) {
		const {data, validationError, fetch} = useFetch(useUrl(path).apiUrl, {
			method,
			body,
			expectValidationError: true,
		});
		await fetch();
		return {data: data.value?.data, validationError: validationError.value};
	}

	/** The text and those in whose name it is written. */
	async function openResponseForm(
		args,
		{id, title, description, message, submitLabel, response = null, submit},
		onChange,
	) {
		const {submission, reviewRound} = args;
		const publication = `submissions/${submission.id}/publications/${reviewRound.publicationId}`;
		const [{languages, locale} = {}, contributors] = await Promise.all([
			load(publication).then((data) => data ?? undefined),
			load(`${publication}/contributors`),
		]);
		if (!languages || !contributors) {
			return;
		}

		openForm({
			id,
			title,
			description,
			message,
			build: (form) => {
				form.initEmptyForm(id, {
					locales: toFormLocales(languages),
					customSubmit: submit,
				});
				Object.assign(form.form.value, {
					primaryLocale: locale,
					visibleLocales: [locale],
				});
				form.addPage('default', {submitButton: {label: submitLabel}});
				form.addGroup('default');
				form.addFieldRichTextArea('text', {
					groupId: 'default',
					label: t('submission.reviewRound.authorResponse'),
					toolbar: 'bold italic underline bullist',
					plugins: ['lists'],
					size: 'large',
					isMultilingual: true,
					isRequired: true,
					value: {...response?.text},
				});
				form.addFieldOptions('contributorIds', 'checkbox', {
					groupId: 'default',
					label: t('submission.authors'),
					description: t(
						'submission.reviewRound.associatedAuthors.description',
					),
					isRequired: true,
					options: contributors.map(({id, name}) => ({
						value: id,
						label: name,
					})),
					value: response?.contributors.map(({id}) => id) ?? [],
				});
			},
			onSaved: () => onChange(),
		});
	}

	function openAnswerForm(args, onChange) {
		return openResponseForm(
			args,
			{
				id: 'authorResponse',
				title: t('submission.reviewRound.submitYourResponse'),
				description: t('submission.reviewRound.authorResponse.note'),
				message: t('submission.reviewRound.authorResponse.submitted'),
				submitLabel: t('submission.reviewRound.authorReviewResponse.submit'),
				submit: async (body) => {
					const result = await send(getPath(args), 'POST', body);
					if (!result.data && !result.validationError) {
						// Another author was faster, or the editors changed their mind.
						onChange();
					}
					return result;
				},
			},
			onChange,
		);
	}

	/** @param {Object} args - Also `response`, from the API */
	function openCorrectionForm({response, ...args}, onChange) {
		return openResponseForm(
			args,
			{
				id: 'authorResponseCorrection',
				title: t('submission.reviewRound.authorResponse.modifyAuthorResponse'),
				description: t(
					'submission.reviewRound.authorResponse.modify.description',
				),
				submitLabel: t('common.saveChanges'),
				response,
				submit: async (body) =>
					response.isConfirmed &&
					response.isPublicWhenConfirmed &&
					!(await confirmPublicChange())
						? {}
						: send(`${getPath(args)}/${response.id}`, 'PATCH', body),
			},
			onChange,
		);
	}

	/** Readers see the changes at once. */
	function confirmPublicChange() {
		return new Promise((resolve) => {
			const answerWith = (answer) => (close) => {
				resolve(answer);
				close();
			};
			openDialog({
				title: t('submission.reviewRound.authorResponse.saveChanges.title'),
				message: t('submission.reviewRound.authorResponse.saveChanges.message'),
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

	/**
	 * The email with which an editor asks the authors
	 *
	 * @param {Object} args - Also `authors`: those who get it, `[{name}]`
	 */
	async function openRequestForm({authors, ...args}, onChange) {
		const {submission, reviewRound} = args;
		const letter = await load(`${getPath(args)}/letter`);
		if (!letter) {
			return;
		}
		const attachments = useAttachments([
			...getSubmissionFileSources(
				submission,
				true,
				AttachableFiles[reviewRound.stage],
			),
			{type: 'libraryFile', props: {submissionId: submission.id}},
		]);

		openForm({
			id: 'authorResponseRequest',
			title: t('editor.submission.reviewRound.requestAuthorResponse'),
			description: [
				t('editor.submission.reviewRound.aboutToRequestAuthorReviewResponse'),
				`${t('semicolon', {label: t('email.to')})} ${authors.map(({name}) => name).join(', ')}`,
			].join(' — '),
			message: t(
				'editor.submission.reviewRound.authorReviewResponseRequestSent',
			),
			build: (form) => {
				form.initEmptyForm('authorResponseRequest', {
					toRequest: toLetterRequest,
					customSubmit: async ({message}) => {
						const {data, validationError} = await send(
							`${getPath(args)}/request`,
							'POST',
							{message: {...message, ...attachments.getIds()}},
						);
						if (!data && !validationError) {
							// Another editor was faster, or nobody is left who could be asked.
							onChange();
						}
						return {
							data,
							validationError: toLetterFieldErrors(validationError),
						};
					},
				});
				form.addPage('default', {
					submitButton: {
						label: t(
							'editor.submission.reviewRound.authorReviewResponse.submitRequest',
						),
					},
				});
				form.addGroup('default');
				addLetterFields(form, {
					groupId: 'default',
					letter,
					bodyLabel: t('stageParticipants.notify.message'),
					withCopies: true,
					attachments,
				});
			},
			onSaved: () => onChange(),
		});
	}

	return {getPath, openAnswerForm, openCorrectionForm, openRequestForm};
}
