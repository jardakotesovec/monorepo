import {describe, expect, it, vi} from 'vitest';
import {
	asSubmitted,
	canDeposit,
	getShownVersion,
	getStatus,
	toItem,
} from './doiItems.js';

vi.stubGlobal('pkp', {context: {currentLocale: 'en'}});

const version = (isPublished, ...statuses) => ({
	isPublished,
	dois: statuses.map((status) => ({status})),
});

describe('doiItems', () => {
	it('shows the current version of a submission', () => {
		const item = toItem('submissions', {
			id: 5,
			title: {en: 'Kelp'},
			authorsShort: 'Algae',
			versions: [
				{publicationId: 9, isCurrent: false, dois: []},
				{publicationId: 7, isCurrent: true, dois: []},
			],
		});
		expect(getShownVersion(item).id).toBe(7);
	});

	it('shows what was just sent to the agency as submitted', () => {
		const doi = (type, status, isPublished = true) => ({
			type,
			status,
			isPublished,
		});
		const {versions} = asSubmitted(
			{
				versions: [
					{
						dois: [
							doi('publication', 'stale'),
							doi('publication', 'registered'),
							doi('publication', 'unregistered', false),
							doi('representation', 'unregistered'),
							doi('publication', null),
						],
					},
				],
			},
			{types: ['publication']},
		);
		expect(versions[0].dois.map(({status}) => status)).toEqual([
			'submitted',
			'registered',
			'unregistered',
			'unregistered',
			null,
		]);
	});

	it('treats an issue as something with one version', () => {
		const item = toItem('issues', {
			id: 2,
			identification: 'Vol. 1',
			isPublished: true,
			dois: [{status: null}],
		});
		expect(item.title).toBe('Vol. 1');
		expect(getStatus(getShownVersion(item))).toBe('needsDoi');
	});

	it('has the status that needs most attention', () => {
		expect(getStatus(version(false, 'unregistered'))).toBe('unpublished');
		expect(getStatus(version(true, 'registered', null))).toBe('registered');
		expect(getStatus(version(true, 'registered', 'error'))).toBe('error');
		expect(getStatus(version(true, 'submitted', 'unregistered'))).toBe(
			'unregistered',
		);
	});

	it('deposits what the agency does not know, or not in this form', () => {
		expect(canDeposit(version(true, 'stale'))).toBe(true);
		expect(canDeposit(version(true, 'registered', 'submitted'))).toBe(false);
		expect(canDeposit(version(true, null))).toBe(false);
		expect(canDeposit(version(false, 'unregistered'))).toBe(false);
	});
});
