import {beforeEach, expect, test, vi} from 'vitest';
import {useFileManagerActions} from './useFileManagerActions.js';

const openSideModal = vi.fn();

vi.mock('@/composables/useModal', () => ({
	useModal: () => ({openSideModal, openDialog: vi.fn()}),
}));
vi.mock('@/composables/useLocalize', () => ({
	useLocalize: () => ({
		t: (key) => key,
		tk: (key) => key,
		localize: ({en}) => en,
	}),
}));
vi.mock('@/managers/ActivityManager/ActivityLogModal.vue', () => ({
	default: {},
}));
vi.mock('./FileEditModal.vue', () => ({default: {}}));
vi.mock('./FileSelectModal.vue', () => ({default: {}}));
vi.mock('./FileUploadModal.vue', () => ({default: {}}));

beforeEach(() => openSideModal.mockClear());

test('the notes of a file have its name, or that of what it belongs to, and not that of the list', () => {
	const {fileSeeNotes} = useFileManagerActions();
	const file = {id: 1, name: {en: 'article.pdf'}};
	const submission = {id: 2};

	fileSeeNotes({submission, file, title: 'Upload Submission File'});
	fileSeeNotes({submission, file, name: 'PDF'});

	expect(openSideModal.mock.calls.map(([, {title}]) => title)).toEqual([
		'informationCenter.informationCenter: article.pdf',
		'informationCenter.informationCenter: PDF',
	]);
});
