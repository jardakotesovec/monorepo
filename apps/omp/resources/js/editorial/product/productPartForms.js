import {t} from '@/utils/i18n';
import {sendForm} from '@/utils/sendForm.js';
import {toOptions} from '../onix/codeLists.js';

/** YYYYMMDD, and the day on which a book is published */
const FULL_DATE = '00';
const PUBLICATION_DATE = '01';

/** The code of a DOI, which is exported from the format itself while formats get one. */
const DOI = '06';

/**
 * The forms for one entry of each list of a product. All get:
 *
 * - `path`: of the list in the API
 * - `entry`: the one to edit, or undefined
 * - `entries`: all that are there
 * - `codes`: from loadCodeLists()
 * - `publication`, and `representatives` of the book
 */
export const productPartForms = {
	identificationCodes(form, args) {
		const {entry, codes, publication} = initPartForm(form, args);
		form.addGroup('default');
		const types = publication.requirements.formatDoi
			? codes.identificationCodeTypes.filter(
					({code}) => code !== DOI || code === entry?.code,
				)
			: codes.identificationCodeTypes;

		form.addFieldSelect('code', {
			label: t('grid.catalogEntry.identificationCodeType'),
			options: toOptions(getUnused(types, 'code', args)),
			size: 'large',
			isRequired: true,
			value: entry?.code ?? '',
		});
		form.addFieldText('value', {
			label: t('grid.catalogEntry.identificationCodeValue'),
			isRequired: true,
			value: entry?.value ?? '',
		});
	},

	publicationDates(form, args) {
		const {entry, codes} = initPartForm(form, args);
		form.addGroup('default');
		const roles = getUnused(codes.dateRoles, 'role', args);
		const isFree = roles.some(({code}) => code === PUBLICATION_DATE);

		addDateFields(form, codes, {
			roles,
			names: {role: 'role', format: 'dateFormat', date: 'date'},
			entry: entry ?? {
				role: isFree ? PUBLICATION_DATE : '',
				dateFormat: FULL_DATE,
			},
		});
	},

	salesRights(form, args) {
		const {entry, codes} = initPartForm(form, args);
		form.addGroup('default');

		form.addFieldSelect('type', {
			label: t('grid.catalogEntry.salesRightsType'),
			options: toOptions(getUnused(codes.salesRightsTypes, 'type', args)),
			size: 'large',
			isRequired: true,
			value: entry?.type ?? '',
		});
		form.addFieldOptions('isRestOfWorld', 'checkbox', {
			label: t('grid.catalogEntry.salesRightsROW'),
			options: [
				{value: true, label: t('grid.catalogEntry.salesRightsROW.tip')},
			],
			value: entry?.isRestOfWorld ?? false,
		});
		addTerritoryFields(form, codes, entry);
	},

	markets(form, args) {
		const {entry, entries, codes, publication, representatives} = initPartForm(
			form,
			args,
		);
		// Prices in several countries are mostly of the same kind.
		const last = entries.at(-1);
		const present = entry ?? {
			marketDateRole: PUBLICATION_DATE,
			marketDateFormat: FULL_DATE,
			currencyCode: last?.currencyCode ?? publication.requirements.currency,
			priceTypeCode: last?.priceTypeCode,
			taxRateCode: last?.taxRateCode,
			taxTypeCode: last?.taxTypeCode,
		};

		addTerritoryFields(form, codes, entry);
		form.addGroup('date');
		addDateFields(form, codes, {
			roles: codes.dateRoles,
			names: {
				role: 'marketDateRole',
				format: 'marketDateFormat',
				date: 'marketDate',
			},
			entry: present,
			groupId: 'date',
		});
		addPriceFields(form, codes, present);
		addRepresentativeFields(form, representatives, present);
	},
};

function initPartForm(form, args) {
	const {path, entry} = args;
	form.initEmptyForm('productPart', {
		customSubmit: (values) =>
			entry
				? sendForm(`${path}/${entry.id}`, 'PATCH', values)
				: sendForm(path, 'POST', values),
	});
	form.addPage('default', {submitButton: {label: t('common.save')}});

	return args;
}

/** A format has each kind of code, date and right at most once. */
function getUnused(list, name, {entry, entries}) {
	const used = entries
		.filter(({id}) => id !== entry?.id)
		.map((other) => other[name]);

	return list.filter(({code}) => !used.includes(code));
}

function addDateFields(
	form,
	codes,
	{roles, names, entry, groupId = 'default'},
) {
	form.addFieldSelect(names.role, {
		groupId,
		label: t('grid.catalogEntry.dateRole'),
		options: toOptions(roles),
		size: 'large',
		isRequired: true,
		value: entry[names.role] ?? '',
	});
	form.addFieldSelect(names.format, {
		groupId,
		label: t('grid.catalogEntry.dateFormat'),
		options: toOptions(codes.dateFormats, {getLabel: ({name}) => name}),
		isRequired: true,
		value: entry[names.format] ?? '',
	});
	form.addFieldText(names.date, {
		groupId,
		label: t('grid.catalogEntry.dateValue'),
		isRequired: true,
		value: entry[names.date] ?? '',
	});
}

/** The countries and regions in which something holds, and those of them in which it does not */
function addTerritoryFields(form, codes, entry) {
	const territory = {groupId: 'territory'};
	form.addGroup('territory', {
		label: t('grid.catalogEntry.marketTerritory'),
	});
	const add = (name, area, isIncluded, list) => {
		const options = toOptions(list);
		const value = entry?.[name] ?? [];
		form.addField(name, {
			...territory,
			component: 'field-autosuggest-preset',
			label: `${t('semicolon', {label: area})}${
				isIncluded
					? t('grid.catalogEntry.included')
					: t('grid.catalogEntry.excluded')
			}`,
			options,
			value,
			selected: options.filter((option) => value.includes(option.value)),
			selectedLabel: t('common.selectedPrefix'),
		});
	};
	const countries = t('grid.catalogEntry.countries');
	const regions = t('grid.catalogEntry.regions');
	add('countriesIncluded', countries, true, codes.countries);
	add('regionsIncluded', regions, true, codes.regions);
	add('countriesExcluded', countries, false, codes.countries);
	add('regionsExcluded', regions, false, codes.regions);
}

function addPriceFields(form, codes, present) {
	const price = {groupId: 'price'};
	form.addGroup('price');

	form.addFieldText('price', {
		...price,
		label: t('monograph.publicationFormat.price'),
		size: 'small',
		isRequired: true,
		value: present.price ?? '',
	});
	form.addFieldSelect('currencyCode', {
		...price,
		label: t('manager.paymentMethod.currency'),
		options: toOptions(codes.currencies),
		isRequired: true,
		value: present.currencyCode ?? '',
	});
	const addCode = (name, label, list) =>
		form.addFieldSelect(name, {
			...price,
			label,
			options: toOptions(list, {isOptional: true}),
			size: 'large',
			value: present[name] ?? null,
		});
	addCode(
		'priceTypeCode',
		t('monograph.publicationFormat.priceType'),
		codes.priceTypes,
	);
	addCode(
		'taxRateCode',
		t('monograph.publicationFormat.taxRate'),
		codes.taxRates,
	);
	addCode(
		'taxTypeCode',
		t('monograph.publicationFormat.taxType'),
		codes.taxTypes,
	);
	form.addFieldText('discount', {
		...price,
		label: t('monograph.publicationFormat.discountAmount'),
		size: 'small',
		value: present.discount ?? '',
	});
}

function addRepresentativeFields(form, representatives, present) {
	const groupId = 'representatives';
	form.addGroup(groupId, {
		label: t('grid.catalogEntry.representatives'),
		description: t('grid.catalogEntry.agentTip'),
	});
	const add = (name, label, isSupplier) =>
		form.addFieldSelect(name, {
			groupId,
			label,
			options: [
				{value: null, label: t('common.none')},
				...representatives
					.filter((one) => one.isSupplier === isSupplier)
					.map(({id, name}) => ({value: id, label: name})),
			],
			size: 'large',
			value: present[name] ?? null,
		});
	add('agentId', t('grid.catalogEntry.agent'), false);
	add('supplierId', t('grid.catalogEntry.supplier'), true);
}
