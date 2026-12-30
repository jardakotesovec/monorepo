const {registry, modules} = pkp;
const {t} = modules.useLocalize.useLocalize();

registry.extendForm('publicationTitleAbstract', (form, {publication}) =>
	form.addFieldText('readingTime', {
		label: t('plugins.readingTime.readingTime'),
		description: t('plugins.readingTime.readingTime.description'),
		value: publication.readingTime ?? '',
	}),
);
