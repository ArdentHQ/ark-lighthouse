import { describe, expect, it } from 'vitest';
import { applyMarkdownFormat } from '@/lib/markdown';

describe('applyMarkdownFormat', () => {
    it('wraps the selection in the marker of the inline format', () => {
        const selection = {
            value: 'hello world',
            selectionStart: 0,
            selectionEnd: 5,
        };

        expect(applyMarkdownFormat(selection, 'bold')).toEqual({
            value: '**hello** world',
            selectionStart: 2,
            selectionEnd: 7,
        });
        expect(applyMarkdownFormat(selection, 'italic')).toEqual({
            value: '_hello_ world',
            selectionStart: 1,
            selectionEnd: 6,
        });
        expect(applyMarkdownFormat(selection, 'code')).toEqual({
            value: '`hello` world',
            selectionStart: 1,
            selectionEnd: 6,
        });
    });

    it('places the cursor between the markers when nothing is selected', () => {
        expect(
            applyMarkdownFormat(
                { value: 'hello', selectionStart: 5, selectionEnd: 5 },
                'code',
            ),
        ).toEqual({ value: 'hello``', selectionStart: 6, selectionEnd: 6 });
    });

    it('prefixes every selected line with a bullet', () => {
        expect(
            applyMarkdownFormat(
                {
                    value: 'one\ntwo\nthree',
                    selectionStart: 1,
                    selectionEnd: 5,
                },
                'bulletList',
            ),
        ).toEqual({
            value: '- one\n- two\nthree',
            selectionStart: 3,
            selectionEnd: 9,
        });
    });

    it('prefixes the whole line when the selection starts mid-line', () => {
        expect(
            applyMarkdownFormat(
                { value: 'one\ntwo', selectionStart: 5, selectionEnd: 6 },
                'bulletList',
            ),
        ).toEqual({ value: 'one\n- two', selectionStart: 7, selectionEnd: 8 });
    });

    it('numbers the selected lines in order', () => {
        expect(
            applyMarkdownFormat(
                { value: 'a\nb\nc', selectionStart: 0, selectionEnd: 5 },
                'numberedList',
            ),
        ).toEqual({
            value: '1. a\n2. b\n3. c',
            selectionStart: 3,
            selectionEnd: 14,
        });
    });
});
