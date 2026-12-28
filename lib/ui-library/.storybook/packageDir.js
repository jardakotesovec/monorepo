import fs from 'node:fs';
import path from 'node:path';

/**
 * Where a package is installed. As a workspace of the application its
 * dependencies are in the node_modules of the application, so look for them up
 * the directory tree.
 */
export function packageDir(name) {
	for (let dir = path.join(import.meta.dirname, '..'); ; ) {
		const candidate = path.join(dir, 'node_modules', name);
		if (fs.existsSync(candidate)) {
			return candidate;
		}
		const parent = path.dirname(dir);
		if (dir === parent) {
			throw new Error(`Package ${name} not found in any node_modules`);
		}
		dir = parent;
	}
}
