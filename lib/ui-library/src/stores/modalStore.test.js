import {describe, test, expect, beforeEach, vi} from 'vitest';
import {setActivePinia, createPinia} from 'pinia';

import {useModalStore} from './modalStore';

describe('modalStore data changes', () => {
	let modalStore;

	beforeEach(() => {
		setActivePinia(createPinia());
		modalStore = useModalStore();
	});

	function openModal() {
		const onClose = vi.fn();
		modalStore.openSideModal('TestModal', {}, {onClose});

		return {onClose};
	}

	function getModalId(level) {
		return modalStore.sideModals[level - 1].id;
	}

	test.each([
		[401, 'Sign in again'],
		[419, 'Sign in again'],
		[403, 'No'],
	])('an error %i of the API opens a dialog with "%s"', (status, message) => {
		vi.stubGlobal('pkp', {
			localeKeys: {'account.sessionEnded': 'Sign in again'},
		});
		modalStore.openDialogNetworkError({status, data: {detail: 'No'}});
		vi.unstubAllGlobals();

		expect(modalStore.dialog.props.message).toBe(message);
	});

	test('closing without changes says so', async () => {
		const {onClose} = openModal();

		await modalStore.closeSideModalById(getModalId(1));

		expect(onClose).toHaveBeenCalledWith({dataChanged: false});
	});

	test('a change in a nested modal is a change in its parent', async () => {
		const {onClose: onParentClose} = openModal();
		openModal();

		modalStore.markModalDataChanged(2);
		await modalStore.closeSideModalById(getModalId(2));
		await modalStore.closeSideModalById(getModalId(1));

		expect(onParentClose).toHaveBeenCalledWith({dataChanged: true});
	});

	test('a modal is closed with those over it, and their changes are its own', async () => {
		const {onClose} = openModal();
		openModal();
		modalStore.markModalDataChanged(2);

		await modalStore.closeSideModalById(getModalId(1));

		expect(onClose).toHaveBeenCalledWith({dataChanged: true});
		expect(modalStore.dialogLevel).toBe(0);
	});

	test('a modal takes the place of the one that is closing', async () => {
		openModal();
		await modalStore.closeSideModalById(getModalId(1));
		openModal();

		expect(modalStore.sideModals).toHaveLength(1);
		expect(modalStore.dialogLevel).toBe(1);
	});

	test('a slow reload does not keep the closed modal around', async () => {
		let finishReload;
		const onClose = vi.fn(
			() => new Promise((resolve) => (finishReload = resolve)),
		);
		modalStore.openSideModal('TestModal', {}, {onClose});
		modalStore.markModalDataChanged(1);

		const closing = modalStore.closeSideModalById(getModalId(1));
		await new Promise((resolve) => setTimeout(resolve, 500));

		expect(modalStore.sideModals).toEqual([]);

		finishReload();
		await closing;
	});
});

describe('modalStore dialog', () => {
	let modalStore;

	beforeEach(() => {
		setActivePinia(createPinia());
		modalStore = useModalStore();
	});

	test('each opened dialog gets its own id', () => {
		modalStore.openDialog({title: 'first'});
		const firstDialogId = modalStore.dialog.id;

		modalStore.openDialog({title: 'second'});

		expect(firstDialogId).not.toBe(null);
		expect(modalStore.dialog.id).not.toBe(firstDialogId);
	});

	test('a dialog closes itself while it is the opened one', () => {
		modalStore.openDialog({title: 'confirmation'});

		modalStore.closeDialog(modalStore.dialog.id);

		expect(modalStore.dialog).toBe(null);
	});

	test('a replaced dialog does not close the dialog that replaced it', () => {
		// A confirmation starts a request, the failed request opens an error
		// dialog, and then the confirmation closes itself.
		modalStore.openDialog({title: 'confirmation'});
		const confirmationDialogId = modalStore.dialog.id;
		modalStore.openDialog({title: 'ajaxError'});

		modalStore.closeDialog(confirmationDialogId);

		expect(modalStore.dialog.props.title).toBe('ajaxError');
	});

	test('a closed dialog does not close a dialog opened later', () => {
		modalStore.openDialog({title: 'confirmation'});
		const confirmationDialogId = modalStore.dialog.id;
		modalStore.closeDialog();
		modalStore.openDialog({title: 'ajaxError'});

		modalStore.closeDialog(confirmationDialogId);

		expect(modalStore.dialog.props.title).toBe('ajaxError');
	});

	test('closeDialog without an id closes the opened dialog, whichever it is', () => {
		modalStore.openDialog({title: 'confirmation'});
		modalStore.openDialog({title: 'ajaxError'});

		modalStore.closeDialog();

		expect(modalStore.dialog).toBe(null);
	});
});
