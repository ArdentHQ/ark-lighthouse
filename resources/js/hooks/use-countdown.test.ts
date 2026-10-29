import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { formatCountdown } from './use-countdown.ts';

describe('formatCountdown', () => {
    it('formats seconds as minutes and zero-padded seconds', () => {
        assert.equal(formatCountdown(0), '0:00');
        assert.equal(formatCountdown(65), '1:05');
        assert.equal(formatCountdown(3599), '59:59');
    });

    it('keeps counting minutes past an hour', () => {
        assert.equal(formatCountdown(3600), '60:00');
    });
});
