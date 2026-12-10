import { useGSAP } from '@gsap/react';
import gsap from 'gsap';
import { useCallback, useEffect, useRef, useState } from 'react';

gsap.registerPlugin(useGSAP);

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

type FlipGalleryProps = {
    items: FlipItem[];
    interval?: number;
    className?: string;
    onChoose?: (item: FlipItem) => void;
};

const RING = 2 * Math.PI * 15;

export default function FlipGallery({
    items,
    interval = 4.5,
    className = '',
    onChoose,
}: FlipGalleryProps) {
    const root = useRef<HTMLDivElement>(null);
    const ring = useRef<SVGCircleElement>(null);
    const caption = useRef<HTMLDivElement>(null);
    const timer = useRef<gsap.core.Tween | null>(null);
    const paused = useRef({ focus: false, hover: false, away: false });
    const count = items.length;
    const [active, setActive] = useState(0);

    const show = useCallback(
        (target: number) => {
            if (count < 2) return;

            setActive((current) => {
                const next = ((target % count) + count) % count;

                return next === current ? current : next;
            });
        },
        [count],
    );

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

    useEffect(() => {
        setActive((current) => Math.min(current, Math.max(count - 1, 0)));
    }, [count]);

    useGSAP(
        () => {
            if (!ring.current) return;

            const progress = ring.current;
            const prefersReducedMotion = window.matchMedia(
                '(prefers-reduced-motion: reduce)',
            ).matches;

            if (count < 2 || !interval || prefersReducedMotion) {
                gsap.set(progress, { strokeDashoffset: RING });

                return;
            }

            const tween = gsap.fromTo(
                progress,
                { strokeDashoffset: RING },
                {
                    strokeDashoffset: 0,
                    duration: interval,
                    ease: 'none',
                    onComplete: () => {
                        setActive((current) => (current + 1) % count);
                    },
                },
            );

            timer.current = tween;
            hold();

            return () => {
                tween.kill();

                if (timer.current === tween) {
                    timer.current = null;
                }
            };
        },
        {
            dependencies: [active, count, hold, interval],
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

    useEffect(() => {
        const node = caption.current;

        if (!node) return;

        const prefersReducedMotion = window.matchMedia(
            '(prefers-reduced-motion: reduce)',
        ).matches;
        const tween = gsap.fromTo(
            node,
            { opacity: 0, y: prefersReducedMotion ? 0 : 8 },
            {
                opacity: 1,
                y: 0,
                duration: prefersReducedMotion ? 0.2 : 0.4,
                ease: 'power3.out',
                clearProps: 'transform',
            },
        );

        return () => {
            tween.kill();
        };
    }, [active]);

    if (!items.length) return null;

    const item = items[active] ?? items[0];
    const pad = (value: number) => String(value).padStart(2, '0');
    const controlClass =
        'transition-opacity duration-300 ease-[cubic-bezier(0.23,1,0.32,1)] hover:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white';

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
            onPointerEnter={(event) => {
                if (event.pointerType !== 'mouse') return;

                paused.current.hover = true;
                hold();
            }}
            onPointerLeave={(event) => {
                if (event.pointerType !== 'mouse') return;

                paused.current.hover = false;
                hold();
            }}
        >
            <div
                data-viewer
                className="isolate relative aspect-[4/5] w-full overflow-hidden rounded-[2rem] border border-white/10 bg-bordo/20 shadow-2xl sm:aspect-[4/3] lg:h-[min(70svh,48rem)] lg:aspect-auto"
            >
                {items.map((currentItem, index) => (
                    <div
                        key={`${currentItem.id}-${currentItem.src ?? 'empty'}`}
                        aria-hidden={index !== active}
                        className={`absolute inset-0 transition-[opacity,transform] duration-700 ease-[cubic-bezier(0.77,0,0.175,1)] motion-reduce:transition-opacity motion-reduce:duration-200 ${
                            index === active
                                ? 'scale-100 opacity-100'
                                : 'pointer-events-none scale-[1.03] opacity-0'
                        }`}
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

                <div className="pointer-events-none absolute inset-0 z-10 flex flex-col justify-end bg-[linear-gradient(to_top,rgba(38,12,20,0.82),rgba(38,12,20,0)_58%)] p-[clamp(1.1rem,2.5vw,2rem)] text-white">
                    <div className="flex items-end justify-between gap-5">
                        <div
                            ref={caption}
                            className="pointer-events-auto min-w-0"
                        >
                            <p className="text-[10px] font-bold uppercase tracking-[0.16em] text-blush/80">
                                {item.category}
                            </p>
                            <p className="mt-2 text-[clamp(1.65rem,3.2vw,3.25rem)] font-medium leading-[0.98] tracking-[-0.04em]">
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
                            className="rounded-full bg-blush px-5 py-3 text-xs font-bold uppercase tracking-[0.1em] text-bordo transition-colors duration-200 hover:bg-white focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
                            aria-label={`Ver opciones de ${item.title}`}
                        >
                            Ver opciones <span aria-hidden="true">↗</span>
                        </a>
                    </div>
                </div>
            </div>

            {count > 1 && (
                <div className="lg:flex lg:h-[min(70svh,48rem)] lg:flex-col">
                    <ul className="grid grid-cols-2 gap-2 rounded-[1.75rem] bg-white/10 p-2 sm:grid-cols-4 lg:order-1 lg:h-full lg:grid-cols-1 lg:grid-rows-4 lg:gap-3">
                        {items.map((currentItem, index) => (
                            <li key={currentItem.id} className="min-h-0">
                                <button
                                    type="button"
                                    onClick={() => show(index)}
                                    aria-current={
                                        active === index ? 'true' : undefined
                                    }
                                    aria-label={`Mostrar ${currentItem.title}`}
                                    className={`group relative block aspect-square w-full overflow-hidden rounded-[1.2rem] bg-blush/10 outline-offset-2 transition-[box-shadow,transform] duration-300 ease-[cubic-bezier(0.23,1,0.32,1)] hover:-translate-y-0.5 focus-visible:outline-2 focus-visible:outline-white lg:aspect-auto lg:h-full ${
                                        active === index
                                            ? 'ring-2 ring-blush ring-offset-2 ring-offset-bordo'
                                            : ''
                                    }`}
                                >
                                    {currentItem.src ? (
                                        <img
                                            src={currentItem.src}
                                            alt=""
                                            className="size-full object-cover transition-transform duration-700 ease-[cubic-bezier(0.23,1,0.32,1)] group-hover:scale-105"
                                            loading="eager"
                                            decoding="async"
                                        />
                                    ) : (
                                        <span className="grid size-full place-items-center bg-blush px-2 text-center font-script text-2xl text-bordo">
                                            {currentItem.title}
                                        </span>
                                    )}
                                    <span
                                        className={`absolute inset-0 transition-colors duration-300 ${
                                            active === index
                                                ? 'bg-bordo/10'
                                                : 'bg-bordo/35 group-hover:bg-bordo/15'
                                        }`}
                                        aria-hidden="true"
                                    />
                                </button>
                            </li>
                        ))}
                    </ul>
                    <div className="hidden flex-1 items-end justify-center gap-6 pb-1 text-sm leading-5 lg:order-2 lg:flex">
                        <button
                            type="button"
                            onClick={() => show(active - 1)}
                            className={controlClass}
                        >
                            Anterior
                        </button>
                        <button
                            type="button"
                            onClick={() => show(active + 1)}
                            className={controlClass}
                        >
                            Siguiente
                        </button>
                    </div>
                </div>
            )}

            <p className="sr-only" aria-live="polite">
                {item.title}, {active + 1} de {count}. {item.alt}
            </p>
        </div>
    );
}
