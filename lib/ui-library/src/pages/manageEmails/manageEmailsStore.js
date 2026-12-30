import {computed, ref} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {escapeHtml} from '@/utils/html';
import {loadAll} from '@/utils/loadData';
import {toPreparedContent} from '@/utils/preparedContent';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {useProgressStore} from '@/stores/progressStore';
import EmailTemplatesModal from './EmailTemplatesModal.vue';
import {filterEmails} from './filterEmails.js';
import {buildEmailTemplateForm} from './emailTemplateForm.js';
import {useManageEmailsConfig} from './useManageEmailsConfig.js';

/** The emails that the application sends, and their texts */
export const useManageEmailsStore = defineComponentStore('manageEmails', () => {
	const {t, localize} = useLocalize();
	const {openSideModal} = useModal();
	const {openForm} = useFormModal();
	const {notify} = useNotify();
	const {confirmRequest} = useConfirmedRequest();
	const progress = useProgressStore();
	const extender = useExtender();
	const fns = extender.addFns(useManageEmailsConfig());

	const {
		data,
		isLoading,
		fetch: fetchEmails,
	} = useFetch(useUrl('emails').apiUrl);
	fetchEmails();

	const {data: userGroups, fetch: fetchUserGroups} = useFetch(
		useUrl('userGroups').apiUrl,
	);
	const optionsLoaded = fetchUserGroups();

	/** The emails that the context has a text of its own for */
	const customisedKeys = ref([]);
	async function fetchCustomised() {
		const customised = await loadAll('emailTemplates', {isCustomized: 1});
		customisedKeys.value = (customised ?? []).map(({key}) => key);
	}
	fetchCustomised();

	/** Search and filters */
	const searchPhrase = ref('');
	const activeFilters = ref({});
	const emails = computed(() => data.value?.data ?? []);
	const filters = computed(() => fns.getFilters({emails: emails.value}));
	const shownEmails = computed(() =>
		filterEmails(emails.value, {
			searchPhrase: searchPhrase.value,
			filters: activeFilters.value,
		})
			.map((email) => ({
				...email,
				id: email.key,
				isCustomized: customisedKeys.value.includes(email.key),
			}))
			.sort((a, b) => a.name.localeCompare(b.name)),
	);

	function setSearchPhrase(phrase) {
		searchPhrase.value = phrase;
	}

	function isFilterActive(param, value) {
		return activeFilters.value[param]?.includes(value) ?? false;
	}

	function toggleFilter(param, value) {
		const active = activeFilters.value[param] ?? [];

		activeFilters.value = {
			...activeFilters.value,
			[param]: active.includes(value)
				? active.filter((item) => item !== value)
				: [...active, value],
		};
	}

	/** The templates of the open email */
	const templatesQuery = ref({});
	const {data: templatesData, fetch: fetchTemplates} = useFetch(
		useUrl('emailTemplates').apiUrl,
		{query: templatesQuery},
	);
	const templates = computed(() =>
		(templatesData.value?.data ?? []).map((template) => ({
			...template,
			id: template.key,
		})),
	);

	function reload() {
		return Promise.all([fetchTemplates(), fetchCustomised()]);
	}

	function changed() {
		notify(t('common.changesSaved'), 'success');
		return reload();
	}

	/** An email with one text only is edited right away. */
	async function emailEdit(email) {
		templatesQuery.value = {email: email.key, perPage: 100};
		progress.startFullScreenSpinner();
		await Promise.all([fetchTemplates(), optionsLoaded]);
		progress.stopFullScreenSpinner();

		if (email.allowsAdditionalTemplates) {
			openSideModal(EmailTemplatesModal, {email});
		} else if (templates.value.length) {
			templateEdit(templates.value[0], email);
		}
	}

	function openTemplateForm(title, email, template) {
		openForm({
			id: 'emailTemplate',
			title,
			build: (form) =>
				buildEmailTemplateForm(form, {
					email,
					template,
					userGroups: userGroups.value?.data ?? [],
					preparedContent: toPreparedContent(email.variables),
				}),
			onSaved: reload,
		});
	}

	function templateAdd(email) {
		openTemplateForm(t('manager.emails.addEmail'), email);
	}

	function templateEdit(template, email) {
		openTemplateForm(t('manager.mailables.editTemplate'), email, template);
	}

	function emailReset({key, name}, onDone = fetchCustomised) {
		confirmRequest({
			title: t('manager.mailables.resetTemplate'),
			message: t('manager.mailables.resetTemplate.confirm', {
				template: escapeHtml(name),
			}),
			path: `emailTemplates/${key}`,
			confirmLabel: t('manager.mailables.resetTemplate'),
			onDone: () => {
				notify(t('common.changesSaved'), 'success');
				return onDone();
			},
		});
	}

	/** The context may have given the text another name. */
	function templateReset(template, email) {
		emailReset(email, reload);
	}

	function templateDelete({key, name}) {
		confirmRequest({
			title: t('manager.mailables.removeTemplate'),
			message: t('manager.mailables.removeTemplate.confirm', {
				template: escapeHtml(localize(name)),
			}),
			path: `emailTemplates/${key}`,
			confirmLabel: t('manager.mailables.removeTemplate'),
			onDone: changed,
		});
	}

	function templatesResetAll() {
		confirmRequest({
			title: t('manager.emails.resetAll'),
			message: t('manager.emails.resetAll.message'),
			path: 'emailTemplates/reset',
			method: 'POST',
			body: {deleteAdditional: true},
			confirmLabel: t('manager.emails.resetAll'),
			onDone: () => {
				notify(t('common.changesSaved'), 'success');
				return fetchCustomised();
			},
		});
	}

	return {
		isLoading,
		shownEmails,
		searchPhrase,
		setSearchPhrase,
		filters,
		isFilterActive,
		toggleFilter,
		getEmailActions: (email) => fns.getEmailActions(email),
		emailEdit,
		emailReset: (email) => emailReset(email),
		templates,
		getTemplateActions: (template) => fns.getTemplateActions(template),
		templateAdd,
		templateEdit,
		templateReset,
		templateDelete,
		templatesResetAll,
		extender,
	};
});
