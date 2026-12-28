/**
 * Writes public/messages.js: the English messages that the components use, for
 * Storybook, which has no application around it. In the root of OJS:
 *
 *   npm run storybook-messages
 */
import fs from 'node:fs';
import path from 'node:path';
import {
	findKeysIn,
	readMessages,
} from '../../../resources/js/build/translations.js';

const library = path.join(import.meta.dirname, '..');
const all = readMessages(path.join(library, '../../lang/en'));
const keys = [...findKeysIn([path.join(library, 'src')])]
	.filter((key) => key in all)
	.sort();
const messages = Object.fromEntries(keys.map((key) => [key, all[key]]));

fs.writeFileSync(
	path.join(library, 'public/messages.js'),
	`pkp.localeKeys = ${JSON.stringify(messages, null, '\t')};\n`,
);
