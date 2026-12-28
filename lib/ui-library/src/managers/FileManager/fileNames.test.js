import {describe, expect, test} from 'vitest';
import {findSimilar, isSimilarName} from './fileNames';

describe('isSimilarName', () => {
	test.each([
		['article.docx', 'article.docx'],
		['Article (1).docx', 'article.docx'],
		['article_v2.docx', 'article-v1.pdf'],
		['article revised final.docx', 'article.docx'],
	])('%s could be a revision of %s', (name, other) => {
		expect(isSimilarName(name, other)).toBe(true);
	});

	test.each([
		['article.docx', 'data.docx'],
		['figure 1.png', 'figure 2.png'],
		['final.docx', 'copy.docx'],
	])('%s is not one of %s', (name, other) => {
		expect(isSimilarName(name, other)).toBe(false);
	});
});

test('the same name comes before a similar one', () => {
	const names = ['article.pdf', 'article.html'];
	const find = (name) => findSimilar(name, names, (other) => other);

	expect(find('Article.html')).toBe('article.html');
	expect(find('article_v2.html')).toBe('article.pdf');
	expect(find('data.csv')).toBe(undefined);
});
