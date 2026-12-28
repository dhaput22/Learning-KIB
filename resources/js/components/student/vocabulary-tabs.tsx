import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';
import { dictionary, vocabulary } from '@/routes';

const tabs = [
    { key: 'vocabulary', label: 'Kosakata KIB', href: vocabulary.url() },
    { key: 'dictionary', label: 'Kamus', href: dictionary.url() },
] as const;

export function VocabularyTabs({
    active,
}: {
    active: (typeof tabs)[number]['key'];
}) {
    return (
        <nav
            aria-label="Kosakata"
            className="mb-5 grid grid-cols-2 gap-1 rounded-xl bg-muted p-1"
        >
            {tabs.map((tab) => (
                <Link
                    key={tab.key}
                    href={tab.href}
                    prefetch
                    aria-current={active === tab.key ? 'page' : undefined}
                    className={cn(
                        'flex h-10 items-center justify-center rounded-lg text-sm font-medium text-muted-foreground',
                        active === tab.key &&
                            'bg-background text-foreground shadow-xs',
                    )}
                >
                    {tab.label}
                </Link>
            ))}
        </nav>
    );
}
