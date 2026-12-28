/**
 * What a version can become, from `versions` of the API: each has its
 * `versionStage`, `isMinor` and `label`.
 */

/** A small correction needs something of the same stage to correct. */
export function canBeMinor(versions, versionStage) {
	return versions.some(
		(version) => version.versionStage === versionStage && version.isMinor,
	);
}

/**
 * What to choose in the field for it. Without a stage there is nothing to say
 * yet, and the first version of a stage is a major one.
 */
export function getSignificance(versions, versionStage, wantsMinor) {
	if (!versionStage) {
		return null;
	}
	return wantsMinor && canBeMinor(versions, versionStage) ? 'minor' : 'major';
}
