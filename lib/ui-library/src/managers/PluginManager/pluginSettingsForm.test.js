import {beforeEach, expect, test, vi} from 'vitest';
import {useForm} from '@/composables/useForm';
import {buildPluginSettingsForm} from './pluginSettingsForm.js';

beforeEach(() =>
	vi.stubGlobal('pkp', {
		context: {
			apiBaseUrl: '/api/',
			pageBaseUrl: '/',
			supportedFormLocales: {en: 'English'},
		},
	}),
);

test('"None" is only offered where no choice means something', () => {
	const options = 'abcdef'
		.split('')
		.map((value) => ({value, label: value.toUpperCase()}));
	const field = {type: 'string', label: '', options};
	const form = useForm();
	buildPluginSettingsForm(form, {
		plugin: {name: 'citation-styles'},
		fields: [
			{...field, name: 'style', hasDefault: true},
			{...field, name: 'colour', hasDefault: false},
		],
		values: {style: 'a', colour: null},
	});

	expect(form.getField('style').options).toHaveLength(6);
	expect(form.getField('colour').options[0].value).toBe('');
	expect(form.getField('colour').options).toHaveLength(7);
});
