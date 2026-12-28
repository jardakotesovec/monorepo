import {describe, expect, test} from 'vitest';
import {toOrcidRequest} from './accessForms.js';

describe('accessForms', () => {
	test('an empty secret is not sent, so the saved one stays', () => {
		expect(
			toOrcidRequest({orcidClientId: 'APP-1', orcidClientSecret: ''}),
		).toEqual({orcidClientId: 'APP-1'});
		expect(toOrcidRequest({orcidClientSecret: 'new'})).toEqual({
			orcidClientSecret: 'new',
		});
	});
});
