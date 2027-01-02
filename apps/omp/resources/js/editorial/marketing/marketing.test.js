import {expect, it, vi} from 'vitest';
import {useForm} from '@/composables/useForm';
import {addMarketingItems, addMarketingMenu} from './marketingPages.js';
import {buildRepresentativeForm} from './representativeForm.js';

vi.mock('@/utils/i18n', () => ({t: (key) => key}));
vi.mock('@/utils/sendForm.js', () => ({sendForm: vi.fn()}));
vi.mock('@/utils/loadData.js', () => ({loadData: vi.fn()}));
vi.mock('@/composables/useApp', () => ({
	useApp: () => ({
		getCurrentLocale: () => 'en',
		getPrimaryLocale: () => 'en',
		getSupportedFormLocales: () => ({}),
	}),
}));
vi.mock('@/composables/useLocalize', () => ({
	useLocalize: () => ({t: (key) => key}),
}));

it('is a group of the menu for editors only', () => {
	const items = [{key: 'workflow'}, {key: 'publication'}];

	expect(addMarketingMenu(items, {isEditorial: false})).toBe(items);
	expect(
		addMarketingMenu(items, {isEditorial: true}).map(({key}) => key),
	).toEqual(['workflow', 'marketing', 'publication']);
});

it('shows what its entries say, and leaves other pages alone', () => {
	const submission = {id: 1};
	const [, {items}] = addMarketingMenu([{}], {isEditorial: true});
	const shown = items.map(({state}) =>
		addMarketingItems([], {submission, selection: state}),
	);

	expect(shown).toEqual([
		[{component: 'AudienceForm', props: {submission}}],
		[{component: 'RepresentativeManager', props: {submission}}],
	]);
	const others = [{component: 'WorkflowStatus'}];
	expect(
		addMarketingItems(others, {submission, selection: {page: 'workflow'}}),
	).toBe(others);
});

it('offers the roles of the chosen type', () => {
	const toList = (code) => [{code, name: code, isDiscontinued: false}];
	const form = useForm();
	buildRepresentativeForm(form, {
		codes: {
			agentRoles: toList('08'),
			supplierRoles: toList('01'),
			representativeIdTypes: toList('06'),
		},
	});
	expect(form.getField('role').options[0].value).toBe('01');

	form.setValue('role', '01');
	form.setValue('isSupplier', false);
	form.form.value.onSet('representative', {});
	expect(form.getField('role').options[0].value).toBe('08');
	expect(form.getValue('role')).toBe('');

	// Each type keeps what was chosen for it.
	form.setValue('isSupplier', true);
	form.form.value.onSet('representative', {});
	expect(form.getValue('role')).toBe('01');
});
