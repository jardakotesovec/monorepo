import {
	addCategoriesField,
	addCoverImageField,
	addPublicationDateField,
	addSectionField,
	addUpdateFields,
	addUrlPathField,
	initPublicationForm,
} from '@/pages/workflow/publication/publicationForms.js';
import {escapeHtml} from '@/utils/html';
import {localize, t} from '@/utils/i18n';
import {loadData} from '@/utils/loadData.js';

/** Where a version is in the archive of the server, and what readers see there */
export async function buildPreprintEntryForm(form, {submission, publication}) {
	const [sections, categories] = await Promise.all([
		loadData('sections'),
		loadData('categories'),
	]);

	initPublicationForm(form, 'preprintEntry', publication);
	form.addGroup('placement', {label: t('publication.placement')});
	form.addGroup('publicationTiming', {
		label: t('publication.publicationTiming'),
	});
	form.addGroup('versionAndUpdates', {
		label: t('publication.versionAndUpdates'),
	});
	form.addGroup('display', {label: t('publication.display')});
	form.addGroup('access', {label: t('publication.access')});

	addSectionField(form, publication, sections ?? [], {groupId: 'placement'});
	addCategoriesField(form, publication, categories ?? [], {
		groupId: 'placement',
		description: t('publication.categories.description'),
	});
	addPublicationDateField(form, publication, {
		groupId: 'publicationTiming',
		label: t('publication.datePublished'),
	});
	await addUpdateFields(form, submission, publication, {
		groupId: 'versionAndUpdates',
	});
	addCoverImageField(form, publication, {groupId: 'display'});
	addUrlPathField(form, publication, {groupId: 'access'});
	addIdentityField(form, publication);
}

/** What the server was called when this was posted. It stays as it was. */
function addIdentityField(form, publication) {
	const items = [
		[t('manager.setup.contextTitle'), localize(publication.journalName)],
		[
			t('manager.setup.serverAbbreviation'),
			localize(publication.journalAbbreviation),
		],
		[t('manager.setup.publisherLocation'), publication.publisherLocation],
	].filter(([, value]) => value);
	if (!items.length) {
		return;
	}

	form.addGroup('identity', {label: t('publication.identity')});
	form.addFieldHtml('identity', {
		groupId: 'identity',
		label: t('publication.journalIdentity'),
		description: `${t('publication.identityAtPublication.description')}<ul>${items
			.map(
				([label, value]) =>
					`<li><strong>${escapeHtml(t('semicolon', {label}))}</strong> ${escapeHtml(value)}</li>`,
			)
			.join('')}</ul>`,
		isInert: true,
	});
}
