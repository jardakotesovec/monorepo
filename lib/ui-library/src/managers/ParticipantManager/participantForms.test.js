import {beforeEach, expect, test, vi} from 'vitest';
import {useForm} from '@/composables/useForm';
import {buildEditForm} from './participantForms.js';

beforeEach(() =>
	vi.stubGlobal('pkp', {context: {supportedFormLocales: {en: 'English'}}}),
);

test('the name stands out, and is only text', () => {
	const form = useForm();
	buildEditForm(form, {
		participant: {
			name: 'Ada <i>Moss</i>',
			userGroup: {name: {en: 'Author'}},
			can: {},
		},
		action: '/',
	});

	expect(form.form.value.groups[0].description).toMatch(
		/^<strong>Ada &lt;i&gt;Moss&lt;\/i&gt;<\/strong> \(.*\)$/,
	);
});
