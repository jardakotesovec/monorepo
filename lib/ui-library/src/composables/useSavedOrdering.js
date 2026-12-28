import {reactive} from 'vue';
import {useFetch} from '@/composables/useFetch';
import {useOrdering} from '@/composables/useOrdering';

/**
 * The order of a list that the API stores as a list of ids: `PUT genres/order {"genreIds": [2, 1]}`
 *
 * For `ordering` of ItemTable
 *
 * @param {Object} options
 * @param {Ref<Array>} options.items
 * @param {string|Ref<string>} options.apiUrl - Of the order
 * @param {string} options.name - Of the list of ids
 * @param {Function} options.onSaved - Loads the list again, also after an error
 */
export function useSavedOrdering({items, apiUrl, name, onSaved}) {
	return reactive(
		useOrdering({
			items,
			onSave: async (ordered) => {
				const {fetch} = useFetch(apiUrl, {
					method: 'PUT',
					body: {[name]: ordered.map(({id}) => id)},
				});
				await fetch();
				await onSaved();
			},
		}),
	);
}
