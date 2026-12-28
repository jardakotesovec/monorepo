import {fieldProps} from '@/components/Form/useField';

/** A list can be pasted, too. */
export function splitText(text, separator) {
	const parts = separator ? text.split(separator) : [text];

	return parts.map((part) => part.trim()).filter(Boolean);
}

/** What all fields take in which options are searched and chosen */
export const autosuggestProps = {
	...fieldProps,
	/** The chosen options, `[{value, label}]`, of which the values are the `value` of the field. For a multilingual field such a list for each language. */
	selected: {
		type: [Array, Object],
		default: ({isMultilingual}) => (isMultilingual ? {} : []),
	},
	/** Stands before the chosen options, for screen readers */
	selectedLabel: {type: String, default: undefined},
	isDisabled: Boolean,
	/** The label stands in the input. Not for a multilingual field. */
	isLabelInline: Boolean,
	/**
	 * Lists to choose from in a window, `[{addButtonLabel, locale, items}]`. With a
	 * `modalComponent` of its own instead of VocabularyModal.
	 */
	vocabularies: {type: Array, default: () => []},
};
