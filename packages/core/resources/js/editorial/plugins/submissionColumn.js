import {h, ref, watch} from 'vue';
import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';

/** A column of the list of submissions, with what the API of the plugin says about all that are shown, in one request */
export function makeSubmissionColumn({name, component, path}) {
	const rows = ref([]);

	const cell = ({item}) =>
		h(component, {
			item,
			rows: rows.value.filter(({submissionId}) => submissionId === item.id),
		});
	cell.props = ['item'];

	function follow(store) {
		const submissionIds = ref([]);
		const {data, fetch} = useFetch(useUrl(path).apiUrl, {
			query: {submissionIds, perPage: 100},
		});
		watch(
			() => store.items,
			async (items) => {
				submissionIds.value = (items ?? []).map(({id}) => id);
				if (submissionIds.value.length) {
					await fetch();
					rows.value = data.value?.data ?? [];
				}
			},
			{immediate: true},
		);
	}

	return {column: {id: name, component: cell}, follow};
}
