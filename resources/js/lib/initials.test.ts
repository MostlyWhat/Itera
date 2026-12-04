import { expect, test } from 'vite-plus/test';
import { getInitials } from './initials';

test.each([
    ['Ada Lovelace', 'AL'],
    ['Ada', 'A'],
    ['ada king lovelace', 'AL'],
    ['  Ada   Lovelace  ', 'AL'],
    ['Émile Zola', 'ÉZ'],
    ['', ''],
    ['   ', ''],
    [undefined, ''],
])('getInitials(%j) is %j', (name, initials) => {
    expect(getInitials(name)).toBe(initials);
});
