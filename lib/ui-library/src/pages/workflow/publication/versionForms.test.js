import {createPinia, setActivePinia} from 'pinia';
import {expect, test, vi} from 'vitest';
import {defineApp} from '@/app/app.js';
import {useForm} from '@/composables/useForm';
import {buildLanguageForm, buildPublishingForm} from './versionForms.js';

vi.mock('@/utils/i18n', async (importOriginal) => ({
	...(await importOriginal()),
	t: (key) => key,
}));
const sendForm = vi.hoisted(() => vi.fn());
vi.mock('@/utils/sendForm.js', () => ({sendForm}));

test('an application that asks for nothing more can publish', async () => {
	setActivePinia(createPinia());
	vi.stubGlobal('pkp', {
		context: {primaryLocale: 'en', supportedFormLocales: {en: 'English'}},
	});
	const form = useForm();
	const publication = {
		id: 7,
		languages: ['en'],
		locale: 'en',
		versionStage: null,
		can: {number: true},
	};

	// The server tells nothing about issues or identifiers.
	await buildPublishingForm(form, {
		submission: {id: 4, publications: [publication]},
		publication,
		publishing: {versions: []},
	});
	const names = form.form.value.fields.map(({name}) => name);
	expect(names).toContain('versionStage');
	expect(names).not.toContain('issueAssignment');

	await form.form.value.customSubmit({
		versionStage: 'versionOfRecord',
		significance: 'major',
	});
	expect(sendForm).toHaveBeenCalledWith(
		'submissions/4/publications/7',
		'PATCH',
		{version: {versionStage: 'versionOfRecord', isMinor: false}},
	);
});

test('an application asks where the version appears', async () => {
	defineApp({
		addPublishingFields: async (form, publication, options) =>
			form.addFieldText('shelf', {value: publication.shelf, ...options}),
		toPublishingRequest: ({shelf}, {shelves}) => ({shelf: shelves[shelf]}),
	});
	const form = useForm();
	const publication = {
		id: 7,
		languages: ['en'],
		locale: 'en',
		shelf: 1,
		can: {},
	};

	await buildPublishingForm(form, {
		submission: {id: 4, publications: [publication]},
		publication,
		publishing: {versions: [], shelves: {1: 'moss'}},
	});
	expect(form.getField('shelf')).toMatchObject({value: 1, isRequired: true});

	await form.form.value.customSubmit({shelf: 1});
	expect(sendForm).toHaveBeenLastCalledWith(
		'submissions/4/publications/7',
		'PATCH',
		{shelf: 'moss'},
	);
});

test.each([true, false])(
	'another language asks for the abstract only when it is required: %s',
	(isRequired) => {
		setActivePinia(createPinia());
		const form = useForm();
		buildLanguageForm(form, {
			submission: {id: 4, locale: 'en'},
			publication: {
				id: 7,
				languages: ['en'],
				locale: 'en',
				title: {en: 'Moss'},
				abstract: {en: 'Green'},
				requirements: {abstract: isRequired, metadata: {}},
			},
			locales: ['en', 'fr_CA'],
		});

		const names = form.form.value.fields.map(({name}) => name);
		expect(names.includes('abstract')).toBe(isRequired);
		expect(form.form.value.primaryLocale).toBe('en');

		form.setValue('locale', 'fr_CA');
		form.form.value.onSet('submissionLanguage', {});
		expect(form.form.value.primaryLocale).toBe('fr_CA');
	},
);
