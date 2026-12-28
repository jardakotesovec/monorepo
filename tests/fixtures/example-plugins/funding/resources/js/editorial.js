import GrantsCell from './GrantsCell.vue';
import GrantsOfSubmission from './GrantsOfSubmission.vue';
import GrantsPage from './GrantsPage.vue';
import GrantsReview from './GrantsReview.vue';

const {registry, modules} = pkp;
const {t} = modules.useLocalize.useLocalize();

// The field of the plugin: in a tab of its own, and in its step of the wizard (FundingStep.php) with what authors read
// again before they submit.
registry.addPublicationFields({
	name: 'funderRole',
	label: 'plugins.funding.role',
	wizardStep: 'funding:grants',
	addFields: (form, {publication}) =>
		form.addFieldTextArea('funderRole', {
			label: t('plugins.funding.role'),
			description: t('plugins.funding.role.description'),
			isMultilingual: true,
			value: {...publication.funderRole},
		}),
});

// The same step also has the grants, with the component of the tab below.
registry.addWizardSection({
	step: 'funding:grants',
	name: 'grants',
	label: 'plugins.funding.grants',
	component: GrantsOfSubmission,
	reviewComponent: GrantsReview,
});

registry.addPublicationTab({
	tab: 'grants',
	label: 'plugins.funding.grants',
	component: GrantsOfSubmission,
});

registry.addPage({
	path: 'funding/grants',
	title: 'plugins.funding.grants',
	component: GrantsPage,
	requires: {permission: 'useEditorialTools'},
	menu: {label: 'plugins.funding.grants', parent: 'content'},
});

registry.addSubmissionColumn({
	name: 'grants',
	label: 'plugins.funding.grants',
	component: GrantsCell,
	path: 'plugins/funding/grants',
});
