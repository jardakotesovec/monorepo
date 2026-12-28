import {beforeEach, expect, test, vi} from 'vitest';
import {createPinia, setActivePinia} from 'pinia';
import {getLanguageName} from './languages';

beforeEach(() => setActivePinia(createPinia()));

test('a language that the journal does not have is named in the language of the page', () => {
	vi.stubGlobal('pkp', {context: {currentLocale: 'en'}});
	expect(getLanguageName('fr_CA')).toBe('French (Canada)');
	expect(getLanguageName('sr@latin')).toBe('Serbian');

	vi.stubGlobal('pkp', {context: {currentLocale: 'cs'}});
	expect(getLanguageName('fr_CA')).toBe('Francouzština (Kanada)');
});
