import {http, HttpResponse} from 'msw';
import {
	getPublicationHandlers,
	getPublicationMock,
	readOnly,
} from '@/mockFactories/publicationMock';
import {getSubmissionMock} from '@/mockFactories/submissionMock';
import PublicationForm from './PublicationForm.vue';
import * as forms from './publicationForms.js';

const answer = (path, data) =>
	http.get(`*/${path}`, () => HttpResponse.json({data}));

export default {
	title: 'Pages/Workflow/PublicationForm',
	component: PublicationForm,
	args: {submission: getSubmissionMock(), publication: getPublicationMock()},
	parameters: {
		msw: {
			handlers: [
				...getPublicationHandlers(),
				answer('sections', [
					{id: 1, title: {en: 'Articles'}, isInactive: false},
					{id: 2, title: {en: 'Reviews'}, isInactive: false},
				]),
				answer('categories', [
					{id: 1, parentId: null, title: {en: 'Sciences'}},
					{id: 2, parentId: 1, title: {en: 'Biology'}},
				]),
				http.get('*/issues', ({request}) =>
					HttpResponse.json({
						data:
							new URL(request.url).searchParams.get('isPublished') === '1'
								? [
										{
											id: 1,
											identification: 'Vol. 1 No. 1 (2025)',
											isPublished: true,
										},
									]
								: [
										{
											id: 2,
											identification: 'Vol. 1 No. 2 (2026)',
											isPublished: false,
										},
									],
					}),
				),
			],
		},
	},
};

export const TitleAbstract = {
	args: {id: 'titleAbstract', build: forms.buildTitleAbstractForm},
};

export const Metadata = {
	args: {id: 'metadata', build: forms.buildMetadataForm},
};

export const Issue = {args: {id: 'issue', build: forms.buildIssueForm}};

export const License = {
	args: {id: 'permissionDisclosure', build: forms.buildLicenseForm},
};

/** The authors of a published version can only read it. */
export const ReadOnly = {
	args: {
		...TitleAbstract.args,
		publication: getPublicationMock({can: readOnly}),
	},
};
