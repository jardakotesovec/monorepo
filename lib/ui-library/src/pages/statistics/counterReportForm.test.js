import {expect, test, vi} from 'vitest';
import {buildCounterReportForm} from './counterReportForm.js';

vi.mock('@/utils/i18n', () => ({t: (key) => key}));

/** The names of the fields for a report with these attributes */
function getFields(attributes) {
	const names = [];
	const addField = (name) => names.push(name);

	buildCounterReportForm(
		{
			initEmptyForm: vi.fn(),
			addPage: vi.fn(),
			addGroup: vi.fn(),
			addFieldSelect: addField,
			addFieldOptions: addField,
			addFieldText: addField,
			addFieldCheckbox: addField,
		},
		{
			report: {name: 'ir', filters: {}, attributes},
			available: {
				startDate: '2026-01-01',
				endDate: '2026-03-31',
				institutions: [],
			},
			submitDownload: vi.fn(),
		},
	);
	return names;
}

test('offers the details of the parent only where there is one', () => {
	expect(getFields({include_parent_details: ['False', 'True']})).toContain(
		'include_parent_details',
	);
	expect(getFields({include_parent_details: ['False']})).not.toContain(
		'include_parent_details',
	);
});
