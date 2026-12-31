import BuiltFormDialogBody from '@/components/FormModal/BuiltFormDialogBody.vue';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useFormModal} from '@/composables/useFormModal';
import {useModal} from '@/composables/useModal';
import {useNotify} from '@/composables/useNotify';
import {escapeHtml, stripHtml} from '@/utils/html';
import {localize, t} from '@/utils/i18n';
import {loadData} from '@/utils/loadData.js';
import {
	buildLanguageForm,
	buildNewVersionForm,
	buildPublishingForm,
	buildSendToEditorForm,
} from './versionForms.js';

/** The windows for a version as a whole, for submissionActions.js */

async function languageChange({submission, publication}, onChange) {
	const options = await loadData('submissionOptions');
	if (!options) {
		return;
	}
	useFormModal().openForm({
		id: 'submissionLanguage',
		title: t('submission.list.changeSubmissionLanguage.title'),
		description: stripHtml(localize(publication.fullTitle, publication.locale)),
		context: {submission, publication},
		build: (form) =>
			buildLanguageForm(form, {
				submission,
				publication,
				locales: options.locales,
			}),
		onSaved: onChange,
	});
}

async function versionCreate({submission, navigateToMenu}, onChange) {
	const versions = await loadData(`submissions/${submission.id}/nextVersions`);
	if (!versions) {
		return;
	}
	useModal().openDialog({
		title: t('publication.createVersion'),
		bodyComponent: BuiltFormDialogBody,
		bodyProps: {
			id: 'newVersion',
			build: (form) => buildNewVersionForm(form, {submission, versions}),
			onSaved: async ({id}) => {
				await onChange();
				navigateToMenu(`publication_${id}_titleAbstract`);
			},
		},
	});
}

/** Puts the text of a file into the editor of a version. There it can be saved. */
async function fileSendToEditor({submission, file, navigateToMenu}, onChange) {
	const canCreate = submission.can.createVersion;
	const versions = canCreate
		? await loadData(`submissions/${submission.id}/nextVersions`)
		: null;
	if (canCreate && !versions) {
		return;
	}
	useModal().openDialog({
		title: t('fileManager.sendFileToTextEditor'),
		bodyComponent: BuiltFormDialogBody,
		bodyProps: {
			id: 'sendToEditor',
			build: (form) => buildSendToEditorForm(form, {submission, versions}),
			onSaved: async ({id}) => {
				if (!submission.publications.some((version) => version.id === id)) {
					await onChange();
				}
				navigateToMenu(`publication_${id}_bodyText`, {importFileId: file.id});
			},
		},
	});
}

/** First asks for what nobody has decided yet, then whether it is meant. */
async function publicationPublish({submission, publication}, onChange) {
	const path = `submissions/${submission.id}/publications/${publication.id}`;
	const publishing = await loadData(`${path}/publishing`);
	if (!publishing) {
		return;
	}
	if (!publishing.needsDetails || !publication.can.update) {
		return confirmPublishing({path, publishing, publication}, onChange);
	}

	useFormModal().openForm({
		id: 'publishingDetails',
		title: t('publication.scheduledForPublication.reviewDetails.label'),
		description: t(
			'publication.scheduledForPublication.reviewDetails.description',
		),
		build: (form) =>
			buildPublishingForm(form, {submission, publication, publishing}),
		onSaved: async () => {
			const [decided, decidedPublication] = await Promise.all([
				loadData(`${path}/publishing`),
				loadData(path),
			]);
			onChange();
			if (decided && decidedPublication) {
				confirmPublishing(
					{path, publishing: decided, publication: decidedPublication},
					onChange,
				);
			}
		},
	});
}

function confirmPublishing({path, publishing, publication}, onChange) {
	const {openDialog} = useModal();
	const {confirmRequest} = useConfirmedRequest();
	const title = t('editor.submission.schedulePublication');
	const list = (problems) =>
		`<ul>${problems.map(({message}) => `<li>${message}</li>`).join('')}</ul>`;
	const paragraphs = [
		publishing.warnings.length > 0 &&
			`<p>${t('publication.publish.warning')}</p>${list(publishing.warnings)}`,
		`<p>${publishing.message}</p>`,
		publishing.problems.length > 0 && list(publishing.problems),
		publication.versionStage &&
			`<p>${t('publication.required.versionStage.alreadyAssignment', {
				versionString: escapeHtml(publication.versionName),
			})}</p>`,
		publishing.versionNameToCome &&
			publishing.can.publish &&
			`<p>${t('publication.required.versionStage.assignment', {
				versionString: escapeHtml(publishing.versionNameToCome),
			})}</p>`,
		publishing.identifiers?.length > 0 &&
			`<ul>${publishing.identifiers.map(describeIdentifier).join('')}</ul>`,
	].filter(Boolean);

	if (!publishing.can.publish) {
		openDialog({
			title,
			message: paragraphs.join(''),
			modalStyle: 'negative',
			actions: [{label: t('common.close'), callback: (close) => close()}],
		});
		return;
	}
	confirmRequest({
		title,
		message: paragraphs.join(''),
		path: `${path}/publish`,
		method: 'POST',
		confirmLabel:
			publishing.outcome === 'scheduled' ? title : t('publication.publish'),
		modalStyle: 'primary',
		onDone: () => {
			useNotify().notify(t('common.changesSaved'), 'success');
			return onChange();
		},
	});
}

/** Identifiers are assigned by hand, so this is the time to see that one is missing. */
function describeIdentifier({title, item, value}) {
	const label = t('semicolon', {label: `${title}, ${item}`});
	return `<li>${escapeHtml(`${label} ${value ?? t('submission.status.unassigned')}`)}</li>`;
}

function publicationUnpublish({submission, publication}, onChange) {
	const isScheduled = publication.status === 'scheduled';
	useConfirmedRequest().confirmRequest({
		title: isScheduled
			? t('publication.unschedule')
			: t('publication.unpublish'),
		message: isScheduled
			? t('publication.unschedule.confirm')
			: t('publication.unpublish.confirm'),
		path: `submissions/${submission.id}/publications/${publication.id}/unpublish`,
		method: 'POST',
		confirmLabel: isScheduled
			? t('publication.unschedule')
			: t('publication.unpublish'),
		onDone: onChange,
	});
}

export const publicationActions = {
	languageChange,
	versionCreate,
	fileSendToEditor,
	publicationPublish,
	publicationUnpublish,
};
