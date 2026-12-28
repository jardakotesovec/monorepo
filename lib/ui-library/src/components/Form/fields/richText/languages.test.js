import {expect, test} from 'vitest';
import {findEditorLanguage} from './languages';

test('finds the exact language, then the language, then another region', () => {
	const codes = ['de', 'fr_FR', 'pt_BR', 'pt_PT', 'ar_SA', 'ar'];

	expect(findEditorLanguage('pt_PT', codes)).toBe('pt_PT');
	expect(findEditorLanguage('fr_CA', codes)).toBe('fr_FR');
	expect(findEditorLanguage('ar', codes)).toBe('ar');
	expect(findEditorLanguage('de_AT', codes)).toBe('de');
	expect(findEditorLanguage('en', codes)).toBeUndefined();
});
