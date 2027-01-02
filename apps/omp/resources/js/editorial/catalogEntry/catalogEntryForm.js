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

/** Where a version of a book is in the catalog, and what readers see there */
export async function buildCatalogEntryForm(form, {submission, publication}) {
	const [series, categories] = await Promise.all([
		loadData('sections'),
		loadData('categories'),
	]);

	initPublicationForm(form, 'catalogEntry', publication);
	form.addGroup('placement', {label: t('publication.placement')});
	form.addGroup('publicationTiming', {
		label: t('publication.publicationTiming'),
	});
	form.addGroup('versionAndUpdates', {
		label: t('publication.versionAndUpdates'),
	});
	form.addGroup('display', {label: t('publication.display')});
	form.addGroup('access', {label: t('publication.access')});

	const placement = {groupId: 'placement'};
	addSectionField(
		form,
		publication,
		(series ?? []).map((one) => ({...one, title: one.fullTitle})),
		placement,
	);
	// A book can be in no series.
	form.getField('sectionId').options.unshift({
		value: null,
		label: t('common.none'),
	});
	form.addFieldText('seriesPosition', {
		...placement,
		label: t('submission.submit.seriesPosition'),
		description: t('submission.submit.seriesPosition.description'),
		value: publication.seriesPosition,
	});
	addCategoriesField(form, publication, categories ?? [], {
		...placement,
		description: t('publication.categories.description'),
	});

	addPublicationDateField(form, publication, {
		groupId: 'publicationTiming',
		label: t('publication.datePublished'),
	});
	await addUpdateFields(form, submission, publication, {
		groupId: 'versionAndUpdates',
	});
	addCoverImageField(form, publication, {
		groupId: 'display',
		label: t('monograph.coverImage'),
	});
	addUrlPathField(form, publication, {groupId: 'access'});
	addIdentityField(form, publication);
}

/** Who the press was when this was published. It stays as it was. */
function addIdentityField(form, publication) {
	const items = [
		[t('manager.setup.contextTitle'), localize(publication.journalName)],
		[
			t('manager.setup.contextInitials'),
			localize(publication.journalAbbreviation),
		],
		[t('manager.setup.publisher'), publication.publisher],
		[t('manager.setup.publisherLocation'), publication.publisherLocation],
		[
			t('manager.settings.publisherCodeType'),
			publication.codeTypeName &&
				`${publication.codeTypeName} (${publication.codeType})`,
		],
		[t('manager.settings.publisherCode'), publication.codeValue],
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
