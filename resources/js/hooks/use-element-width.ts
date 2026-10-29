import { useCallback, useState } from 'react';

export function useElementWidth<T extends HTMLElement>(): [
    (element: T | null) => void,
    number,
] {
    const [width, setWidth] = useState(0);

    const reference = useCallback((element: T | null) => {
        if (element === null) {
            return;
        }

        const observer = new ResizeObserver(([entry]) => {
            setWidth(entry.contentRect.width);
        });

        observer.observe(element);

        return () => observer.disconnect();
    }, []);

    return [reference, width];
}
