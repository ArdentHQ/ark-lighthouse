import { describe, expect, it } from 'vitest';
import { delegateName } from '@/components/delegates/delegate-name';

describe('delegateName', () => {
    it('returns the username when the delegate has one', () => {
        expect(
            delegateName({ username: 'nova_node', address: 'AAddress' }),
        ).toBe('nova_node');
    });

    it('falls back to the address when the delegate has no username', () => {
        expect(delegateName({ username: null, address: 'AAddress' })).toBe(
            'AAddress',
        );
    });
});
