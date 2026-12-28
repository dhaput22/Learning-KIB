import { Link, usePage } from '@inertiajs/react';
import { BookOpen, Home, Languages, UserRound } from 'lucide-react';
import type { PropsWithChildren } from 'react';
import AppLogo from '@/components/app-logo';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { UserMenuContent } from '@/components/user-menu-content';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';
import { dashboard, vocabulary } from '@/routes';
import { index as learnIndex } from '@/routes/learn';
import { edit as profileEdit } from '@/routes/profile';

const navItems = [
    {
        title: 'Beranda',
        href: dashboard.url(),
        icon: Home,
        match: ['/dashboard'],
    },
    {
        title: 'Materi',
        href: learnIndex.url(),
        icon: BookOpen,
        match: ['/belajar', '/kuis'],
    },
    {
        title: 'Kosakata',
        href: vocabulary.url(),
        icon: Languages,
        match: ['/kosakata', '/kamus'],
    },
    {
        title: 'Akun',
        href: profileEdit.url(),
        icon: UserRound,
        match: ['/settings'],
    },
];

export default function StudentLayout({ children }: PropsWithChildren) {
    const page = usePage();
    const { auth } = page.props;
    const currentUrl = page.url;
    const getInitials = useInitials();
    const isActive = (match: string[]) =>
        match.some((m) => currentUrl.startsWith(m));

    return (
        <div className="min-h-svh bg-muted/40 dark:bg-background">
            <header className="sticky top-0 z-30 border-b bg-background/90 backdrop-blur">
                <div className="mx-auto flex h-14 max-w-3xl items-center gap-4 px-4">
                    <Link
                        href={dashboard()}
                        className="flex items-center"
                        prefetch
                    >
                        <AppLogo />
                    </Link>

                    <nav className="ml-auto hidden items-center gap-1 md:flex">
                        {navItems.map((item) => (
                            <Link
                                key={item.title}
                                href={item.href}
                                prefetch
                                className={cn(
                                    'rounded-md px-3 py-2 text-sm font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground',
                                    isActive(item.match) &&
                                        'bg-accent text-foreground',
                                )}
                            >
                                {item.title}
                            </Link>
                        ))}
                    </nav>

                    <DropdownMenu>
                        <DropdownMenuTrigger
                            className="ml-auto rounded-full outline-none focus-visible:ring-2 focus-visible:ring-ring md:ml-2"
                            aria-label="Menu akun"
                        >
                            <Avatar className="size-9">
                                <AvatarFallback className="bg-primary/10 text-sm font-semibold text-primary">
                                    {getInitials(auth.user.name)}
                                </AvatarFallback>
                            </Avatar>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent className="w-56" align="end">
                            <UserMenuContent user={auth.user} />
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </header>

            <main className="mx-auto w-full max-w-3xl px-4 pt-5 pb-28 md:pb-12">
                {children}
            </main>

            {/* Navigasi bawah ala aplikasi (HP) */}
            <nav
                aria-label="Navigasi utama"
                className="fixed inset-x-0 bottom-0 z-30 border-t bg-background/95 pb-[env(safe-area-inset-bottom)] backdrop-blur md:hidden"
            >
                <ul className="mx-auto grid max-w-md grid-cols-4">
                    {navItems.map((item) => {
                        const active = isActive(item.match);

                        return (
                            <li key={item.title}>
                                <Link
                                    href={item.href}
                                    prefetch
                                    aria-current={active ? 'page' : undefined}
                                    className={cn(
                                        'flex h-16 flex-col items-center justify-center gap-1 text-xs font-medium text-muted-foreground transition-colors',
                                        active && 'text-primary',
                                    )}
                                >
                                    <item.icon
                                        className={cn(
                                            'size-6 transition-transform duration-200',
                                            active && 'scale-110',
                                        )}
                                    />
                                    {item.title}
                                </Link>
                            </li>
                        );
                    })}
                </ul>
            </nav>
        </div>
    );
}
