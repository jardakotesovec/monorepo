import Form from './Form.vue';
import FormBase from './mocks/form-base';
import FormMultilingual from './mocks/form-multilingual';
import FormGroups from './mocks/form-groups';
import FormUser from './mocks/form-user';
import FormDisplay from './mocks/form-display';
import FormConditionalDisplay from './mocks/form-conditional-display';
import {useForm} from '@/composables/useForm';
import {useLocalize} from '@/composables/useLocalize';

export default {
	title: 'Forms/Form',
	component: Form,
};

export const Base = {
	render: (args) => ({
		components: {PkpForm: Form},
		setup() {
			const {form, set} = useForm(FormBase);
			return {args, form, set};
		},
		template: `
			<PkpForm v-bind="form" @set="set" />
		`,
	}),

	args: {},
};

export const Multilingual = {
	render: (args) => ({
		components: {PkpForm: Form},
		setup() {
			const {form, set} = useForm(FormMultilingual);
			return {args, form, set};
		},
		template: `
			<PkpForm v-bind="form" @set="set" />
		`,
	}),

	args: {},
};

export const WithGroups = {
	render: (args) => ({
		components: {PkpForm: Form},
		setup() {
			const {form, set} = useForm(FormGroups);
			return {args, form, set};
		},
		template: `
			<PkpForm v-bind="form" @set="set" />
		`,
	}),

	args: {},
};

export const WithPagination = {
	render: (args) => ({
		components: {PkpForm: Form},
		setup() {
			const {form, set} = useForm(FormUser);
			return {args, form, set};
		},
		template: `
			<PkpForm v-bind="form" @set="set" />
		`,
	}),

	args: {},
};

export const ConditionalDisplay = {
	render: (args) => ({
		components: {PkpForm: Form},
		setup() {
			const {form, set} = useForm(FormConditionalDisplay);
			return {args, form, set};
		},
		template: `
			<PkpForm v-bind="form" @set="set" />
		`,
	}),

	args: {},
};

export const WithErrors = {
	render: (args) => ({
		components: {PkpForm: Form},
		setup() {
			const {form, set} = useForm({
				...FormUser,
				errors: {
					email: ['Please provide a valid email address'],
					affiliation: {
						en: ['You must enter your affiliation in English.'],
						fr_CA: ['You must enter your affiliation in French.'],
						ar: ['You must enter your affiliation in Arabic.'],
					},
					'user-locales': ['You must select at least two options.'],
					bio: {
						fr_CA: [
							'Please provide a bio statement to accompany your publication.',
						],
					},
					country: ['Please select your country.'],
					'mailing-address': [
						'You must enter a mailing address where you can receive post.',
					],
				},
			});
			return {args, form, set};
		},
		template: `
			<PkpForm v-bind="form" @set="set" />
		`,
	}),

	args: {},
};

export const ClientSideConfigured = {
	render: (args) => ({
		components: {PkpForm: Form},
		setup() {
			const {t} = useLocalize();
			const {form, initEmptyForm, addFieldSelect, addPage, addGroup, set} =
				useForm();
			initEmptyForm('versions', {});
			addPage('default', {
				submitButton: {label: t('common.confirm')},
				cancelButton: {label: t('common.cancel')},
			});
			addGroup('default');
			addFieldSelect('versionStage', {
				label: 'Publication Stage',
				size: 'large',
				description: 'interesting description',
				options: [
					{label: "Author's Original (AO)", value: 'AO'},
					{label: 'Published Manuscript Under Review (PMUR)', value: 'PMUR'},
					{label: 'Version of Record (VoR)', value: 'VoR'},
				],
			});

			return {args, set, form};
		},
		template: `
			<PkpForm v-bind="form" @set="set" />
		`,
	}),

	args: {},
};

export const DisplayOnly = {
	render: (args) => ({
		components: {PkpForm: Form},
		setup() {
			const {setValues, set} = useForm(args.form);
			setValues({
				givenName: 'Jarda',
				familyName: 'Kotesovec',
				affiliation: 'PKP',
				country: 'AI',
			});
			return {args, set};
		},
		template: `
			<PkpForm v-bind="args.form" :display-only="true" @set="set" />
		`,
	}),

	args: FormDisplay,
};

export const MultilingualDisplayOnly = {
	render: (args) => ({
		components: {PkpForm: Form},
		setup() {
			const {setValues, set} = useForm(args.form);
			setValues({
				givenName: {en: 'Jarda', fr_CA: 'Jardous'},
				familyName: {en: 'Kotesovec', fr_CA: ''},
				affiliation: {en: 'PKP', fr_CA: 'PKP fr'},
				country: 'AI',
			});

			const form = {
				...args.form,
				fields: args.form.fields.map((field) => ({
					...field,
					isMultilingual: true,
				})),
			};

			return {form, set};
		},
		template: `
			<PkpForm v-bind="form" :display-only="true" @set="set" />
		`,
	}),

	args: FormDisplay,
};
