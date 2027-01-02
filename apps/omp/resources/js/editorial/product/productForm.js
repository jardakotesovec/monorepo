import {t} from '@/utils/i18n';
import {sendForm} from '@/utils/sendForm.js';
import {toOptions} from '../onix/codeLists.js';

/** Codes that nearly every new format has */
const AVAILABLE = '20';
const RETURNABLE = 'Y';
const NO_PROTECTION = '00';
const MILLIMETRES = 'mm';
const GRAMS = 'gr';

const Lengths = ['mm', 'cm', 'in', 'px'];
const Weights = ['gr', 'kg', 'lb', 'oz'];

/** The lists that this form needs */
export const ProductCodes = [
	'productCompositions',
	'productFormDetails',
	'productAvailabilities',
	'returnIndicators',
	'technicalProtections',
	'countries',
	'measureUnits',
];

/** What the book trade has to know about a format, apart from the lists of the product */
export function buildProductForm(form, {path, format, product, codes}) {
	form.initEmptyForm('product', {
		customSubmit: (values) => sendForm(path, 'PATCH', values),
	});
	form.addPage('default', {submitButton: {label: t('common.save')}});
	form.addGroup('default');
	addCommonFields(form, {product, codes});

	if (format.isPhysical) {
		addPrintedFields(form, {product, codes});
	} else if (!format.remoteUrl) {
		addDigitalFields(form, {product, codes});
	}
}

function addCommonFields(form, {product, codes}) {
	form.addFieldSelect('productCompositionCode', {
		label: t('monograph.publicationFormat.productComposition'),
		options: toOptions(codes.productCompositions),
		size: 'large',
		isRequired: true,
		value: product.productCompositionCode ?? '',
	});
	form.addFieldSelect('productFormDetailCode', {
		label: t('monograph.publicationFormat.productFormDetailCode'),
		options: toOptions(codes.productFormDetails, {isOptional: true}),
		size: 'large',
		value: product.productFormDetailCode,
	});
	form.addFieldSelect('productAvailabilityCode', {
		label: t('monograph.publicationFormat.productAvailability'),
		options: toOptions(codes.productAvailabilities),
		size: 'large',
		isRequired: true,
		value: product.productAvailabilityCode ?? AVAILABLE,
	});
	form.addFieldText('imprint', {
		label: t('monograph.publicationFormat.imprint'),
		value: product.imprint ?? '',
	});
}

function addPrintedFields(form, {product, codes}) {
	const addNumber = (name, field) =>
		form.addFieldText(name, {
			size: 'small',
			value: product[name] ?? '',
			...field,
		});

	form.addGroup('pageCounts', {
		label: t('monograph.publicationFormat.pageCounts'),
	});
	addNumber('frontMatter', {
		groupId: 'pageCounts',
		label: t('monograph.publicationFormat.frontMatterCount'),
	});
	addNumber('backMatter', {
		groupId: 'pageCounts',
		label: t('monograph.publicationFormat.backMatterCount'),
	});

	const dimensions = {groupId: 'dimensions'};
	form.addGroup('dimensions', {
		label: t('monograph.publicationFormat.productDimensions'),
	});
	const addMeasure = (name, label, units, usual) => {
		addNumber(name, {...dimensions, label});
		form.addFieldSelect(`${name}UnitCode`, {
			...dimensions,
			label: t('monograph.publicationFormat.unitOf', {measure: label}),
			options: toOptions(
				codes.measureUnits.filter(({code}) => units.includes(code)),
			),
			value: product[`${name}UnitCode`] ?? usual,
		});
	};
	const addLength = (name, label) =>
		addMeasure(name, label, Lengths, MILLIMETRES);
	addLength('height', t('monograph.publicationFormat.productHeight'));
	addLength('width', t('monograph.publicationFormat.productWidth'));
	addLength('thickness', t('monograph.publicationFormat.productThickness'));
	addMeasure(
		'weight',
		t('monograph.publicationFormat.productWeight'),
		Weights,
		GRAMS,
	);

	const trade = {groupId: 'trade'};
	form.addGroup('trade');
	form.addFieldSelect('countryManufactureCode', {
		...trade,
		label: t('monograph.publicationFormat.countryOfManufacture'),
		options: toOptions(codes.countries, {isOptional: true}),
		size: 'large',
		value: product.countryManufactureCode,
	});
	form.addFieldSelect('returnableIndicatorCode', {
		...trade,
		label: t('monograph.publicationFormat.returnInformation'),
		options: toOptions(codes.returnIndicators, {isOptional: true}),
		size: 'large',
		// Before it was saved for the first time there is no composition either.
		value: product.productCompositionCode
			? product.returnableIndicatorCode
			: RETURNABLE,
	});
}

function addDigitalFields(form, {product, codes}) {
	const digital = {groupId: 'digital'};
	form.addGroup('digital', {
		label: t('monograph.publicationFormat.digitalInformation'),
	});
	form.addFieldText('fileSize', {
		...digital,
		label: t('monograph.publicationFormat.productFileSize'),
		description: t('monograph.publicationFormat.productFileSize.counted', {
			size: product.sizeOfFiles,
		}),
		size: 'small',
		value: product.fileSize ?? '',
	});
	form.addFieldSelect('technicalProtectionCode', {
		...digital,
		label: t('monograph.publicationFormat.technicalProtection'),
		options: toOptions(codes.technicalProtections, {
			isOptional: true,
			// The list has a code for files that are not protected, which is "None" too.
			emptyLabel: t('common.noneSelected'),
		}),
		size: 'large',
		value: product.productCompositionCode
			? product.technicalProtectionCode
			: NO_PROTECTION,
	});
}
