import {watch} from 'vue';
import {useLocalize} from '@/composables/useLocalize';
import {useMessageFields} from '@/composables/useMessageFields';
import {
	getLetterLocales,
	getLetterText,
	splitAddresses,
	toLetterFieldErrors,
} from '@/utils/letter';

/**
 * An email that begins with the text of a template, as an action of the API offers it
 *
 * Who writes it chooses the template and its language, if there is more than
 * one, and may leave out the email where the action can also be done without.
 */
export function useLetterFields() {
	const {t, localize} = useLocalize();
	const {addMessageFields} = useMessageFields();

	/**
	 * @param {Object} form - The functions of useForm()
	 * @param {Object} options
	 * @param {Object} options.letter - From the API, see utils/letter.js
	 * @param {string} [options.skipLabel] - If the action is possible without an email: what to say for that
	 * @param {string} [options.groupId]
	 * @param {string} [options.bodyLabel] - If the text is not called "Body"
	 * @param {boolean} [options.withCopies] - If the action takes `cc` and `bcc`
	 * @param {Object} [options.attachments] - If it takes files: from useAttachments()
	 */
	function addLetterFields(
		form,
		{letter, skipLabel, groupId, bodyLabel, withCopies, attachments},
	) {
		const {templates, variables, placeholders} = letter;
		const languages = pkp.context.supportedFormLocales;
		const {currentLocale, primaryLocale} = pkp.context;
		const locales = getLetterLocales(letter, [currentLocale, primaryLocale]);
		const options = {
			groupId,
			...(skipLabel && {showWhen: ['skipEmail', false]}),
		};

		if (skipLabel) {
			form.addFieldOptions('skipEmail', 'checkbox', {
				groupId,
				label: t('user.email'),
				options: [{value: true, label: skipLabel}],
				value: false,
			});
		}
		if (templates.length > 1) {
			form.addFieldSelect('letterTemplate', {
				label: t('stageParticipants.notify.chooseMessage'),
				options: templates.map(({key, name}) => ({
					value: key,
					label: localize(name) || key,
				})),
				value: templates[0].key,
				size: 'large',
				...options,
			});
		}
		if (locales.length > 1) {
			form.addFieldSelect('letterLocale', {
				label: t('common.language'),
				options: locales.map((locale) => ({
					value: locale,
					label: languages[locale] ?? locale,
				})),
				value: locales[0],
				...options,
			});
		}
		if (withCopies) {
			['cc', 'bcc'].forEach((name) =>
				form.addFieldText(name, {
					label: name === 'cc' ? t('email.cc') : t('email.bcc'),
					size: 'large',
					value: '',
					...options,
				}),
			);
		}
		addMessageFields(form, {...options, ...(bodyLabel && {bodyLabel})});
		attachments?.addAttachments(form.getField('body'));

		const getTemplate = () =>
			form.getField('letterTemplate')?.value ?? templates[0]?.key;
		const getLocale = () => form.getField('letterLocale')?.value ?? locales[0];

		watch(
			[getTemplate, getLocale],
			([template, locale]) => {
				form.setValues(getLetterText(letter, template, locale));
				form.getField('body').preparedContent = placeholders.map(
					({name, description}) => ({
						key: name,
						description,
						// What is not known yet stays a placeholder until the email is sent.
						value: variables[locale]?.[name] ?? '{$' + name + '}',
					}),
				);
			},
			{immediate: true, flush: 'sync'},
		);
	}

	/** What the API takes for these fields: `notify` and `message`, with the other values of the form */
	function toLetterRequest({
		skipEmail,
		letterTemplate,
		letterLocale,
		subject,
		body,
		cc,
		bcc,
		...values
	}) {
		if (skipEmail) {
			return {...values, notify: false};
		}

		return {
			...values,
			...(skipEmail === undefined ? {} : {notify: true}),
			message: {
				subject,
				body,
				...(cc && {cc: splitAddresses(cc)}),
				...(bcc && {bcc: splitAddresses(bcc)}),
			},
		};
	}

	return {addLetterFields, toLetterRequest, toLetterFieldErrors};
}
