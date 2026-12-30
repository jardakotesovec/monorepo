import {expect, it, vi} from 'vitest';
import {useForm} from '@/composables/useForm';
import {buildPublicationFormatForm} from './publicationFormatForms.js';

vi.mock('@/utils/i18n', () => ({t: (key) => key}));
vi.mock('@/utils/languages', () => ({toFormLocales: (codes) => codes}));
vi.mock('@/utils/sendForm.js', () => ({sendForm: vi.fn()}));
vi.mock('@/composables/useApp', () => ({
	useApp: () => ({getCurrentLocale: () => 'en', getPrimaryLocale: () => 'en'}),
}));
vi.mock('@/composables/useLocalize', () => ({
	useLocalize: () => ({t: (key) => key}),
}));
vi.mock('@/utils/loadData.js', () => ({
	loadData: async () => ({
		productForms: ['AA', 'BC', 'DA', 'ED'].map((code) => ({
			code,
			name: code,
			isDiscontinued: false,
		})),
	}),
}));

async function buildForm({formatPublisherId = false, format} = {}) {
	const form = useForm();
	await buildPublicationFormatForm(form, {
		publication: {
			locale: 'en',
			languages: ['en'],
			requirements: {formatPublisherId},
		},
		format,
	});
	return form;
}

function choose(form, name, value) {
	const fields = form.form.value.fields.map((field) =>
		field.name === name ? {...field, value} : field,
	);
	form.form.value.onSet('publicationFormat', {fields});
}

it('asks for the publisher ID only where the press uses them', async () => {
	expect((await buildForm()).getField('publisherId')).toBeUndefined();
	const publisherIdOf = async (format) =>
		(await buildForm({formatPublisherId: true, format})).getValue(
			'publisherId',
		);
	expect(await publisherIdOf()).toBe('');
	expect(await publisherIdOf({publisherId: 'moss'})).toBe('moss');
});

it('knows what a printed format is usually called, until somebody chooses', async () => {
	const form = await buildForm();
	expect(form.getValue('entryKey')).toBe('DA');
	choose(form, 'kind', 'physical');
	expect(form.getValue('entryKey')).toBe('BC');
	choose(form, 'entryKey', 'AA');
	choose(form, 'kind', 'digital');
	expect(form.getValue('entryKey')).toBe('AA');
});

it('offers what a press mostly has, and what the format is already', async () => {
	const codesOf = async (format) =>
		(await buildForm({format}))
			.getField('entryKey')
			.options.map(({value}) => value);
	expect(await codesOf()).toEqual(['AA', 'BC', 'DA']);
	expect(await codesOf({entryKey: 'ED'})).toContain('ED');
});
