import { useGSAP } from '@gsap/react';
import gsap from 'gsap';
import { Flip } from 'gsap/Flip';
import { useCallback, useEffect, useRef, useState } from 'react';

gsap.registerPlugin(Flip, useGSAP);

export type FlipItem = {
    id: number;
    src: string | null;
    alt: string;
    title: string;
    category: string;
    price: string;
    note?: string | null;
    href: string;
};

type ViewState = {
    active: number;
    slots: number[];
};

type FlipGalleryProps = {
    items: FlipItem[];
    interval?: number;
    duration?: number;
    className?: string;
    onChoose?: (item: FlipItem) => void;
};

const RING = 2 * Math.PI * 15;

export default function FlipGallery({
    items,
    interval = 4.5,
    duration = 0.9,
    className = '',
    onChoose,
}: FlipGalleryProps) {
    const root = useRef<HTMLDivElement>(null);
    const ring = useRef<SVGCircleElement>(null);
    const caption = useRef<HTMLDivElement>(null);
    const busy = useRef(false);
    const timer = useRef<gsap.core.Tween | null>(null);
    const words = useRef<gsap.core.Timeline | null>(null);
    const started = useRef(false);
    const paused = useRef({ focus: false, hover: false, away: false });
    const count = items.length;
    const [view, setView] = useState<ViewState>(() => ({
        active: 0,
        slots: items.map((_, index) => index).slice(1),
    }));
    const [label, setLabel] = useState(0);
    const placed = useRef<ViewState>(view);
    const { active, slots } = view;

    const frames = useCallback(
        () =>
            root.current
                ? gsap.utils.toArray<HTMLElement>(
                      '[data-flip-frame]',
                      root.current,
                  )
                : [],
        [],
    );

    const placeOf = useCallback((index: number, state: ViewState) => {
        const host = root.current;

        if (!host) return null;

        const selector =
            index === state.active
                ? '[data-viewer]'
                : `[data-slot="${state.slots.indexOf(index)}"]`;

        return host.querySelector<HTMLElement>(selector);
    }, []);

    const settle = useCallback(() => {
        frames().forEach((frame, index) => {
            const place = placeOf(index, placed.current);

            if (place) {
                Flip.fit(frame, place, { scale: false });
            }
        });
    }, [frames, placeOf]);

    useEffect(() => {
        settle();

        const host = root.current;

        if (!host) return;

        const resizeObserver = new ResizeObserver(settle);
        resizeObserver.observe(host);

        return () => resizeObserver.disconnect();
    }, [settle]);

    const show = useCallback(
        (target: number) => {
            if (count < 2 || busy.current) return;

            const next = ((target % count) + count) % count;

            if (next === active) return;

            setView((current) => ({
                active: next,
                slots: current.slots.map((slot) =>
                    slot === next ? current.active : slot,
                ),
            }));
        },
        [active, count],
    );

    useEffect(() => {
        if (!root.current || placed.current.active === view.active) return;

        const from = placed.current.active;
        placed.current = view;

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            setLabel(view.active);
            settle();

            return;
        }

        const frameList = frames();
        const fromFrame = frameList[from];
        const activeFrame = frameList[view.active];
        const fromPlace = placeOf(from, view);
        const activePlace = placeOf(view.active, view);

        if (!fromFrame || !activeFrame || !fromPlace || !activePlace) {
            settle();

            return;
        }

        busy.current = true;
        gsap.set(activeFrame, { zIndex: 3 });
        gsap.set(fromFrame, { zIndex: 2 });

        const context = gsap.context(() => {
            Flip.fit(fromFrame, fromPlace, {
                scale: false,
                duration,
                ease: 'power3.inOut',
            });
            Flip.fit(activeFrame, activePlace, {
                scale: false,
                duration,
                ease: 'power3.inOut',
                onComplete: () => {
                    busy.current = false;
                    gsap.set(frameList, { zIndex: 1 });
                },
            });

            const lines = caption.current
                ? Array.from(caption.current.children)
                : [];

            words.current?.kill();
            words.current = gsap
                .timeline()
                .to(lines, {
                    yPercent: -50,
                    opacity: 0,
                    duration: 0.25,
                    ease: 'power2.in',
                    stagger: 0.03,
                })
                .add(() => setLabel(view.active))
                .fromTo(
                    lines,
                    { yPercent: 60, opacity: 0 },
                    {
                        yPercent: 0,
                        opacity: 1,
                        duration: 0.7,
                        ease: 'power3.out',
                        stagger: 0.06,
                        immediateRender: false,
                    },
                    '+=0.15',
                );
        }, root);

        return () => {
            context.revert();
            words.current?.kill();
        };
    }, [duration, frames, placeOf, settle, view]);

    const hold = useCallback(() => {
        if (
            paused.current.focus ||
            paused.current.hover ||
            paused.current.away
        ) {
            timer.current?.pause();
        } else {
            timer.current?.resume();
        }
    }, []);

    const { contextSafe } = useGSAP(
        () => {
            if (!ring.current) return;

            if (
                count < 2 ||
                !interval ||
                window.matchMedia('(prefers-reduced-motion: reduce)').matches
            ) {
                gsap.set(ring.current, { strokeDashoffset: RING });

                return;
            }

            timer.current = gsap.fromTo(
                ring.current,
                { strokeDashoffset: RING },
                {
                    strokeDashoffset: 0,
                    duration: interval,
                    ease: 'none',
                    delay: started.current ? duration * 0.6 : 0,
                    onComplete: () => show(active + 1),
                },
            );
            started.current = true;

            if (
                paused.current.focus ||
                paused.current.hover ||
                paused.current.away
            ) {
                timer.current.pause();
            }

            return () => timer.current?.kill();
        },
        {
            dependencies: [active, count, duration, interval, show],
            revertOnUpdate: true,
            scope: root,
        },
    );

    useEffect(() => {
        const host = root.current;

        if (!host) return;

        const observer = new IntersectionObserver(([entry]) => {
            paused.current.away = !entry.isIntersecting;
            hold();
        });

        observer.observe(host);

        return () => observer.disconnect();
    }, [hold]);

    const nudge = contextSafe((slot: number, isHovered: boolean) => {
        const image = frames()[slots[slot]]?.querySelector('img');

        if (image) {
            gsap.to(image, {
                scale: isHovered ? 1.06 : 1,
                duration: 0.7,
                ease: 'power3.out',
            });
        }
    });

    if (!items.length) return null;

    const item = items[label] ?? items[active];
    const pad = (value: number) => String(value).padStart(2, '0');
    const controlClass =
        'transition-opacity duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white';

    return (
        <div
            ref={root}
            aria-label="Productos destacados"
            aria-roledescription="carousel"
            role="region"
            className={`relative grid gap-3 lg:grid-cols-[minmax(0,1fr)_15rem] lg:gap-4 ${className}`}
            onFocus={() => {
                paused.current.focus = true;
                hold();
            }}
            onBlur={(event) => {
                if (
                    !event.currentTarget.contains(
                        event.relatedTarget as Node | null,
                    )
                ) {
                    paused.current.focus = false;
                    hold();
                }
            }}
            onPointerEnter={() => {
                paused.current.hover = true;
                hold();
            }}
            onPointerLeave={() => {
                paused.current.hover = false;
                hold();
            }}
        >
            <div
                data-viewer
                className="relative aspect-[4/5] w-full overflow-hidden bg-bordo/20 sm:aspect-[4/3] lg:h-[min(70svh,48rem)] lg:aspect-auto"
            >
                <div className="pointer-events-none absolute inset-0 z-10 flex flex-col justify-end bg-[linear-gradient(to_top,rgba(38,12,20,0.78),rgba(38,12,20,0)_53%)] p-[clamp(1.1rem,2.5vw,2rem)] text-white">
                    <div className="flex items-end justify-between gap-5">
                        <div ref={caption} className="min-w-0 overflow-hidden">
                            <p className="text-[10px] font-bold uppercase tracking-[0.16em] text-blush/80">
                                {item.category}
                            </p>
                            <p className="mt-2 text-[clamp(1.65rem,3.2vw,3.25rem)] leading-[0.98] font-medium tracking-[-0.04em]">
                                {item.title}
                            </p>
                            {item.note && (
                                <p className="mt-2 max-w-lg text-sm leading-5 text-white/75">
                                    {item.note}
                                </p>
                            )}
                        </div>
                        <div className="pointer-events-auto flex shrink-0 items-center gap-3 text-sm leading-5">
                            <button
                                type="button"
                                onClick={() => show(active - 1)}
                                className={`${controlClass} lg:hidden`}
                            >
                                Anterior
                            </button>
                            <div className="relative grid size-11 place-items-center">
                                <svg
                                    viewBox="0 0 36 36"
                                    className="absolute inset-0 size-full -rotate-90"
                                    aria-hidden="true"
                                >
                                    <circle
                                        cx="18"
                                        cy="18"
                                        r="15"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeOpacity="0.3"
                                        strokeWidth="1.5"
                                    />
                                    <circle
                                        ref={ring}
                                        cx="18"
                                        cy="18"
                                        r="15"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="1.5"
                                        strokeLinecap="round"
                                        strokeDasharray={RING}
                                        strokeDashoffset={RING}
                                    />
                                </svg>
                                <span
                                    className="text-xs tabular-nums"
                                    aria-hidden="true"
                                >
                                    {pad(active + 1)}
                                </span>
                            </div>
                            <button
                                type="button"
                                onClick={() => show(active + 1)}
                                className={`${controlClass} lg:hidden`}
                            >
                                Siguiente
                            </button>
                        </div>
                    </div>
                    <div className="pointer-events-auto mt-5 flex flex-wrap items-end justify-between gap-4 border-t border-white/20 pt-4">
                        <div>
                            <p className="text-[10px] font-bold uppercase tracking-[0.14em] text-white/55">
                                Desde
                            </p>
                            <p className="mt-1 font-display text-2xl text-white">
                                {item.price}
                            </p>
                        </div>
                        <a
                            href={item.href}
                            onClick={(event) => {
                                if (!onChoose) return;

                                event.preventDefault();
                                onChoose(item);
                            }}
                            className="rounded-full bg-blush px-5 py-3 text-xs font-bold uppercase tracking-[0.1em] text-bordo transition hover:bg-white focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
                            aria-label={`Ver opciones de ${item.title}`}
                        >
                            Ver opciones <span aria-hidden="true">↗</span>
                        </a>
                    </div>
                </div>
            </div>

            {slots.length > 0 && (
                <div className="lg:flex lg:h-[min(70svh,48rem)] lg:flex-col">
                    <ul className="grid grid-cols-4 gap-2 lg:order-1 lg:h-full lg:grid-cols-1 lg:grid-rows-4 lg:gap-3">
                        {slots.map((index, slot) => (
                            <li key={items[index].id} className="lg:min-h-0">
                                <button
                                    type="button"
                                    data-slot={slot}
                                    onClick={() => show(index)}
                                    onPointerEnter={() => nudge(slot, true)}
                                    onPointerLeave={() => nudge(slot, false)}
                                    aria-label={`Mostrar ${items[index].title}`}
                                    className="relative block aspect-square w-full overflow-hidden bg-blush/10 outline-offset-2 focus-visible:outline-2 focus-visible:outline-white lg:aspect-auto lg:h-full"
                                >
                                    <span className="sr-only">
                                        {items[index].title}
                                    </span>
                                </button>
                            </li>
                        ))}
                    </ul>
                    <div className="hidden flex-1 items-end justify-center gap-6 pb-1 text-sm leading-5 lg:order-2 lg:flex">
                        <button
                            type="button"
                            onClick={() => show(active - 1)}
                            className="transition-opacity duration-300 hover:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
                        >
                            Anterior
                        </button>
                        <button
                            type="button"
                            onClick={() => show(active + 1)}
                            className="transition-opacity duration-300 hover:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
                        >
                            Siguiente
                        </button>
                    </div>
                </div>
            )}

            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-0"
            >
                {items.map((currentItem, index) => (
                    <div
                        key={`${currentItem.id}-${currentItem.src ?? 'empty'}`}
                        data-flip-frame
                        className="absolute top-0 left-0 z-[1] overflow-hidden"
                    >
                        {currentItem.src ? (
                            <img
                                src={currentItem.src}
                                alt=""
                                className="size-full object-cover"
                                decoding="async"
                                loading="eager"
                            />
                        ) : (
                            <div className="grid size-full place-items-center bg-blush px-6 text-center font-script text-5xl text-bordo">
                                {currentItem.title}
                            </div>
                        )}
                    </div>
                ))}
            </div>

            <p className="sr-only" aria-live="polite">
                {items[active].title}, {active + 1} de {count}.{' '}
                {items[active].alt}
            </p>
        </div>
    );
}
