import {http, HttpResponse} from 'msw';
import BodyTextEditor from './BodyTextEditor.vue';

const submissionId = 19;
const publicationId = 20;

const documentContent = {
	type: 'doc',
	content: [
		{
			type: 'paragraph',
			content: [
				{
					type: 'text',
					text: 'This is sample body text loaded from the API for Storybook.',
				},
			],
		},
	],
};

const bodyText = {
	data: {
		fileId: 901,
		documents: {en: documentContent},
		citationStyle: 'apa',
		citationStyles: ['ieee', 'apa'],
	},
};
const file = {
	data: {id: 3001, url: 'https://mock/files/3001', mimeType: 'image/png'},
};

export default {
	title: 'Components/BodyTextEditor',
	component: BodyTextEditor,
	parameters: {
		msw: {
			handlers: [
				http.get('*/submissions/19/publications/20/bodyText', () =>
					HttpResponse.json(bodyText),
				),
				// PUT is sent as POST with the header X-Http-Method-Override
				http.post('*/submissions/19/publications/20/bodyText', () =>
					HttpResponse.json(bodyText),
				),
				http.get('*/submissions/19/files', () => HttpResponse.json({data: []})),
				http.post('*/uploads', () =>
					HttpResponse.json({data: {id: 1}}, {status: 201}),
				),
				http.post('*/submissions/19/files', () =>
					HttpResponse.json(file, {status: 201}),
				),
			],
		},
	},
	decorators: [
		() => ({
			template: '<div style="height: 900px; overflow: auto"><story /></div>',
		}),
	],
};

export const Default = {
	args: {
		submissionId,
		publicationId,
		citations: [],
	},
};

/** References can be dragged into the text or inserted with "Cite". */
export const WithReferences = {
	args: {
		submissionId,
		publicationId,
		citations: [
			{
				id: 285,
				rawCitation:
					'Bornmann, L., Haunschild, R., Boyack, K. W., Marx, W., & Minx, J. C. (2022). How relevant is climate change research for climate change policy? An empirical analysis based on Overton data. PLoS ONE, 17(9), e0274693.',
			},
			{
				id: 286,
				rawCitation:
					'Willinsky, J. (2006). The access principle: The case for open access to research and scholarship. MIT Press.',
			},
		],
	},
};
