import {expect, it, vi} from 'vitest';
import {useForm} from '@/composables/useForm';
import {sendForm} from '@/utils/sendForm.js';
import {buildFileTermsForm, describeTerms} from './fileTermsForm.js';

vi.mock('@/utils/i18n', () => ({t: (key) => key}));
vi.mock('@/utils/sendForm.js', () => ({sendForm: vi.fn()}));
vi.mock('@/composables/useApp', () => ({
	useApp: () => ({
		getCurrentLocale: () => 'en',
		getPrimaryLocale: () => 'en',
		getSupportedFormLocales: () => ({en: 'English'}),
	}),
}));
vi.mock('@/composables/useLocalize', () => ({
	useLocalize: () => ({t: (key) => key}),
}));

function buildForm(terms, canSell = true) {
	const form = useForm();
	buildFileTermsForm(form, {path: 'terms', terms, canSell});
	return form;
}

it('says in the list what a file costs', () => {
	const sold = {salesType: 'directSales', price: '9.90'};
	expect(describeTerms({...sold, currency: 'EUR'})).toBe('9.90 EUR');
	expect(describeTerms({...sold, currency: null})).toBe('9.90');
	expect(describeTerms({salesType: 'openAccess', price: null})).toContain(
		'openAccess',
	);
	expect(describeTerms({salesType: 'notAvailable', price: null})).toContain(
		'notAvailable',
	);
});

it('sends the price with the kind of sale', () => {
	const form = buildForm({salesType: 'directSales', price: '9.90'});
	form.form.value.customSubmit({salesType: 'openAccess', price: ''});
	expect(sendForm).toHaveBeenCalledWith('terms', 'PUT', {
		salesType: 'openAccess',
		price: null,
	});
});

it('tells who sets a price that nobody can pay it yet', () => {
	const describe = (canSell) =>
		buildForm({salesType: 'openAccess', price: null}, canSell).getField('price')
			.description;
	expect(describe(true)).toBe('payment.directSales.numericOnly');
	expect(describe(false)).toBe('payment.directSales.notPossible');
});
