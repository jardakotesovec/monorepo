import * as vue from 'vue';
import * as vueRouter from 'vue-router';
import * as pinia from 'pinia';
import * as useAnnouncer from '@/composables/useAnnouncer.js';
import * as useApp from '@/composables/useApp.js';
import * as useConfirmedRequest from '@/composables/useConfirmedRequest.js';
import * as useDataChanged from '@/composables/useDataChanged.js';
import * as useDataChangedProvider from '@/composables/useDataChangedProvider.js';
import * as useDate from '@/composables/useDate.js';
import * as useDirection from '@/composables/useDirection.js';
import * as useEditorFields from '@/composables/useEditorFields.js';
import * as useExtender from '@/composables/useExtender.js';
import * as useFetch from '@/composables/useFetch.js';
import * as useFetchPaginated from '@/composables/useFetchPaginated.js';
import * as useForm from '@/composables/useForm.js';
import * as useFormChanged from '@/composables/useFormChanged.js';
import * as useFormModal from '@/composables/useFormModal.js';
import * as useLeaveGuard from '@/composables/useLeaveGuard.js';
import * as useLocalize from '@/composables/useLocalize.js';
import * as useModal from '@/composables/useModal.js';
import * as useNotify from '@/composables/useNotify.js';
import * as useOrdering from '@/composables/useOrdering.js';
import * as useQueryParams from '@/composables/useQueryParams.js';
import * as useRouteTab from '@/composables/useRouteTab.js';
import * as useSavedOrdering from '@/composables/useSavedOrdering.js';
import * as useSorting from '@/composables/useSorting.js';
import * as useSubmission from '@/composables/useSubmission.js';
import * as useSubmissionParts from '@/composables/useSubmissionParts.js';
import * as useUrl from '@/composables/useUrl.js';
import * as useField from '@/components/Form/useField.js';
import * as useSession from '@/stores/sessionStore.js';
import * as defineComponentStore from '@/utils/defineComponentStore.js';
import * as html from '@/utils/html.js';
import PkpActionPanel from '@/components/ActionPanel/ActionPanel.vue';
import PkpBadge from '@/components/Badge/Badge.vue';
import PkpButton from '@/components/Button/Button.vue';
import PkpButtonRow from '@/components/ButtonRow/ButtonRow.vue';
import PkpDoughnutChart from '@/components/Chart/DoughnutChart.vue';
import PkpLineChart from '@/components/Chart/LineChart.vue';
import PkpComposer from '@/components/Composer/Composer.vue';
import PkpDateRange from '@/components/DateRange/DateRange.vue';
import PkpDropdown from '@/components/Dropdown/Dropdown.vue';
import PkpDropdownActions from '@/components/DropdownActions/DropdownActions.vue';
import PkpFile from '@/components/File/File.vue';
import PkpFileUploadProgress from '@/components/FileUploadProgress/FileUploadProgress.vue';
import PkpFileUploader from '@/components/FileUploader/FileUploader.vue';
import PkpFilter from '@/components/Filter/Filter.vue';
import PkpFilterSlider from '@/components/Filter/FilterSlider.vue';
import PkpFilterSliderMultirange from '@/components/Filter/FilterSliderMultirange.vue';
import PkpBuiltForm from '@/components/Form/BuiltForm.vue';
import PkpFieldFrame from '@/components/Form/FieldFrame.vue';
import PkpFieldProgress from '@/components/Form/FieldProgress.vue';
import PkpForm from '@/components/Form/Form.vue';
import PkpFieldAutosuggestPreset from '@/components/Form/fields/FieldAutosuggestPreset.vue';
import PkpFieldBaseAutosuggest from '@/components/Form/fields/FieldBaseAutosuggest.vue';
import PkpFieldColor from '@/components/Form/fields/FieldColor.vue';
import PkpFieldControlledVocab from '@/components/Form/fields/FieldControlledVocab.vue';
import PkpFieldDate from '@/components/Form/fields/FieldDate.vue';
import PkpFieldHtml from '@/components/Form/fields/FieldHtml.vue';
import PkpFieldMultiSelect from '@/components/Form/fields/FieldMultiSelect.vue';
import PkpFieldOptions from '@/components/Form/fields/FieldOptions.vue';
import PkpFieldPreparedContent from '@/components/Form/fields/FieldPreparedContent.vue';
import PkpFieldRadioInput from '@/components/Form/fields/FieldRadioInput.vue';
import PkpFieldRichText from '@/components/Form/fields/FieldRichText.vue';
import PkpFieldRichTextarea from '@/components/Form/fields/FieldRichTextarea.vue';
import PkpFieldSelect from '@/components/Form/fields/FieldSelect.vue';
import PkpFieldSelectIssues from '@/components/Form/fields/FieldSelectIssues.vue';
import PkpFieldSelectSubmissions from '@/components/Form/fields/FieldSelectSubmissions.vue';
import PkpFieldSelectUsers from '@/components/Form/fields/FieldSelectUsers.vue';
import PkpFieldSlider from '@/components/Form/fields/FieldSlider.vue';
import PkpFieldText from '@/components/Form/fields/FieldText.vue';
import PkpFieldTextarea from '@/components/Form/fields/FieldTextarea.vue';
import PkpFieldUpload from '@/components/Form/fields/FieldUpload.vue';
import PkpFieldUploadImage from '@/components/Form/fields/FieldUploadImage.vue';
import PkpFormModal from '@/components/FormModal/FormModal.vue';
import PkpHeader from '@/components/Header/Header.vue';
import PkpIcon from '@/components/Icon/Icon.vue';
import PkpInitialsAvatar from '@/components/InitialsAvatar/InitialsAvatar.vue';
import PkpItemTable from '@/components/ItemTable/ItemTable.vue';
import PkpList from '@/components/List/List.vue';
import PkpListItem from '@/components/List/ListItem.vue';
import PkpListPanel from '@/components/ListPanel/ListPanel.vue';
import PkpDialogBody from '@/components/Modal/DialogBody.vue';
import PkpSideModalBody from '@/components/Modal/SideModalBody.vue';
import PkpSideModalLayout2Columns from '@/components/Modal/SideModalLayout2Columns.vue';
import PkpSideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import PkpMultiSelect from '@/components/MultiSelect/MultiSelect.vue';
import PkpMultilingualProgress from '@/components/MultilingualProgress/MultilingualProgress.vue';
import PkpNotification from '@/components/Notification/Notification.vue';
import PkpOrderer from '@/components/Orderer/Orderer.vue';
import PkpPagination from '@/components/Pagination/Pagination.vue';
import PkpPanel from '@/components/Panel/Panel.vue';
import PkpPanelSection from '@/components/Panel/PanelSection.vue';
import PkpProgressBar from '@/components/ProgressBar/ProgressBar.vue';
import PkpSearch from '@/components/Search/Search.vue';
import PkpSpinner from '@/components/Spinner/Spinner.vue';
import PkpStep from '@/components/Steps/Step.vue';
import PkpSteps from '@/components/Steps/Steps.vue';
import PkpTable from '@/components/Table/Table.vue';
import PkpTableBody from '@/components/Table/TableBody.vue';
import PkpTableCell from '@/components/Table/TableCell.vue';
import PkpTableCellOrder from '@/components/Table/TableCellOrder.vue';
import PkpTableCellSelect from '@/components/Table/TableCellSelect.vue';
import PkpTableColumn from '@/components/Table/TableColumn.vue';
import PkpTableHeader from '@/components/Table/TableHeader.vue';
import PkpTablePagination from '@/components/Table/TablePagination.vue';
import PkpTableRow from '@/components/Table/TableRow.vue';
import PkpTab from '@/components/Tabs/Tab.vue';
import PkpTabs from '@/components/Tabs/Tabs.vue';
import PkpTooltip from '@/components/Tooltip/Tooltip.vue';

/**
 * `pkp.modules`: what the scripts of plugins can use without bringing it
 * themselves, e.g. `const {useFetch} = pkp.modules.useFetch;`.
 *
 * Names in here and in `components` are promises to the authors of plugins. Do
 * not rename or remove them without a note in docs/refactor/plugins.md.
 */
export const modules = {
	pinia,
	vue,
	vueRouter,
	defineComponentStore,
	html,
	useAnnouncer,
	useApp,
	useConfirmedRequest,
	useDataChanged,
	useDataChangedProvider,
	useDate,
	useDirection,
	useEditorFields,
	useExtender,
	useFetch,
	useFetchPaginated,
	useField,
	useForm,
	useFormChanged,
	useFormModal,
	useLeaveGuard,
	useLocalize,
	useModal,
	useNotify,
	useOrdering,
	useQueryParams,
	useRouteTab,
	useSavedOrdering,
	useSession,
	useSorting,
	useSubmission,
	useSubmissionParts,
	useUrl,
};

/** Known in the templates of plugins without an import. */
export const components = {
	PkpActionPanel,
	PkpBadge,
	PkpBuiltForm,
	PkpButton,
	PkpButtonRow,
	PkpComposer,
	PkpDateRange,
	PkpDialogBody,
	PkpDoughnutChart,
	PkpDropdown,
	PkpDropdownActions,
	PkpFieldAutosuggestPreset,
	PkpFieldBaseAutosuggest,
	PkpFieldColor,
	PkpFieldControlledVocab,
	PkpFieldDate,
	PkpFieldFrame,
	PkpFieldHtml,
	PkpFieldMultiSelect,
	PkpFieldOptions,
	PkpFieldPreparedContent,
	PkpFieldProgress,
	PkpFieldRadioInput,
	PkpFieldRichText,
	PkpFieldRichTextarea,
	PkpFieldSelect,
	PkpFieldSelectIssues,
	PkpFieldSelectSubmissions,
	PkpFieldSelectUsers,
	PkpFieldSlider,
	PkpFieldText,
	PkpFieldTextarea,
	PkpFieldUpload,
	PkpFieldUploadImage,
	PkpFile,
	PkpFileUploadProgress,
	PkpFileUploader,
	PkpFilter,
	PkpFilterSlider,
	PkpFilterSliderMultirange,
	PkpForm,
	PkpFormModal,
	PkpHeader,
	PkpIcon,
	PkpInitialsAvatar,
	PkpItemTable,
	PkpLineChart,
	PkpList,
	PkpListItem,
	PkpListPanel,
	PkpMultiSelect,
	PkpMultilingualProgress,
	PkpNotification,
	PkpOrderer,
	PkpPagination,
	PkpPanel,
	PkpPanelSection,
	PkpProgressBar,
	PkpSearch,
	PkpSideModalBody,
	PkpSideModalLayout2Columns,
	PkpSideModalLayoutBasic,
	PkpSpinner,
	PkpStep,
	PkpSteps,
	PkpTab,
	PkpTable,
	PkpTableBody,
	PkpTableCell,
	PkpTableCellOrder,
	PkpTableCellSelect,
	PkpTableColumn,
	PkpTableHeader,
	PkpTablePagination,
	PkpTableRow,
	PkpTabs,
	PkpTooltip,
};
