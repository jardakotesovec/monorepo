import {useUrl} from '@/composables/useUrl';
import {initPublicationForm} from '@/pages/workflow/publication/publicationForms.js';
import {addRelationFields} from './relationFields.js';

/** Authors change it also when the version is online, and nothing else of it. */
export function buildRelationForm(form, {submission, publication}) {
	const {update} = submission.can;
	const version = {...publication, can: {...publication.can, update}};
	initPublicationForm(form, 'relation', version, {
		action: useUrl(
			`submissions/${submission.id}/publications/${publication.id}/relation`,
		).apiUrl.value,
		method: 'PUT',
	});
	form.addGroup('default');
	addRelationFields(form, {submission, publication});
}
