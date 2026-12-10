import { createRoot } from 'react-dom/client';
import FlipGallery, { type FlipItem } from '@/components/ui/flip-gallery';

const root = document.querySelector<HTMLElement>('[data-featured-gallery]');

if (root) {
    const itemsScript = root.querySelector<HTMLScriptElement>(
        '[data-featured-gallery-items]',
    );
    const items = JSON.parse(itemsScript?.textContent || '[]') as FlipItem[];

    createRoot(root).render(
        <FlipGallery
            items={items}
            interval={4500}
            onChoose={(item) => {
                window.dispatchEvent(
                    new CustomEvent('delicias-open-product', {
                        detail: item.id,
                    }),
                );
            }}
        />,
    );
}
