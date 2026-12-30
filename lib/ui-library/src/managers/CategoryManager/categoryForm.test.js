import {createPinia, setActivePinia} from 'pinia';
import {beforeEach, expect, test, vi} from 'vitest';
import {app, defineApp} from '@/app/app.js';
import {useForm} from '@/composables/useForm';
import {buildCategoryForm} from './categoryForm.js';

vi.mock('@/utils/i18n', async (importOriginal) => ({
	...(await importOriginal()),
	t: (key, params) => [key, ...Object.values(params ?? {})].join(' '),
}));

beforeEach(() => {
	setActivePinia(createPinia());
	vi.stubGlobal('pkp', {
		context: {
			apiBaseUrl: 'https://example.org/moss/api/',
			pageBaseUrl: 'https://example.org/moss/',
			primaryLocale: 'en',
			supportedFormLocales: {en: 'English'},
		},
	});
});

const descriptionOfPath = (category) => {
	const form = useForm();
	buildCategoryForm(form, {category, categories: [], assignableEditors: []});

	return form.form.value.fields.find(({name}) => name === 'path').description;
};

test('the form shows the address that readers will see, which is another one in each application', () => {
	expect(descriptionOfPath()).toContain('/moss/catalog/category/path');

	const {categoryPath} = app;
	defineApp({categoryPath: 'preprints/category'});
	expect(descriptionOfPath()).toContain('/moss/preprints/category/path');
	defineApp({categoryPath});
});
