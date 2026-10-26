const ELLIPSIS = '...';

let measuringContext: CanvasRenderingContext2D | null = null;

function measureText(text: string, font: string): number {
    measuringContext ??= document.createElement('canvas').getContext('2d');

    if (measuringContext === null) {
        return 0;
    }

    measuringContext.font = font;

    return measuringContext.measureText(text).width;
}

function splitHeadAndTail(totalCharacters: number): {
    headLength: number;
    tailLength: number;
} {
    const tailLength = Math.ceil(totalCharacters / 2);

    return { headLength: totalCharacters - tailLength, tailLength };
}

function joinHeadAndTail(
    text: string,
    headLength: number,
    tailLength: number,
    separator: string,
): string {
    const tail = tailLength > 0 ? text.slice(-tailLength) : '';

    return text.slice(0, headLength) + separator + tail;
}

/**
 * Binary search for the most characters, split between head and tail, whose
 * combined width still fits.
 */
function findMaximumTotalCharacters(
    text: string,
    availableWidth: number,
    font: string,
): number {
    let lowerBound = 0;
    let upperBound = text.length;

    while (lowerBound < upperBound) {
        const candidate = Math.ceil((lowerBound + upperBound) / 2);
        const { headLength, tailLength } = splitHeadAndTail(candidate);

        if (
            measureText(
                joinHeadAndTail(text, headLength, tailLength, ''),
                font,
            ) <= availableWidth
        ) {
            lowerBound = candidate;
        } else {
            upperBound = candidate - 1;
        }
    }

    return lowerBound;
}

/**
 * Truncate `text` in the middle so it fits `availableWidth` when drawn in
 * `font`. Below `minimumCharacters` of head and tail the result carries no
 * information, so an empty string is returned instead of a bare ellipsis.
 */
export function truncateMiddleToWidth(
    text: string,
    availableWidth: number,
    font: string,
    minimumCharacters = 0,
): string {
    if (measureText(text, font) <= availableWidth) {
        return text;
    }

    const totalCharacters = findMaximumTotalCharacters(
        text,
        availableWidth - measureText(ELLIPSIS, font),
        font,
    );

    if (totalCharacters < minimumCharacters) {
        return '';
    }

    const { headLength, tailLength } = splitHeadAndTail(totalCharacters);

    return joinHeadAndTail(text, headLength, tailLength, ELLIPSIS);
}
