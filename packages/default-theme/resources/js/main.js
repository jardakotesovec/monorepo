import '../../../core/resources/js/site/main.js';
import '../../../core/resources/js/site/copy.js';
import '../../../core/resources/js/site/dialog.js';
import './menus.js';
import './registration.js';

// The build keeps the pictures that only views name.
import.meta.glob('../images/**/*', {eager: true});

// Who sent a form with mistakes comes to the list of them.
if (document.getElementById('formErrors')) {
	location.hash = 'formErrors';
}
