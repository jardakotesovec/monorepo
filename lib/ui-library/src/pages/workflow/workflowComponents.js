import AuthorResponseManager from '@/managers/AuthorResponseManager/AuthorResponseManager.vue';
import AuthorResponseRequestManager from '@/managers/AuthorResponseManager/AuthorResponseRequestManager.vue';
import CitationManager from '@/managers/CitationManager/CitationManager.vue';
import ContributorManager from '@/managers/ContributorManager/ContributorManager.vue';
import DataCitationManager from '@/managers/DataCitationManager/DataCitationManager.vue';
import DiscussionManager from '@/managers/DiscussionManager/DiscussionManager.vue';
import FunderManager from '@/managers/FunderManager/FunderManager.vue';
import MediaFileManager from '@/managers/MediaFileManager/MediaFileManager.vue';
import FileManager from '@/managers/FileManager/FileManager.vue';
import ParticipantManager from '@/managers/ParticipantManager/ParticipantManager.vue';
import ReleasedReviewManager from '@/managers/ReleasedReviewManager/ReleasedReviewManager.vue';
import ReviewerManager from '@/managers/ReviewerManager/ReviewerManager.vue';
import ReviewerSuggestionManager from '@/managers/ReviewerSuggestionManager/ReviewerSuggestionManager.vue';
import WorkflowActionButton from './components/WorkflowActionButton.vue';
import WorkflowBanner from './components/WorkflowBanner.vue';
import WorkflowDecisionButton from './components/WorkflowDecisionButton.vue';
import WorkflowLanguage from './components/WorkflowLanguage.vue';
import WorkflowLetters from './components/WorkflowLetters.vue';
import WorkflowMessage from './components/WorkflowMessage.vue';
import WorkflowRecommendations from './components/WorkflowRecommendations.vue';
import WorkflowRecommendOnly from './components/WorkflowRecommendOnly.vue';
import WorkflowStatus from './components/WorkflowStatus.vue';
import WorkflowVersionStatus from './components/WorkflowVersionStatus.vue';
import {
	PublicationDataAvailability,
	PublicationFundingStatement,
	PublicationIssue,
	PublicationLicense,
	PublicationMetadata,
	PublicationTitleAbstract,
} from './publication/publicationForm.js';
import PublicationFee from './publication/PublicationFee.vue';

/**
 * The boxes of the workflow page by the names useWorkflowConfig.js uses.
 * Applications have theirs in `app.workflowComponents`, and plugins register them with
 * `pkp.registry.registerComponent()`.
 *
 * Those of the stages get `submission`, `stage` and `reviewRound`, those of the
 * publication `submission` and `publication`: as the API gives them.
 */
export const workflowComponents = {
	WorkflowActionButton,
	WorkflowBanner,
	WorkflowDecisionButton,
	WorkflowLanguage,
	WorkflowLetters,
	WorkflowMessage,
	WorkflowRecommendations,
	WorkflowRecommendOnly,
	WorkflowStatus,
	WorkflowVersionStatus,

	// Header
	PublicationFee,

	// Stages. FileManager also gets `namespace`.
	FileManager,
	DiscussionManager,
	ParticipantManager,
	ReviewerSuggestionManager,
	ReviewerManager,
	ReleasedReviewManager,
	AuthorResponseManager,
	AuthorResponseRequestManager,

	// Publication
	PublicationTitleAbstract,
	ContributorManager,
	PublicationMetadata,
	CitationManager,
	DataCitationManager,
	PublicationDataAvailability,
	FunderManager,
	PublicationFundingStatement,
	MediaFileManager,
	PublicationLicense,
	PublicationIssue,
};
