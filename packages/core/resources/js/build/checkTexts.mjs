/**
 * Looks at the texts that an application shows, and names those that are missing in English and those with words of
 * another application:
 *
 *   node packages/core/resources/js/build/checkTexts.mjs {ojs, omp or ops}
 */
import {mistakesIn} from './texts.js';

const [app] = process.argv.slice(2);
const mistakes = mistakesIn(app);

mistakes.forEach((mistake) => console.log(mistake));
process.exitCode = mistakes.length ? 1 : 0;
