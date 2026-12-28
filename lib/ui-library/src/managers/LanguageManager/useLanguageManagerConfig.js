import {useLocalize} from '@/composables/useLocalize';
import {languageLabel} from './languageLabel';

/** What plugins can change with useExtender(): the columns and actions of the tables. */
export function useLanguageManagerConfig() {
	const {t} = useLocalize();

	const nameColumn = {
		header: t('grid.columns.locale'),
		props: {getText: languageLabel},
	};

	const codeColumn = {
		header: t('grid.columns.locale.code'),
		props: {getText: ({locale}) => locale},
	};

	/** For what each language can be used, whatever the others are used for */
	const switchColumn = (header, property, action, isDisabled) => ({
		header,
		component: 'ItemTableCellSwitch',
		props: {
			isOn: (language) => language[property],
			isDisabled,
			getLabel: ({name}) => `${header}: ${name}`,
			action,
		},
	});

	/** For what there is one language */
	const choiceColumn = (header, property, action) => ({
		header,
		component: 'LanguageManagerCellChoice',
		props: {
			isOn: (language) => language[property],
			getLabel: ({name}) => `${header}: ${name}`,
			action,
		},
	});

	function getWebsiteColumns() {
		const isPrimary = ({isPrimary}) => isPrimary;

		return [
			nameColumn,
			codeColumn,
			choiceColumn(t('locale.primary'), 'isPrimary', 'languageSetPrimary'),
			switchColumn(
				t('manager.language.ui'),
				'isOnWebsite',
				'languageToggleWebsite',
				isPrimary,
			),
			switchColumn(
				t('manager.language.forms'),
				'isInForms',
				'languageToggleForms',
				isPrimary,
			),
		];
	}

	function getWebsiteActions({can}) {
		return [
			can.restore && {
				label: t('manager.language.reloadLocalizedDefaultSettings'),
				name: 'languageRestore',
			},
		].filter(Boolean);
	}

	function getSubmissionColumns() {
		const isDefault = ({isSubmissionDefault}) => isSubmissionDefault;

		return [
			nameColumn,
			codeColumn,
			choiceColumn(
				t('common.default'),
				'isSubmissionDefault',
				'languageSetSubmissionDefault',
			),
			switchColumn(
				t('manager.language.submissions'),
				'isForSubmissions',
				'languageToggleSubmissions',
				isDefault,
			),
			switchColumn(
				t('manager.language.submissionMetadata'),
				'isForSubmissionMetadata',
				'languageToggleSubmissionMetadata',
				isDefault,
			),
		];
	}

	function getSubmissionActions({isSubmissionDefault}) {
		return isSubmissionDefault
			? []
			: [
					{
						label: t('grid.action.remove'),
						icon: 'Cancel',
						name: 'languageRemove',
						isWarnable: true,
					},
				];
	}

	return {
		getWebsiteColumns,
		getWebsiteActions,
		getSubmissionColumns,
		getSubmissionActions,
	};
}
