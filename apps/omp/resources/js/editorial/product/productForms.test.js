import {expect, it, vi} from 'vitest';
import {useForm} from '@/composables/useForm';
import {buildProductForm} from './productForm.js';
import {productPartForms} from './productPartForms.js';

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

/** Every list has the same codes, which is enough here. */
const codes = new Proxy(
	{},
	{
		get: () =>
			['01', '06', '15', 'CA', 'mm', 'gr'].map((code) => ({
				code,
				name: code,
				isDiscontinued: false,
			})),
	},
);

function build(fill, args) {
	const form = useForm();
	fill(form, {codes, ...args});
	return form;
}

const namesOf = (form) => form.form.value.fields.map(({name}) => name);
const valuesOf = (form, name) =>
	form.getField(name).options.map(({value}) => value);

it('asks about a format only what fits its kind', () => {
	const fieldsOf = (format) =>
		namesOf(build(buildProductForm, {format, product: {sizeOfFiles: 1.5}}));

	const printed = fieldsOf({isPhysical: true});
	expect(printed).toContain('weightUnitCode');
	expect(printed).not.toContain('fileSize');
	const digital = fieldsOf({isPhysical: false, remoteUrl: null});
	expect(digital).toContain('fileSize');
	expect(digital).not.toContain('height');
	expect(fieldsOf({isPhysical: false, remoteUrl: 'https://a.example'})).toEqual(
		[
			'productCompositionCode',
			'productFormDetailCode',
			'productAvailabilityCode',
			'imprint',
		],
	);
});

it('offers lengths for the size and weights for the weight', () => {
	const form = build(buildProductForm, {
		format: {isPhysical: true},
		product: {},
	});

	expect(valuesOf(form, 'heightUnitCode')).toEqual(['mm']);
	expect(valuesOf(form, 'weightUnitCode')).toEqual(['gr']);
	expect(form.getValue('returnableIndicatorCode')).toBe('Y');
});

it('does not bring back a code that somebody emptied', () => {
	const form = build(buildProductForm, {
		format: {isPhysical: true},
		product: {productCompositionCode: '00', returnableIndicatorCode: null},
	});

	expect(form.getValue('returnableIndicatorCode')).toBeNull();
});

it('offers each type of code once, and no DOI where the format has one', () => {
	const entries = [{id: 1, code: '15', value: '978'}];
	const typesOf = (formatDoi, entry) =>
		valuesOf(
			build(productPartForms.identificationCodes, {
				entries,
				entry,
				publication: {requirements: {formatDoi}},
			}),
			'code',
		);

	expect(typesOf(false)).not.toContain('15');
	expect(typesOf(false)).toContain('06');
	expect(typesOf(false, entries[0])).toContain('15');
	expect(typesOf(true)).not.toContain('06');
});

it('starts a market with the currency of the one before, or of the press', () => {
	const currencyWith = (entries) =>
		build(productPartForms.markets, {
			entries,
			publication: {requirements: {currency: 'EUR'}},
			representatives: [],
		}).getValue('currencyCode');

	expect(currencyWith([])).toBe('EUR');
	expect(currencyWith([{id: 1, currencyCode: 'USD'}])).toBe('USD');
});

it('offers the representatives of a book as what they are', () => {
	const form = build(productPartForms.markets, {
		entries: [],
		publication: {requirements: {}},
		representatives: [
			{id: 1, name: 'Agents of Vancouver', isSupplier: false},
			{id: 2, name: 'Moss Trade', isSupplier: true},
		],
	});

	expect(valuesOf(form, 'agentId')).toEqual([null, 1]);
	expect(valuesOf(form, 'supplierId')).toEqual([null, 2]);
});

it('knows the chosen countries when an entry is edited', () => {
	const form = build(productPartForms.salesRights, {
		entries: [],
		entry: {id: 1, type: '01', countriesIncluded: ['CA'], isRestOfWorld: true},
	});

	expect(form.getField('countriesIncluded').selected).toEqual([
		{value: 'CA', label: 'CA (CA)'},
	]);
	expect(form.getValue('isRestOfWorld')).toBe(true);
});
