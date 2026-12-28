import {expect, test} from 'vitest';
import {useExtender} from './useExtender';

test('an extension also counts for functions that were passed on before', () => {
	const extender = useExtender();
	const {getActions} = extender.addFns({getActions: (kind) => [kind]});

	extender.extendFn('getActions', (actions, kind) => [...actions, `${kind}+`]);

	expect(getActions('edit')).toEqual(['edit', 'edit+']);
	expect(extender.listExtendableFns()).toEqual(['getActions']);
});

test('functions can be added in several steps', () => {
	const extender = useExtender();
	extender.addFns({first: () => 1});

	const fns = extender.addFns({second: () => 2});

	expect([fns.first(), fns.second()]).toEqual([1, 2]);
});
