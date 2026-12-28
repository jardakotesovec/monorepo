/**
 * Prepares the package-lock.json of OJS from that of ui-library, which says
 * which versions are installed. Run it in the root with `npm run sync-lock`,
 * which then lets npm add the workspace and drop what is not needed.
 *
 * Packages that ui-library does not have stay at the version OJS has them in.
 */
const fs = require('fs');
const path = require('path');

const uiLockPath = path.join(__dirname, '..', 'package-lock.json');
const appLockPath = path.resolve('package-lock.json');

if (path.resolve(uiLockPath) === appLockPath) {
	throw new Error("Run this in the root of OJS: npm run sync-lock");
}

const lock = JSON.parse(fs.readFileSync(uiLockPath, 'utf8'));
const uiLocations = new Set(Object.keys(lock.packages));

if (fs.existsSync(appLockPath)) {
	const appPackages = JSON.parse(fs.readFileSync(appLockPath, 'utf8')).packages;

	for (const [location, entry] of Object.entries(appPackages || {})) {
		// The outermost package this entry is installed under, for example
		// `node_modules/postcss` for `node_modules/postcss/node_modules/nanoid`
		const match = location.match(/^.*?node_modules\/(?:@[^/]+\/)?[^/]+/);
		const outermost = match ? match[0] : location;

		// Keep it only if ui-library's lockfile says nothing about that package
		if (location !== '' && !uiLocations.has(outermost)) {
			lock.packages[location] = entry;
		}
	}
}

fs.writeFileSync(appLockPath, JSON.stringify(lock, null, 2) + '\n');
