import { globSync, readFileSync } from 'node:fs';
import { icons } from '@iconify-json/lucide';
import { describe, expect, it } from 'vite-plus/test';

/** The front build only includes the icons that exist, and ignores the others silently. */
const iconsOf = (file: string): string[] =>
    [...readFileSync(file, 'utf8').matchAll(/i-lucide-([a-z0-9-]+)/g)].map(
        ([, name]) => name,
    );

describe('icons', () => {
    it('finds every icon named in the back', () => {
        const names = globSync('app/**/*.php').flatMap(iconsOf);
        const unknown = names.filter(
            (name) => !icons.icons[name] && !icons.aliases?.[name],
        );

        expect(names).toContain('house');
        expect(unknown).toEqual([]);
    });
});
