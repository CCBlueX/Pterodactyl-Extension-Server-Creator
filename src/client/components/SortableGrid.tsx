import { useEffect, useRef, useState, type ReactNode } from 'react';
import { NamedIcon, cn } from '@pterodactyl/sdk';

interface Props<T> {
    items: readonly T[];
    keyOf: (item: T) => string;
    label: (item: T) => string;
    className: string;
    itemClassName: (item: T) => string;
    onMove: (keys: string[]) => void;
    children: (item: T, grip: ReactNode) => ReactNode;
}

const STEPS: Record<string, number> = { ArrowLeft: -1, ArrowUp: -1, ArrowRight: 1, ArrowDown: 1 };

function move<T>(items: readonly T[], from: number, to: number): T[] {
    const next = [...items];
    next.splice(to, 0, ...next.splice(from, 1));

    return next;
}

export default function SortableGrid<T>({ items, keyOf, label, className, itemClassName, onMove, children }: Props<T>) {
    const [draft, setDraft] = useState<string[] | null>(null);
    const order = draft ? draft.flatMap((key) => items.filter((item) => keyOf(item) === key)) : items;
    const [dragging, setDragging] = useState<string | null>(null);
    const [focus, setFocus] = useState<string | null>(null);
    const cells = useRef(new Map<string, HTMLDivElement>());

    useEffect(() => {
        if (focus !== null) {
            cells.current.get(focus)?.focus();
        }
    }, [items, focus]);

    const commit = (next: readonly T[]) => {
        const keys = next.map(keyOf);
        setDraft(null);

        if (keys.join() !== items.map(keyOf).join()) {
            onMove(keys);
        }
    };

    return (
        <div className={className}>
            {order.map((item, index) => {
                const key = keyOf(item);

                return (
                    <div
                        key={key}
                        ref={(node) => void (node ? cells.current.set(key, node) : cells.current.delete(key))}
                        tabIndex={0}
                        draggable
                        aria-label={`${label(item)}, position ${index + 1} of ${order.length}. Alt and an arrow key moves it.`}
                        className={cn(itemClassName(item), 'srvc:outline-none srvc:focus-visible:ring-2 srvc:focus-visible:ring-primary', dragging === key && 'srvc:opacity-50')}
                        onDragStart={(event) => {
                            event.dataTransfer.effectAllowed = 'move';
                            event.dataTransfer.setData('text/plain', key);
                            setDragging(key);
                        }}
                        onDragOver={(event) => {
                            if (dragging === null || dragging === key) {
                                return;
                            }
                            event.preventDefault();
                            setDraft(move(order, order.findIndex((other) => keyOf(other) === dragging), index).map(keyOf));
                        }}
                        onDrop={(event) => event.preventDefault()}
                        onDragEnd={() => {
                            setDragging(null);
                            commit(order);
                        }}
                        onKeyDown={(event) => {
                            const step = STEPS[event.key];

                            if (!event.altKey || step === undefined || event.target !== event.currentTarget) {
                                return;
                            }
                            event.preventDefault();
                            const to = index + step;
                            if (to >= 0 && to < order.length) {
                                setFocus(key);
                                commit(move(order, index, to));
                            }
                        }}
                    >
                        {children(item, <NamedIcon name='grip-vertical' size={16} className='srvc:shrink-0 srvc:cursor-grab srvc:text-muted-foreground' aria-hidden />)}
                    </div>
                );
            })}
        </div>
    );
}
