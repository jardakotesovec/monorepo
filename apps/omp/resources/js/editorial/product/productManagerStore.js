import {computed, ref} from 'vue';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {loadData} from '@/utils/loadData.js';
import {loadCodeLists} from '../onix/codeLists.js';
import {buildProductForm, ProductCodes} from './productForm.js';
import {productPartForms} from './productPartForms.js';
import {useProductManagerConfig} from './useProductManagerConfig.js';

/** The lists that the parts of a product need */
const PartCodes = [
	'identificationCodeTypes',
	'dateRoles',
	'dateFormats',
	'salesRightsTypes',
	'countries',
	'regions',
	'currencies',
	'priceTypes',
	'taxRates',
	'taxTypes',
];

/** What the book trade has to know about a publication format, for ONIX */
export const useProductManagerStore = defineComponentStore(
	'productManager',
	({submission, publication, format}) => {
		const {t} = useLocalize();
		const {notify} = useNotify();
		const {openForm} = useFormModal();
		const {confirmRequest} = useConfirmedRequest();
		const extender = useExtender();
		const fns = extender.addFns(useProductManagerConfig());

		const path = `submissions/${submission.id}/publications/${publication.id}/publicationFormats/${format.id}/product`;
		const {data, fetch: refresh} = useFetch(useUrl(path).apiUrl);
		const product = computed(() => data.value?.data ?? null);

		const codes = ref(null);
		const representatives = ref(null);

		async function load() {
			[codes.value, representatives.value] = await Promise.all([
				loadCodeLists([...new Set([...ProductCodes, ...PartCodes])]),
				loadData(`submissions/${submission.id}/representatives`),
				refresh(),
			]);
		}
		load();

		const args = computed(() => ({
			codes: codes.value,
			representatives: representatives.value ?? [],
		}));

		function openPartForm({name, addLabel, editLabel}, entry) {
			openForm({
				id: 'productPart',
				title: entry ? editLabel : addLabel,
				context: {submission, publication, format, part: name, entry},
				build: (form) =>
					productPartForms[name](form, {
						...args.value,
						path: `${path}/${name}`,
						publication,
						entries: product.value[name],
						entry,
					}),
				onSaved: refresh,
			});
		}

		return {
			product,
			isReady: computed(() => !!(product.value && codes.value)),
			parts: computed(() => fns.getParts(args.value)),
			extender,
			getItemActions: (part) => (entry) => fns.getItemActions({part, entry}),
			buildForm: (form) =>
				buildProductForm(form, {
					path,
					format,
					product: product.value,
					codes: codes.value,
				}),
			productSaved: () => notify(t('common.changesSaved'), 'success'),
			entryAdd: ({part}) => openPartForm(part),
			entryEdit: ({part, entry}) => openPartForm(part, entry),
			entryDelete: ({part, entry}) =>
				confirmRequest({
					title: part.deleteLabel,
					message: t('common.confirmDelete'),
					path: `${path}/${part.name}/${entry.id}`,
					onDone: () => {
						notify(t('common.changesSaved'), 'success');
						return refresh();
					},
				}),
		};
	},
);
