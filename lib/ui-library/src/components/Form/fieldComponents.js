import FieldAuthorsDisplay from './display/FieldAuthorsDisplay.vue';
import FieldControlledVocabDisplay from './display/FieldControlledVocabDisplay.vue';
import FieldHtmlDisplay from './display/FieldHtmlDisplay.vue';
import FieldMultiSelectDisplay from './display/FieldMultiSelectDisplay.vue';
import FieldOptionsDisplay from './display/FieldOptionsDisplay.vue';
import FieldRichTextareaDisplay from './display/FieldRichTextareaDisplay.vue';
import FieldSelectDisplay from './display/FieldSelectDisplay.vue';
import FieldTextDisplay from './display/FieldTextDisplay.vue';
import FieldAffiliations from './fields/FieldAffiliations.vue';
import FieldAutosuggestPreset from './fields/FieldAutosuggestPreset.vue';
import FieldAuthors from './fields/FieldAuthors.vue';
import FieldCheckbox from './fields/FieldCheckbox.vue';
import FieldColor from './fields/FieldColor.vue';
import FieldControlledVocab from './fields/FieldControlledVocab.vue';
import FieldCreditRoles from './fields/FieldCreditRoles.vue';
import FieldDate from './fields/FieldDate.vue';
import FieldFunder from './fields/FieldFunder.vue';
import FieldFunderGrants from './fields/FieldFunderGrants.vue';
import FieldHtml from './fields/FieldHtml.vue';
import FieldMetadataSetting from './fields/FieldMetadataSetting.vue';
import FieldMultiSelect from './fields/FieldMultiSelect.vue';
import FieldOptions from './fields/FieldOptions.vue';
import FieldPreparedContent from './fields/FieldPreparedContent.vue';
import FieldRadioInput from './fields/FieldRadioInput.vue';
import FieldRichText from './fields/FieldRichText.vue';
import FieldRichTextarea from './fields/FieldRichTextarea.vue';
import FieldSelect from './fields/FieldSelect.vue';
import FieldSelectIssues from './fields/FieldSelectIssues.vue';
import FieldSelectSubmissions from './fields/FieldSelectSubmissions.vue';
import FieldSelectUsers from './fields/FieldSelectUsers.vue';
import FieldShowEnsuringLink from './fields/FieldShowEnsuringLink.vue';
import FieldSlider from './fields/FieldSlider.vue';
import FieldText from './fields/FieldText.vue';
import FieldTextarea from './fields/FieldTextarea.vue';
import FieldUpload from './fields/FieldUpload.vue';
import FieldUploadImage from './fields/FieldUploadImage.vue';

/** The fields of forms, by the name that a field has as its `component`. Plugins have others, with `pkp.registry.registerComponent()`. */
export const FIELDS = {
	'field-affiliations': FieldAffiliations,
	'field-autosuggest-preset': FieldAutosuggestPreset,
	'field-authors': FieldAuthors,
	'field-checkbox': FieldCheckbox,
	'field-color': FieldColor,
	'field-controlled-vocab': FieldControlledVocab,
	'field-credit-roles': FieldCreditRoles,
	'field-date': FieldDate,
	'field-funder': FieldFunder,
	'field-funder-grants': FieldFunderGrants,
	'field-html': FieldHtml,
	'field-metadata-setting': FieldMetadataSetting,
	'field-multi-select': FieldMultiSelect,
	'field-options': FieldOptions,
	'field-prepared-content': FieldPreparedContent,
	'field-radio-input': FieldRadioInput,
	'field-rich-text': FieldRichText,
	'field-rich-textarea': FieldRichTextarea,
	'field-select': FieldSelect,
	'field-select-issues': FieldSelectIssues,
	'field-select-submissions': FieldSelectSubmissions,
	'field-select-users': FieldSelectUsers,
	'field-show-ensuring-link': FieldShowEnsuringLink,
	'field-slider': FieldSlider,
	'field-text': FieldText,
	'field-textarea': FieldTextarea,
	'field-upload': FieldUpload,
	'field-upload-image': FieldUploadImage,
};

/** The same where a form is only for reading. All others are shown as text. */
export const DISPLAYS = {
	'field-authors': FieldAuthorsDisplay,
	'field-autosuggest-preset': FieldMultiSelectDisplay,
	'field-controlled-vocab': FieldControlledVocabDisplay,
	'field-html': FieldHtmlDisplay,
	'field-multi-select': FieldMultiSelectDisplay,
	'field-options': FieldOptionsDisplay,
	'field-rich-text': FieldRichTextareaDisplay,
	'field-rich-textarea': FieldRichTextareaDisplay,
	'field-select': FieldSelectDisplay,
	'field-text': FieldTextDisplay,
};
