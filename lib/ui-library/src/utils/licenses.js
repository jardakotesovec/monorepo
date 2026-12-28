import {t} from '@/utils/i18n';

/** For the options of a field */
export function getCreativeCommonsLicenses() {
	return [
		{
			value: 'https://creativecommons.org/licenses/by-nc-nd/4.0',
			label: t('submission.license.cc.by-nc-nd4'),
		},
		{
			value: 'https://creativecommons.org/licenses/by-nc/4.0',
			label: t('submission.license.cc.by-nc4'),
		},
		{
			value: 'https://creativecommons.org/licenses/by-nc-sa/4.0',
			label: t('submission.license.cc.by-nc-sa4'),
		},
		{
			value: 'https://creativecommons.org/licenses/by-nd/4.0',
			label: t('submission.license.cc.by-nd4'),
		},
		{
			value: 'https://creativecommons.org/licenses/by/4.0',
			label: t('submission.license.cc.by4'),
		},
		{
			value: 'https://creativecommons.org/licenses/by-sa/4.0',
			label: t('submission.license.cc.by-sa4'),
		},
	];
}

/** Of Creative Commons the name, of others the address */
export function getLicenseName(url) {
	const [, name, version] =
		url.match(/creativecommons\.org\/licenses\/([a-z-]+)\/([\d.]+)/i) ?? [];
	if (!name) {
		return url;
	}
	const known = getCreativeCommonsLicenses().find(({value}) =>
		value.endsWith(`/${name.toLowerCase()}/${version}`),
	);
	return known?.label ?? `CC ${name.toUpperCase()} ${version}`;
}
