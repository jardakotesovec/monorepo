import {createPinia, setActivePinia} from 'pinia';
import {afterEach, beforeEach, describe, expect, test, vi} from 'vitest';
import {useForm} from '@/composables/useForm';
import {useSessionStore} from '@/stores/sessionStore';
import {
	getPossibleOptions,
	getPossibleStages,
	toUserGroupRequest,
	useRoleLevels,
} from './roleLevels.js';
import {useUserGroupForm} from './useUserGroupForm.js';

describe('roleLevels', () => {
	test('stages of a permission level', () => {
		expect(getPossibleStages('reviewer')).toEqual(['review']);
		expect(getPossibleStages('reader')).toEqual([]);
		expect(getPossibleStages('assistant')).toHaveLength(4);
	});

	test('nobody registers as an editor', () => {
		expect(getPossibleOptions('sectionEditor').permitSelfRegistration).toBe(
			false,
		);
		expect(getPossibleOptions('author').permitSelfRegistration).toBe(true);
	});

	test('what was ticked for another level is not sent', () => {
		const values = {
			name: {en: 'Reviewer'},
			recommendOnly: true,
			permitSettings: true,
			permitSelfRegistration: true,
			permitMetadataEdit: true,
			isOnMasthead: true,
			stages: ['submission', 'review'],
		};
		expect(toUserGroupRequest(values, 'reviewer')).toEqual({
			...values,
			recommendOnly: false,
			permitSettings: false,
			stages: ['review'],
		});
	});

	test('managers always edit metadata', () => {
		expect(
			toUserGroupRequest({permitMetadataEdit: false}, 'manager')
				.permitMetadataEdit,
		).toBe(true);
	});
});

describe('on a server without reviews', () => {
	beforeEach(() =>
		vi.stubGlobal('pkp', {
			context: {
				apiBaseUrl: '/api/',
				pageBaseUrl: '/',
				supportedFormLocales: {en: 'English'},
			},
			site: {
				stages: [{stage: 'production', label: 'Production', isReview: false}],
			},
		}),
	);
	afterEach(() => vi.unstubAllGlobals());

	test('nobody chooses the level of reviewers, but a role that has it is shown with its name', () => {
		const {getLevels, getLevelName} = useRoleLevels();

		expect(getLevels().map(({role}) => role)).not.toContain('reviewer');
		expect(getLevelName('reviewer')).not.toBe('reviewer');
	});

	test('the only stage has to be ticked', () => {
		setActivePinia(createPinia());
		useSessionStore().user = {context: {features: {}}};
		const form = useForm();
		useUserGroupForm().buildUserGroupForm(form, null);

		expect(form.getField('stages').options).toHaveLength(1);
		expect(form.getField('stages').showWhen[1]).toEqual([
			'manager',
			'sectionEditor',
			'assistant',
			'author',
		]);
	});
});
