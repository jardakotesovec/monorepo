import {useLocalize} from '@/composables/useLocalize';
import {escapeHtml} from '@/utils/html';
import {localize, t} from '@/utils/i18n';
import {getLanguageName} from '@/utils/languages';
import {getLicenseName} from '@/utils/licenses';
import {
	addMarketingItems,
	addMarketingMenu,
} from './marketing/marketingPages.js';
import {settingsFields} from './settingsFields.js';
import {getWorkTypes} from './workflow/bookForm.js';

const {tk} = useLocalize();

/**
 * What a press adds to the pages that all applications have, in the same way as a
 * plugin: chapters in the wizard, the question about the kind of book, there and in the workflow, the marketing
 * of a book, and the subjects of Thema. What it has instead of something is in definition.js.
 */
export async function extendEditorial(registry) {
	// Many modules of the library read window.pkp when they are loaded, and it is only there by now.
	const [{default: ChapterManager}, {default: ChapterReview}] =
		await Promise.all([
			import('./chapters/ChapterManager.vue'),
			import('./chapters/ChapterReview.vue'),
		]);

	// Chapters are written by some of the contributors, so they come after them.
	registry.addWizardSection({
		step: 'contributors',
		name: 'chapters',
		label: tk('submission.chapters'),
		description: tk('submission.wizard.chapters.description'),
		component: ChapterManager,
		reviewComponent: ChapterReview,
	});

	registry.storeExtendFn('workflow', 'getHeaderItems', addWorkTypeButton);
	registry.storeExtendFn('workflow', 'getMenuItems', addMarketingMenu);
	registry.storeExtendFn('workflow', 'getPrimaryItems', addMarketingItems);
	registry.extendForm('submissionStart', addWorkTypeField);
	registry.storeExtendFn('submissionWizardPage', 'getStartText', nameWorkType);
	registry.extendForm('publicationLicense', addChapterLicenseField);
	['publicationMetadata', 'submissionLanguage', 'wizardForTheEditors'].forEach(
		(form) => registry.extendForm(form, offerThemaSubjects),
	);
	Object.entries(settingsFields).forEach(([form, addFields]) =>
		registry.extendForm(form, addFields),
	);
}

/** The kind of book, after the library in the header of the workflow. Authors answered this at the start. */
export function addWorkTypeButton(items, {submission, isEditorial}) {
	const library = items.findIndex(({props}) => props?.action === 'libraryOpen');

	return isEditorial
		? items.toSpliced(library + 1, 0, {
				component: 'WorkTypeButton',
				props: {submission},
			})
		: items;
}

/** Says at the start, and as long as it is a draft, whether the chapters have authors of their own. */
export function addWorkTypeField(form, {submission}) {
	form.addFieldOptions(
		'workType',
		'radio',
		{
			label: t('submission.workflowType'),
			description: t('submission.workflowType.description'),
			options: getWorkTypes(),
			isRequired: true,
			value: submission?.workType ?? 'monograph',
		},
		{positionAfter: 'title'},
	);
}

/** The wizard names above its steps what was chosen at the start: the kind of book, the language if there was a choice, and the series. */
export function nameWorkType(text, {submission, wizard}) {
	const isEditedVolume = submission.workType === 'editedVolume';
	const language = escapeHtml(getLanguageName(submission.locale));
	const series = escapeHtml(localize(submission.section?.title));
	let sentence;
	if (wizard.locales.length < 2) {
		sentence = isEditedVolume
			? t('submission.wizard.submitting.editedVolume')
			: t('submission.wizard.submitting.monograph');
	} else {
		sentence = isEditedVolume
			? t('submission.wizard.submitting.editedVolumeInLanguage', {language})
			: t('submission.wizard.submitting.monographInLanguage', {language});
	}
	return series
		? `${sentence} ${t('semicolon', {label: t('series.series')})}<strong>${series}</strong>.`
		: sentence;
}

/** The chapters of an edited volume can have another licence than the book. */
export function addChapterLicenseField(form, {submission, publication}) {
	if (submission.workType !== 'editedVolume') {
		return;
	}
	const {chapterLicenseUrl, licenseUrl, defaultRights, can} = publication;
	const usual = licenseUrl || defaultRights.licenseUrl;
	const isUsual = !!usual && !chapterLicenseUrl;

	form.addFieldText('chapterLicenseUrl', {
		label: t('publication.chapterDefaultLicenseURL'),
		description: isUsual
			? t('submission.license.description', {
					licenseUrl: escapeHtml(usual),
					licenseName: escapeHtml(getLicenseName(usual)),
				})
			: undefined,
		size: 'large',
		value: chapterLicenseUrl ?? '',
		optIntoEdit: can.update && isUsual,
		optIntoEditLabel: t('common.override'),
	});
}

/** Subjects are searched in Thema, and maybe nothing else is allowed. */
export function offerThemaSubjects(form, {publication}) {
	const field = form.getField('subjects');
	const {thema} = publication.requirements;
	if (!field || thema === 'off') {
		return;
	}
	const isRequired = thema === 'required';

	field.allowCustom = !isRequired;
	// In the wizard the explanation is a text, elsewhere it waits behind a button.
	field[field.tooltip ? 'tooltip' : 'description'] = [
		t('manager.setup.metadata.subjects.thema.tooltip'),
		isRequired && t('manager.setup.metadata.subjects.thema.freeTextNotAllowed'),
	]
		.filter(Boolean)
		.join(' ');
}
