import {t} from '@/utils/i18n';
import {getMonths, toCounterQuery} from './counterReports.js';

/**
 * The form for the options of a COUNTER report
 *
 * @param {Object} form - From useForm()
 * @param {Object} options
 * @param {Object} options.report - One of `reports` from the API, `statistics/counter`
 * @param {Object} options.available - All of the answer: days and institutions
 * @param {Function} options.submitDownload - From useDownload()
 */
export function buildCounterReportForm(
	form,
	{report, available, submitDownload},
) {
	const {
		initEmptyForm,
		addPage,
		addGroup,
		addFieldSelect,
		addFieldOptions,
		addFieldText,
		addFieldCheckbox,
	} = form;
	const {filters, attributes} = report;
	const months = getMonths(available.startDate, available.endDate).map(
		(month) => ({value: month, label: month}),
	);
	const toOptions = (values) => values.map((value) => ({value, label: value}));

	initEmptyForm('counterReport', {
		customSubmit: (values) =>
			values.begin_date > values.end_date
				? {
						validationError: {
							errors: {end_date: [t('stats.dateRange.invalidDateRange')]},
						},
					}
				: submitDownload(`sushi/reports/${report.name}`, {
						query: toCounterQuery(values),
						accept: 'text/tab-separated-values',
					}),
	});
	addPage('default', {submitButton: {label: t('common.download')}});
	addGroup('default');

	addFieldSelect('begin_date', {
		label: t('manager.statistics.counterR5Report.settings.startDate'),
		options: months,
		isRequired: true,
		value: months[Math.min(months.length, 12) - 1].value,
	});
	addFieldSelect('end_date', {
		label: t('manager.statistics.counterR5Report.settings.endDate'),
		options: months,
		isRequired: true,
		value: months[0].value,
	});
	addFieldSelect('customer_id', {
		label: t('manager.statistics.reports.counter.institution'),
		options: [
			{value: 0, label: t('manager.statistics.reports.counter.everybody')},
			...available.institutions.map(({id, name}) => ({value: id, label: name})),
		],
		isRequired: true,
		value: 0,
	});

	if (filters.metric_type) {
		addFieldOptions('metric_type', 'checkbox', {
			label: t('manager.statistics.counterR5Report.settings.metricType'),
			options: toOptions(filters.metric_type),
			isRequired: true,
			value: filters.metric_type,
		});
	}
	if (attributes.attributes_to_show) {
		addFieldOptions('attributes_to_show', 'checkbox', {
			label: t('manager.statistics.counterR5Report.settings.attributesToShow'),
			options: toOptions(attributes.attributes_to_show),
			value: [],
		});
	}
	if ('yop' in filters) {
		addFieldText('yop', {
			label: t('manager.statistics.counterR5Report.settings.yop'),
			description: t(
				'manager.statistics.counterR5Report.settings.date.yop.description',
			),
			value: '',
		});
	}
	if ('item_id' in filters && report.name === 'ir') {
		addFieldText('item_id', {
			label: t('manager.statistics.counterR5Report.settings.itemId'),
			size: 'small',
			value: '',
		});
	}
	// Where an item belongs to nothing else, "False" is the only value.
	if (attributes.include_parent_details?.includes('True')) {
		addFieldCheckbox('include_parent_details', {
			label: t(
				'manager.statistics.counterR5Report.settings.includeParentDetails',
			),
			value: false,
		});
	}
	if (attributes.granularity) {
		addFieldCheckbox('exclude_monthly_details', {
			label: t(
				'manager.statistics.counterR5Report.settings.excludeMonthlyDetails',
			),
			value: false,
		});
	}
}
