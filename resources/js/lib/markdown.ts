type InlineFormat = 'italic' | 'bold' | 'code';

export type MarkdownFormat = InlineFormat | 'bulletList' | 'numberedList';

export type TextSelection = {
    value: string;
    selectionStart: number;
    selectionEnd: number;
};

const wrapMarkers: Record<InlineFormat, string> = {
    italic: '_',
    bold: '**',
    code: '`',
};

function wrapSelection(
    { value, selectionStart, selectionEnd }: TextSelection,
    marker: string,
): TextSelection {
    const selected = value.slice(selectionStart, selectionEnd);

    return {
        value: `${value.slice(0, selectionStart)}${marker}${selected}${marker}${value.slice(selectionEnd)}`,
        selectionStart: selectionStart + marker.length,
        selectionEnd: selectionEnd + marker.length,
    };
}

function prefixSelectedLines(
    { value, selectionStart, selectionEnd }: TextSelection,
    prefix: (index: number) => string,
): TextSelection {
    const lineStart = value.lastIndexOf('\n', selectionStart - 1) + 1;
    const lines = value.slice(lineStart, selectionEnd).split('\n');
    const prefixed = lines.map((line, index) => `${prefix(index)}${line}`);
    const addedLength = prefixed.join('\n').length - lines.join('\n').length;

    return {
        value: `${value.slice(0, lineStart)}${prefixed.join('\n')}${value.slice(selectionEnd)}`,
        selectionStart: selectionStart + prefix(0).length,
        selectionEnd: selectionEnd + addedLength,
    };
}

export function applyMarkdownFormat(
    selection: TextSelection,
    format: MarkdownFormat,
): TextSelection {
    if (format === 'bulletList') {
        return prefixSelectedLines(selection, () => '- ');
    }

    if (format === 'numberedList') {
        return prefixSelectedLines(selection, (index) => `${index + 1}. `);
    }

    return wrapSelection(selection, wrapMarkers[format]);
}
