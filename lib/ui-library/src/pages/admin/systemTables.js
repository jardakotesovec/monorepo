import {t} from '@/utils/i18n';

const UNITS = ['B', 'KB', 'MB', 'GB', 'TB'];

/** `32621109248` is "30.4 GB" */
export function formatBytes(bytes) {
	const unit = Math.min(
		Math.floor(Math.log2(Math.max(bytes, 1)) / 10),
		UNITS.length - 1,
	);

	return `${Math.round((bytes / 1024 ** unit) * 10) / 10} ${UNITS[unit]}`;
}

/** A value of the configuration for people */
export function formatSetting(value) {
	if (value === null || value === '') {
		return '—';
	}
	if (Array.isArray(value)) {
		return value.join(', ') || '—';
	}

	return typeof value === 'boolean'
		? value
			? t('common.yes')
			: t('common.no')
		: String(value);
}

/**
 * What the server says about itself, as tables of names and values
 *
 * @param {Object} system - From the API
 * @param {Object} formats
 * @param {Function} formats.formatShortDateTime
 * @returns {Array} `[{label, facts: [{name, value}]}]`
 */
export function getSystemTables(
	{server, extensions, storage, queue, settings},
	{formatShortDateTime},
) {
	const fact = (name, value) => ({name, value: formatSetting(value)});
	const directory = ({isWritable, freeBytes}) =>
		[
			isWritable ? t('admin.storage.writable') : t('admin.storage.notWritable'),
			freeBytes !== null &&
				t('admin.storage.free', {size: formatBytes(freeBytes)}),
		]
			.filter(Boolean)
			.join(', ');

	return [
		{
			label: t('admin.serverInformation'),
			facts: [
				fact(t('admin.server.platform'), server.operatingSystem),
				fact(t('admin.server.webServer'), server.webServer),
				fact(t('admin.server.phpVersion'), server.php),
				fact(t('admin.server.dbVersion'), server.database),
				fact(t('admin.server.memoryLimit'), server.memoryLimit),
				fact(t('admin.server.maxExecutionTime'), server.maxExecutionTime),
				fact(t('admin.server.uploadMaxFilesize'), server.uploadMaxFilesize),
				fact(t('admin.server.postMaxSize'), server.postMaxSize),
				fact(
					t('admin.server.extensions'),
					namesOf(extensions, (isLoaded) => isLoaded),
				),
				fact(
					t('admin.server.missingExtensions'),
					namesOf(extensions, (isLoaded) => !isLoaded),
				),
			],
		},
		{
			label: t('admin.storage'),
			facts: [
				fact(t('admin.storage.private'), directory(storage.private)),
				fact(t('admin.storage.public'), directory(storage.public)),
			],
		},
		{
			label: t('navigation.tools.jobs'),
			facts: [
				fact(t('admin.jobs.waiting'), queue.waiting),
				fact(
					t('admin.jobs.oldest'),
					queue.oldestAt && formatShortDateTime(queue.oldestAt),
				),
				fact(t('navigation.tools.jobs.failed'), queue.failed),
			],
		},
		{
			label: t('admin.systemConfiguration'),
			facts: Object.entries(settings).map(([name, value]) => fact(name, value)),
		},
	];
}

function namesOf(extensions, isWanted) {
	return Object.entries(extensions)
		.filter(([, isLoaded]) => isWanted(isLoaded))
		.map(([name]) => name);
}
