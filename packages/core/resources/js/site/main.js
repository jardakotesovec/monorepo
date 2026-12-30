/**
 * What public pages have in every theme. Scripts of plugins find it as `window.pkp`.
 *
 * Islands of the application are added here:
 *
 *     islands.add('comments', islands.vue(() => import('./Comments.vue')));
 */
import islands from './islands.js';

window.pkp = {...window.pkp, islands};
