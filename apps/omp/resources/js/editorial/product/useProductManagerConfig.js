import {useLocalize} from '@/composables/useLocalize';
import {nameOf} from '../onix/codeLists.js';

/** What plugins can change with useExtender(): the tables of a product, with their columns and actions. */
export function useProductManagerConfig() {
	const {t} = useLocalize();
	const separator = t('common.commaListSeparator');

	const column = (header, getText) => ({header, props: {getText}});

	/** "Included: CA, US, Excluded: CA-QC" */
	function getTerritory(entry) {
		return [
			[
				t('grid.catalogEntry.included'),
				[...entry.countriesIncluded, ...entry.regionsIncluded],
			],
			[
				t('grid.catalogEntry.excluded'),
				[...entry.countriesExcluded, ...entry.regionsExcluded],
			],
		]
			.filter(([, places]) => places.length)
			.map(
				([label, places]) => t('semicolon', {label}) + places.join(separator),
			)
			.join(separator);
	}

	/**
	 * The tables, by the names of the lists of the API
	 *
	 * @param {Object} args
	 * @param {Object} args.codes - The lists of ONIX, see codeLists.js, or null while they are loaded
	 * @param {Array} args.representatives - Those of the book
	 */
	function getParts({codes, representatives}) {
		if (!codes) {
			return [];
		}
		const getRepresentatives = ({agentId, supplierId}) =>
			representatives
				.filter(({id}) => [agentId, supplierId].includes(id))
				.map(({name}) => name)
				.join(separator);

		return [
			{
				name: 'identificationCodes',
				label: t('monograph.publicationFormat.productIdentifierType'),
				addLabel: t('grid.action.addCode'),
				editLabel: t('grid.action.editCode'),
				deleteLabel: t('grid.action.deleteCode'),
				columns: [
					column(
						t('grid.catalogEntry.identificationCodeValue'),
						({value}) => value,
					),
					column(t('grid.catalogEntry.identificationCodeType'), ({code}) =>
						nameOf(codes.identificationCodeTypes, code),
					),
				],
			},
			{
				name: 'salesRights',
				label: t('grid.catalogEntry.salesRights'),
				addLabel: t('grid.action.addRights'),
				editLabel: t('grid.action.editRights'),
				deleteLabel: t('grid.action.deleteRights'),
				columns: [
					column(t('grid.catalogEntry.salesRightsType'), ({type}) =>
						nameOf(codes.salesRightsTypes, type),
					),
					column(t('grid.catalogEntry.marketTerritory'), getTerritory),
					column(t('grid.catalogEntry.salesRightsROW'), ({isRestOfWorld}) =>
						isRestOfWorld ? t('common.yes') : t('common.no'),
					),
				],
			},
			{
				name: 'markets',
				label: t('grid.catalogEntry.markets'),
				addLabel: t('grid.action.addMarket'),
				editLabel: t('grid.action.editMarket'),
				deleteLabel: t('grid.action.deleteMarket'),
				columns: [
					column(t('grid.catalogEntry.marketTerritory'), getTerritory),
					column(t('grid.catalogEntry.representatives'), getRepresentatives),
					column(
						t('monograph.publicationFormat.price'),
						({price, currencyCode}) => `${price} ${currencyCode}`,
					),
				],
			},
			{
				name: 'publicationDates',
				label: t('grid.catalogEntry.publicationDates'),
				addLabel: t('grid.action.addDate'),
				editLabel: t('grid.action.editDate'),
				deleteLabel: t('grid.action.deleteDate'),
				columns: [
					column(t('grid.catalogEntry.dateRole'), ({role}) =>
						nameOf(codes.dateRoles, role),
					),
					column(t('grid.catalogEntry.dateValue'), ({date}) => date),
				],
			},
		];
	}

	function getItemActions() {
		return [
			{label: t('common.edit'), icon: 'Edit', name: 'entryEdit'},
			{
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'entryDelete',
				isWarnable: true,
			},
		];
	}

	return {getParts, getItemActions};
}
