import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { applyMarkdownFormat } from './markdown.ts';

describe('applyMarkdownFormat', () => {
    it('wraps the selection in the marker of the inline format', () => {
        const selection = {
            value: 'hello world',
            selectionStart: 0,
            selectionEnd: 5,
        };

        assert.deepEqual(applyMarkdownFormat(selection, 'bold'), {
            value: '**hello** world',
            selectionStart: 2,
            selectionEnd: 7,
        });
        assert.deepEqual(applyMarkdownFormat(selection, 'italic'), {
            value: '_hello_ world',
            selectionStart: 1,
            selectionEnd: 6,
        });
        assert.deepEqual(applyMarkdownFormat(selection, 'code'), {
            value: '`hello` world',
            selectionStart: 1,
            selectionEnd: 6,
        });
    });

    it('places the cursor between the markers when nothing is selected', () => {
        assert.deepEqual(
            applyMarkdownFormat(
                { value: 'hello', selectionStart: 5, selectionEnd: 5 },
                'code',
            ),
            { value: 'hello``', selectionStart: 6, selectionEnd: 6 },
        );
    });

    it('prefixes every selected line with a bullet', () => {
        assert.deepEqual(
            applyMarkdownFormat(
                {
                    value: 'one\ntwo\nthree',
                    selectionStart: 1,
                    selectionEnd: 5,
                },
                'bulletList',
            ),
            {
                value: '- one\n- two\nthree',
                selectionStart: 3,
                selectionEnd: 9,
            },
        );
    });

    it('prefixes the whole line when the selection starts mid-line', () => {
        assert.deepEqual(
            applyMarkdownFormat(
                { value: 'one\ntwo', selectionStart: 5, selectionEnd: 6 },
                'bulletList',
            ),
            { value: 'one\n- two', selectionStart: 7, selectionEnd: 8 },
        );
    });

    it('numbers the selected lines in order', () => {
        assert.deepEqual(
            applyMarkdownFormat(
                { value: 'a\nb\nc', selectionStart: 0, selectionEnd: 5 },
                'numberedList',
            ),
            { value: '1. a\n2. b\n3. c', selectionStart: 3, selectionEnd: 14 },
        );
    });
});
