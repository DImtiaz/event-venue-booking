import { useEffect, useRef } from 'react';
import type { DependencyList } from 'react';

/** Runs `effect` once the dependencies have been stable for `delay` ms. Skips the first render. */
export function useDebouncedEffect(
    effect: () => void,
    deps: DependencyList,
    delay = 350,
): void {
    const first = useRef(true);

    useEffect(() => {
        if (first.current) {
            first.current = false;

            return;
        }

        const timer = setTimeout(effect, delay);

        return () => clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, deps);
}
