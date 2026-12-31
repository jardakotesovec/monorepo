import {useLocalize} from '@/composables/useLocalize';
import {t} from '@/utils/i18n';
import {getCreativeCommonsLicenses} from '@/utils/licenses';
import {submittingOfAuthors, workflowOfAuthors} from './posting.js';
import {addRelationFields, reviewRelation} from './relation/relationFields.js';
import {settingsFields} from './settingsFields.js';

const {tk} = useLocalize();

/**
 * What a preprint server adds to the pages that all applications have, in the same way
 * as a plugin. What it has instead of something is in definition.js.
 */
export async function extendEditorial(registry) {
	// Many modules of the library read window.pkp when they are loaded, and it is only there by now.
	const [
		{default: GalleyManager},
		{default: WizardReviewGalleys},
		{galleysOfAuthors, viewGalley},
	] = await Promise.all([
		import('@/managers/GalleyManager/GalleyManager.vue'),
		import('./WizardReviewGalleys.vue'),
		import('./galleys/galleysOfAuthors.js'),
	]);

	// The first step, see GalleysStep.php.
	registry.addWizardSection({
		step: 'galleys',
		name: 'galleys',
		label: tk('submission.files'),
		component: GalleyManager,
		reviewComponent: WizardReviewGalleys,
	});

	// On the workflow page both have a part of their own.
	registry.addPublicationFields({
		name: 'wizardLicense',
		label: tk('submission.license'),
		wizardStep: 'editors',
		addFields: addLicenseField,
		isShown: () => false,
	});
	registry.addPublicationFields({
		name: 'wizardRelation',
		label: tk('publication.relation.label'),
		wizardStep: 'editors',
		addFields: addRelationFields,
		isShown: () => false,
		// Both in one sentence
		review: {relationStatus: reviewRelation, vorDoi: null},
	});

	Object.entries(workflowOfAuthors).forEach(([name, extend]) =>
		registry.storeExtendFn('workflow', name, extend),
	);
	Object.entries(submittingOfAuthors).forEach(([name, extend]) =>
		registry.storeExtendFn('submissionWizardPage', name, extend),
	);

	Object.entries(galleysOfAuthors).forEach(([name, extend]) =>
		registry.storeExtendFn('galleyManager', name, extend),
	);
	registry.storeAddFn('galleyManager', 'galleyView', viewGalley);

	Object.entries(settingsFields).forEach(([form, addFields]) =>
		registry.extendForm(form, addFields),
	);
}

/** One of Creative Commons, or another one whose address the author writes */
export function addLicenseField(form, {publication}) {
	form.addField('licenseUrl', {
		component: 'field-radio-input',
		label: t('submission.license'),
		description: t('submission.licenseSection.description'),
		isRequired: true,
		options: [
			...getCreativeCommonsLicenses(),
			{
				value: 'other',
				label: t('manager.distribution.license.other'),
				isInput: true,
			},
		],
		value: publication.licenseUrl,
	});
}
