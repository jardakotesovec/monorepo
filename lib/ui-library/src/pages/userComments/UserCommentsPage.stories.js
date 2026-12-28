import {within, userEvent} from 'storybook/test';
import {http, HttpResponse} from 'msw';
import UserCommentsPage from './UserCommentsPage.vue';

const person = {
	id: 3,
	name: 'Ada Reader',
	initials: 'AR',
	affiliation: {en: 'University of Examples'},
	orcid: 'https://orcid.org/0000-0002-1825-0097',
	isOrcidVerified: true,
};
const comment = {
	id: 1,
	text: '<p>A very clear article.</p>',
	createdAt: '2026-05-04T10:00:00+00:00',
	status: 'approved',
	reportCount: 1,
	approvedAt: '2026-05-05T10:00:00+00:00',
	moderatorName: 'Daniel Barnes',
	author: person,
	publication: {
		id: 7,
		submissionId: 17,
		title: {en: 'Rivers of <em>Alba</em>'},
		authorsShort: 'Brook et al.',
	},
	can: {update: true, delete: true},
};
const comments = [
	comment,
	{...comment, id: 2, status: 'waiting', reportCount: 0, approvedAt: null},
];

export default {
	title: 'Pages/UserCommentsPage',
	component: UserCommentsPage,
	parameters: {
		msw: {
			handlers: [
				http.get('*/comments', () =>
					HttpResponse.json({data: comments, meta: {total: 2}}),
				),
				http.get('*/comments/:id/reports', () =>
					HttpResponse.json({
						data: [
							{
								id: 1,
								note: 'Not about the article',
								createdAt: comment.createdAt,
								user: person,
							},
						],
					}),
				),
			],
		},
	},
};

export const Default = {};

export const Comment = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		const [first] = await canvas.findAllByRole('button', {
			name: 'More Actions',
		});
		await userEvent.click(first);
		await userEvent.click(await canvas.findByText('View Comment'));
	},
};
