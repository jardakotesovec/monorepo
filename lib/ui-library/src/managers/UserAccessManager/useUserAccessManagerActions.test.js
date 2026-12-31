import {expect, test, vi} from 'vitest';
import {useUserAccessManagerActions} from './useUserAccessManagerActions.js';

const confirmRequest = vi.fn();

vi.mock('@/composables/useConfirmedRequest', () => ({
	useConfirmedRequest: () => ({confirmRequest}),
}));
vi.mock('@/composables/useFormModal', () => ({
	useFormModal: () => ({openForm: vi.fn()}),
}));
vi.mock('@/composables/useLocalize', () => ({
	useLocalize: () => ({
		t: (key, params) => (params ? `${key} ${Object.values(params)}` : key),
		tk: (key) => key,
		localize: ({en}) => en,
	}),
}));
vi.mock('@/composables/useMessageFields', () => ({
	useMessageFields: () => ({}),
}));
vi.mock('@/composables/useModal', () => ({useModal: () => ({})}));
vi.mock('@/composables/useNotify', () => ({useNotify: () => ({})}));
vi.mock('./UserMergeModal.vue', () => ({default: {}}));
vi.mock('./userRoles.js', () => ({
	getPresentRoles: ({roles}) => roles,
}));
vi.mock('./useUserAccountForm.js', () => ({useUserAccountForm: () => ({})}));

test('the question before an account is enabled names its roles', () => {
	const roles = [{name: {en: 'Author'}}, {name: {en: 'R&D'}}];
	useUserAccessManagerActions(vi.fn()).enableUser({
		user: {id: 1, name: 'Ada', roles},
	});

	const {message} = confirmRequest.mock.calls[0][0];
	expect(message).toContain('user.disabledModal.description Author');
	expect(message).toContain('R&amp;D');
	expect(message).toContain('grid.user.enableReasonDescription');
});
