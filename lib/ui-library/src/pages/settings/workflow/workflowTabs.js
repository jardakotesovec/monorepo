import {t} from '@/utils/i18n';
import ContributorRoleManager from '@/managers/ContributorRoleManager/ContributorRoleManager.vue';
import GenreManager from '@/managers/GenreManager/GenreManager.vue';
import LibraryFileManager from '@/managers/LibraryFileManager/LibraryFileManager.vue';
import ReviewerRecommendationManager from '@/managers/ReviewerRecommendationManager/ReviewerRecommendationManager.vue';
import ReviewFormManager from '@/managers/ReviewFormManager/ReviewFormManager.vue';
import TaskTemplateManager from '@/managers/TaskTemplateManager/TaskTemplateManager.vue';
import {formTab} from '../settingsFormTab.js';
import {getSettingsTabs} from '../settingsTabs.js';
import {addEmailFields} from './emailForm.js';
import {
	addReviewerGuidanceFields,
	addReviewSetupFields,
} from './reviewForms.js';
import {
	addDisableSubmissionsFields,
	addMetadataFields,
	addSubmissionGuidanceFields,
} from './submissionForms.js';

const tabs = {
	submission: () => ({
		id: 'submission',
		label: t('manager.publication.submissionStage'),
		tabs: [
			formTab('disableSubmissions', t('manager.setup.disableSubmissions'), {
				group: 'submission',
				addFields: addDisableSubmissionsFields,
			}),
			formTab('instructions', t('manager.setup.workflow.guidance'), {
				group: 'submission',
				addFields: addSubmissionGuidanceFields,
			}),
			formTab('metadata', t('submission.informationCenter.metadata'), {
				group: 'metadata',
				addFields: addMetadataFields,
			}),
			{
				id: 'components',
				label: t('grid.genres.title.short'),
				component: GenreManager,
			},
			{
				id: 'contributorRoles',
				label: t('manager.contributorRoles.title'),
				component: ContributorRoleManager,
			},
		],
	}),
	review: () => ({
		id: 'review',
		label: t('manager.publication.reviewStage'),
		tabs: [
			formTab('reviewSetup', t('navigation.setup'), {
				group: 'review',
				addFields: addReviewSetupFields,
			}),
			formTab('reviewerGuidance', t('manager.publication.reviewerGuidance'), {
				group: 'review',
				addFields: addReviewerGuidanceFields,
			}),
			{
				id: 'reviewForms',
				label: t('manager.reviewForms'),
				component: ReviewFormManager,
			},
			{
				id: 'reviewerRecommendations',
				label: t('manager.reviewerRecommendations'),
				component: ReviewerRecommendationManager,
			},
		],
	}),
	library: () => ({
		id: 'library',
		label: t('manager.publication.library'),
		component: LibraryFileManager,
	}),
	emails: () =>
		formTab('emails', t('manager.publication.emails'), {
			group: 'emails',
			addFields: addEmailFields,
		}),
	taskTemplates: () => ({
		id: 'taskTemplates',
		label: t('manager.template.tasksAndDiscussions'),
		component: TaskTemplateManager,
	}),
};

export const getWorkflowTabs = () => getSettingsTabs('workflow', tabs);
