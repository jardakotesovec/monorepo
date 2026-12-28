import {http, HttpResponse} from 'msw';

const stages = ['submission', 'review', 'copyediting', 'production'];

function userGroup(id, role, name, values) {
	return {
		id,
		role,
		name: {en: name},
		abbreviation: {en: name.slice(0, 2).toUpperCase()},
		isDefault: true,
		isInUse: false,
		permitSelfRegistration: false,
		permitMetadataEdit: false,
		permitSettings: false,
		isOnMasthead: false,
		receivesBulkEmail: true,
		stages: [],
		can: {update: true, delete: true},
		...values,
	};
}

export const userGroups = [
	userGroup(2, 'manager', 'Journal manager', {
		stages,
		isInUse: true,
		permitSettings: true,
	}),
	userGroup(3, 'manager', 'Journal editor', {stages, isOnMasthead: true}),
	userGroup(5, 'sectionEditor', 'Section editor', {stages, isOnMasthead: true}),
	userGroup(7, 'assistant', 'Copyeditor', {stages: ['copyediting']}),
	userGroup(14, 'author', 'Author', {stages, permitSelfRegistration: true}),
	userGroup(16, 'reviewer', 'Reviewer', {
		stages: ['review'],
		isOnMasthead: true,
		permitSelfRegistration: true,
	}),
	userGroup(17, 'reader', 'Reader', {permitSelfRegistration: true}),
];

function roleOf(userGroupId, values) {
	const {name, role} = userGroups.find(({id}) => id === userGroupId);
	return {
		id: userGroupId * 10,
		userGroupId,
		name,
		role,
		startDate: '2025-01-10',
		endDate: null,
		isActive: true,
		hasEnded: false,
		isOnMasthead: false,
		...values,
	};
}

function user(id, givenName, familyName, roles, values) {
	const username = (givenName[0] + familyName).toLowerCase();
	return {
		id,
		username,
		name: `${givenName} ${familyName}`,
		givenName: {en: givenName},
		familyName: {en: familyName},
		preferredPublicName: {},
		email: `${username}@example.org`,
		affiliation: {en: 'University of Examples'},
		country: 'CA',
		orcid: null,
		interests: [],
		isDisabled: false,
		disabledReason: null,
		registeredAt: '2025-01-10T09:00:00+00:00',
		roles,
		can: {
			update: false,
			changeStatus: true,
			merge: true,
			receiveMerge: true,
			manageRoles: true,
			impersonate: true,
		},
		...values,
	};
}

export const users = [
	user(1, 'Daniel', 'Barnes', [roleOf(3, {isOnMasthead: true})]),
	user(2, 'Aisla', 'McCrae', [roleOf(5), roleOf(16)], {
		orcid: 'https://orcid.org/0000-0002-1825-0097',
	}),
	user(3, 'Carlo', 'Corino', [roleOf(14)], {
		isDisabled: true,
		disabledReason: 'Asked for it',
	}),
];

export const invitations = [
	{
		id: 1,
		status: 'pending',
		email: 'new.reviewer@example.org',
		userId: null,
		name: 'Nora New',
		givenName: {en: 'Nora'},
		familyName: {en: 'New'},
		affiliation: {en: 'Zoo of Brno'},
		country: 'CZ',
		inviter: 'Daniel Barnes',
		sentAt: '2026-05-04T10:00:00+00:00',
		expiresAt: '2026-05-07T10:00:00+00:00',
		roles: [
			{
				userGroupId: 16,
				name: {en: 'Reviewer'},
				startDate: '2026-05-04',
				endDate: null,
				isOnMasthead: true,
			},
		],
		can: {cancel: true},
	},
];

export const notifications = [
	{
		id: 1,
		type: 'editorAssignmentRequired',
		createdAt: '2026-05-04T10:00:00+00:00',
		isRead: false,
		text: 'A new article has been submitted to which an editor needs to be assigned.',
		title: 'Rivers of Alba',
		journal: {id: 1, path: 'publicknowledge', name: 'Public Knowledge'},
		url: '/publicknowledge/en/dashboard/editorial?workflowSubmissionId=1',
	},
	{
		id: 2,
		type: 'editorialReport',
		createdAt: '2026-05-01T10:00:00+00:00',
		isRead: true,
		text: 'Your editorial report is ready.',
		title: null,
		journal: {id: 1, path: 'publicknowledge', name: 'Public Knowledge'},
		url: null,
	},
];

export const profile = {
	...user(20, 'Daniel', 'Barnes', []),
	biography: {},
	signature: {},
	phone: null,
	mailingAddress: null,
	url: null,
	locales: ['en'],
	interests: ['Optics'],
	profileImageUrl: null,
	pendingEmail: null,
	firstRoleDate: null,
};

const list = (path, items) =>
	http.get(`*/${path}`, () =>
		HttpResponse.json({
			data: items,
			meta: {total: items.length, currentPage: 1, lastPage: 1, perPage: 25},
		}),
	);

/** Answers the requests of the screens about users, roles and the own account */
export const peopleHandlers = [
	list('users', users),
	http.get('*/users/:id', ({params}) =>
		HttpResponse.json({data: users.find(({id}) => id === Number(params.id))}),
	),
	list('invitations', invitations),
	http.get('*/invitations/:id', () =>
		HttpResponse.json({data: invitations[0]}),
	),
	list('userGroups', userGroups),
	list('countries', [
		{code: 'CA', name: 'Canada'},
		{code: 'CZ', name: 'Czechia'},
	]),
	list('reviewingInterests', ['Optics', 'Ornithology']),
	http.get('*/me/profile', () => HttpResponse.json({data: profile})),
	http.delete(
		'*/me/profile/orcid',
		() => new HttpResponse(null, {status: 204}),
	),
	list('me/tokens', []),
	list('me/roles', []),
	list('me/roles/elsewhere', []),
	list('me/notifications', notifications),
	http.patch('*/me/notifications', () =>
		HttpResponse.json({data: {unread: 0}}),
	),
	http.get('*/me/notifications/unreadCount', () =>
		HttpResponse.json({data: {unread: 1}}),
	),
	list('me/notificationPreferences', [
		{
			type: 'newVersion',
			label: 'A new version of your submission was published.',
			category: 'submissions',
			delivery: 'appAndEmail',
			options: ['none', 'app', 'appAndEmail'],
		},
	]),
];
