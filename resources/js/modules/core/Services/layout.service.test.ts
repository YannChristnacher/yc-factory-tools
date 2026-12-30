import { describe, expect, it } from 'vite-plus/test';
import { isAuthUrl } from '@/modules/core/Services/layout.service';

describe('layout.service', () => {
    it.each(['/auth/login', '/admin/auth/login', '/auth', '/auth?next=/'])(
        'recognizes %s as an authentication page',
        (url) => {
            expect(isAuthUrl(url)).toBe(true);
        },
    );

    it.each([
        '/',
        '/authors',
        '/example/tasks',
        '/example/tasks?from=/auth/login',
        '/example/tasks#/auth/login',
    ])('recognizes %s as a page of the application', (url) => {
        expect(isAuthUrl(url)).toBe(false);
    });
});
