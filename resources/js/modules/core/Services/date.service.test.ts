import { describe, expect, it } from 'vite-plus/test';
import {
    formatDate,
    formatDateTime,
} from '@/modules/core/Services/date.service';

// Noon, so that the day is the same in most time zones.
const date = '2026-03-01T12:30:00.000000Z';

describe('date.service', () => {
    it('writes a date in French', () => {
        expect(formatDate(date)).toBe('01/03/2026');
    });

    it('writes the time of the browser', () => {
        const local = new Date(date);
        const time = [local.getHours(), local.getMinutes()]
            .map((part) => String(part).padStart(2, '0'))
            .join(':');

        expect(formatDateTime(date)).toBe(`01/03/2026 ${time}`);
    });
});
