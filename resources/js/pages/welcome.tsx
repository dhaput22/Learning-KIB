import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    BookOpen,
    CheckCircle2,
    GraduationCap,
    Headphones,
    Lightbulb,
    ListChecks,
    PlayCircle,
    Smartphone,
    TrendingUp,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';

type LevelInfo = {
    id: number;
    name: string;
    description: string | null;
    units: number;
    lessons: number;
};

const features: { icon: LucideIcon; title: string; text: string }[] = [
    {
        icon: BookOpen,
        title: 'Materi terstruktur',
        text: 'Lesson disusun per level dan unit, dari dasar sampai mahir.',
    },
    {
        icon: PlayCircle,
        title: 'Video & audio',
        text: 'Tonton penjelasan guru dan latih listening lengkap dengan transkrip.',
    },
    {
        icon: ListChecks,
        title: 'Kuis interaktif',
        text: 'Pilihan ganda, isian, menjodohkan, dan listening — langsung dinilai.',
    },
    {
        icon: Lightbulb,
        title: 'Pembahasan langsung',
        text: 'Setelah kuis, lihat jawaban yang benar beserta penjelasannya.',
    },
    {
        icon: TrendingUp,
        title: 'Progres tersimpan',
        text: 'Lanjutkan dari lesson terakhir dan pantau progres tiap unit.',
    },
    {
        icon: Smartphone,
        title: 'Ringan di HP',
        text: 'Bisa di-install di layar utama, hemat kuota, nyaman dipakai di mana saja.',
    },
];

const steps = [
    {
        title: 'Dapatkan akun',
        text: 'Akun dibuatkan oleh guru KIB sesuai level kamu.',
    },
    {
        title: 'Pelajari lesson',
        text: 'Baca, tonton, dan dengarkan materi — progres tersimpan otomatis.',
    },
    {
        title: 'Kerjakan kuis',
        text: 'Cek pemahamanmu, lalu lihat nilai dan pembahasannya.',
    },
];

const navLinks = [
    { href: '#fitur', label: 'Fitur' },
    { href: '#level', label: 'Level' },
    { href: '#cara-belajar', label: 'Cara belajar' },
];

export default function Welcome({ levels }: { levels: LevelInfo[] }) {
    const { auth } = usePage().props;
    const cta = auth.user
        ? { href: dashboard(), label: 'Lanjut belajar' }
        : { href: login(), label: 'Masuk untuk belajar' };

    return (
        <>
            <Head title="Belajar bahasa Inggris bersama KIB" />
            <div className="min-h-screen bg-background text-foreground">
                {/* ---------- Header ---------- */}
                <header className="sticky top-0 z-40 border-b bg-background/80 backdrop-blur supports-[backdrop-filter]:bg-background/70">
                    <div className="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                        <Link
                            href="/"
                            className="flex items-center"
                            aria-label="KIB English — beranda"
                        >
                            <AppLogo />
                        </Link>
                        <nav className="hidden items-center gap-7 text-sm font-medium text-muted-foreground md:flex">
                            {navLinks.map((item) => (
                                <a
                                    key={item.href}
                                    href={item.href}
                                    className="transition-colors hover:text-foreground"
                                >
                                    {item.label}
                                </a>
                            ))}
                        </nav>
                        <Button asChild>
                            <Link href={cta.href}>
                                {auth.user ? 'Ke beranda' : 'Masuk'}
                            </Link>
                        </Button>
                    </div>
                </header>

                <main>
                    {/* ---------- Hero ---------- */}
                    <section className="relative overflow-hidden">
                        <div
                            aria-hidden
                            className="pointer-events-none absolute -top-32 left-1/2 size-[36rem] -translate-x-1/2 rounded-full bg-primary/15 blur-3xl md:left-3/4"
                        />
                        <div className="relative mx-auto grid max-w-6xl items-center gap-12 px-4 pt-12 pb-16 sm:px-6 md:grid-cols-2 md:pt-20 md:pb-24">
                            <div className="animate-in duration-500 fade-in slide-in-from-bottom-4 motion-reduce:animate-none">
                                <span className="inline-flex items-center gap-2 rounded-full border bg-background px-3 py-1 text-xs font-medium text-muted-foreground">
                                    <GraduationCap className="size-3.5 text-primary" />
                                    Platform belajar siswa KIB
                                </span>
                                <h1 className="mt-5 text-4xl leading-tight font-bold tracking-tight text-balance sm:text-5xl">
                                    Belajar bahasa Inggris,{' '}
                                    <span className="text-primary">
                                        kapan saja
                                    </span>{' '}
                                    dan di mana saja.
                                </h1>
                                <p className="mt-5 max-w-xl text-lg leading-relaxed text-muted-foreground">
                                    Materi dari guru KIB, video dan latihan
                                    listening, serta kuis dengan pembahasan —
                                    semua dalam satu aplikasi yang ringan di HP.
                                </p>
                                <div className="mt-8 flex flex-col gap-3 sm:flex-row">
                                    <Button
                                        asChild
                                        size="lg"
                                        className="h-12 px-6 text-base"
                                    >
                                        <Link href={cta.href}>
                                            {cta.label}
                                            <ArrowRight />
                                        </Link>
                                    </Button>
                                    <Button
                                        asChild
                                        size="lg"
                                        variant="outline"
                                        className="h-12 px-6 text-base"
                                    >
                                        <a href="#cara-belajar">
                                            Lihat cara belajar
                                        </a>
                                    </Button>
                                </div>
                                {!auth.user && (
                                    <p className="mt-4 text-sm text-muted-foreground">
                                        Belum punya akun? Minta ke guru KIB
                                        kamu.
                                    </p>
                                )}
                            </div>

                            <PhonePreview />
                        </div>
                    </section>

                    {/* ---------- Fitur ---------- */}
                    <section
                        id="fitur"
                        className="scroll-mt-16 border-t bg-muted/40 py-16 md:py-24"
                    >
                        <div className="mx-auto max-w-6xl px-4 sm:px-6">
                            <SectionHeading
                                eyebrow="Fitur"
                                title="Semua yang kamu butuhkan untuk belajar"
                                text="Dirancang supaya belajar di luar kelas tetap terarah dan menyenangkan."
                            />
                            <ul className="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                {features.map(({ icon: Icon, title, text }) => (
                                    <li
                                        key={title}
                                        className="rounded-2xl border bg-card p-6 transition-transform duration-200 hover:-translate-y-0.5 motion-reduce:transition-none"
                                    >
                                        <div className="flex size-11 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                            <Icon className="size-5" />
                                        </div>
                                        <h3 className="mt-4 font-semibold">
                                            {title}
                                        </h3>
                                        <p className="mt-1.5 text-sm leading-relaxed text-muted-foreground">
                                            {text}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </section>

                    {/* ---------- Level ---------- */}
                    {levels.length > 0 && (
                        <section
                            id="level"
                            className="scroll-mt-16 py-16 md:py-24"
                        >
                            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                                <SectionHeading
                                    eyebrow="Level"
                                    title="Belajar sesuai kemampuanmu"
                                    text="Setiap siswa belajar di level yang ditentukan guru, lalu naik bertahap."
                                />
                                <ol className="mt-12 grid gap-4 md:grid-cols-3">
                                    {levels.map((level, i) => (
                                        <li
                                            key={level.id}
                                            className="flex flex-col rounded-2xl border bg-card p-6"
                                        >
                                            <span className="text-sm font-semibold text-primary">
                                                Level {i + 1}
                                            </span>
                                            <h3 className="mt-1 text-xl font-bold">
                                                {level.name}
                                            </h3>
                                            {level.description && (
                                                <p className="mt-2 text-sm leading-relaxed text-muted-foreground">
                                                    {level.description}
                                                </p>
                                            )}
                                            <p className="mt-auto pt-5 text-sm font-medium text-muted-foreground">
                                                {level.lessons > 0
                                                    ? `${level.units} unit · ${level.lessons} lesson`
                                                    : 'Materi segera hadir'}
                                            </p>
                                        </li>
                                    ))}
                                </ol>
                            </div>
                        </section>
                    )}

                    {/* ---------- Cara belajar ---------- */}
                    <section
                        id="cara-belajar"
                        className="scroll-mt-16 border-t bg-muted/40 py-16 md:py-24"
                    >
                        <div className="mx-auto max-w-6xl px-4 sm:px-6">
                            <SectionHeading
                                eyebrow="Cara belajar"
                                title="Mulai dalam 3 langkah"
                            />
                            <ol className="mt-12 grid gap-8 md:grid-cols-3">
                                {steps.map((step, i) => (
                                    <li key={step.title} className="flex gap-4">
                                        <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary font-bold text-primary-foreground">
                                            {i + 1}
                                        </span>
                                        <div>
                                            <h3 className="font-semibold">
                                                {step.title}
                                            </h3>
                                            <p className="mt-1 text-sm leading-relaxed text-muted-foreground">
                                                {step.text}
                                            </p>
                                        </div>
                                    </li>
                                ))}
                            </ol>
                        </div>
                    </section>

                    {/* ---------- CTA ---------- */}
                    <section className="py-16 md:py-24">
                        <div className="mx-auto max-w-6xl px-4 sm:px-6">
                            <div className="relative overflow-hidden rounded-3xl bg-primary px-6 py-12 text-center text-primary-foreground sm:px-12 md:py-16">
                                <div
                                    aria-hidden
                                    className="pointer-events-none absolute -right-20 -bottom-24 size-72 rounded-full bg-white/10"
                                />
                                <h2 className="relative text-3xl font-bold tracking-tight text-balance">
                                    Siap mulai belajar hari ini?
                                </h2>
                                <p className="relative mx-auto mt-3 max-w-lg text-primary-foreground/85">
                                    Masuk dengan akun dari guru KIB dan
                                    lanjutkan lesson pertamamu.
                                </p>
                                <Button
                                    asChild
                                    size="lg"
                                    className="relative mt-8 h-12 bg-white px-6 text-base text-primary hover:bg-white/90"
                                >
                                    <Link href={cta.href}>
                                        {cta.label}
                                        <ArrowRight />
                                    </Link>
                                </Button>
                            </div>
                            <p className="mt-8 text-center text-sm text-muted-foreground">
                                Guru KIB?{' '}
                                <a
                                    href="/admin"
                                    className="font-medium text-primary underline-offset-4 hover:underline"
                                >
                                    Masuk ke panel guru
                                </a>
                            </p>
                        </div>
                    </section>
                </main>

                <footer className="border-t">
                    <div className="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 px-4 py-8 text-sm text-muted-foreground sm:flex-row sm:px-6">
                        <div className="flex items-center text-foreground">
                            <AppLogo />
                        </div>
                        <p>
                            © {new Date().getFullYear()} KIB English. Les bahasa
                            Inggris.
                        </p>
                    </div>
                </footer>
            </div>
        </>
    );
}

function SectionHeading({
    eyebrow,
    title,
    text,
}: {
    eyebrow: string;
    title: string;
    text?: string;
}) {
    return (
        <div className="mx-auto max-w-2xl text-center">
            <p className="text-sm font-semibold tracking-wide text-primary uppercase">
                {eyebrow}
            </p>
            <h2 className="mt-2 text-3xl font-bold tracking-tight text-balance">
                {title}
            </h2>
            {text && <p className="mt-3 text-muted-foreground">{text}</p>}
        </div>
    );
}

/** Ilustrasi tampilan aplikasi di HP (dekoratif, tanpa gambar supaya ringan). */
function PhonePreview() {
    return (
        <div
            aria-hidden
            className="mx-auto w-full max-w-[290px] animate-in delay-150 duration-700 fill-mode-both fade-in slide-in-from-bottom-6 motion-reduce:animate-none"
        >
            <div className="rounded-[2.5rem] border-[10px] border-foreground/90 bg-background p-4 shadow-2xl shadow-primary/20">
                <div className="mx-auto mb-4 h-1.5 w-16 rounded-full bg-foreground/15" />
                <p className="text-xs text-muted-foreground">Selamat pagi,</p>
                <p className="text-lg font-bold">Siswa KIB 👋</p>

                <div className="mt-4 rounded-2xl bg-primary p-4 text-primary-foreground">
                    <p className="text-xs opacity-80">Level Beginner</p>
                    <p className="mt-1 font-semibold">Saying hello</p>
                    <div className="mt-3 h-2 overflow-hidden rounded-full bg-white/25">
                        <div className="h-full w-2/3 rounded-full bg-white" />
                    </div>
                    <div className="mt-3 flex h-9 items-center justify-center rounded-lg bg-white text-sm font-semibold text-primary">
                        Lanjutkan belajar
                    </div>
                </div>

                <div className="mt-4 space-y-2">
                    <PreviewRow
                        icon={PlayCircle}
                        label="Video: Greetings"
                        done
                    />
                    <PreviewRow
                        icon={Headphones}
                        label="Listening practice"
                        done
                    />
                    <PreviewRow icon={ListChecks} label="Kuis Unit 1" />
                </div>
            </div>
        </div>
    );
}

function PreviewRow({
    icon: Icon,
    label,
    done = false,
}: {
    icon: LucideIcon;
    label: string;
    done?: boolean;
}) {
    return (
        <div className="flex items-center gap-3 rounded-xl border bg-card px-3 py-2.5 text-sm">
            <Icon className="size-4 text-primary" />
            <span className="flex-1 truncate">{label}</span>
            {done ? (
                <CheckCircle2 className="size-4 text-emerald-500" />
            ) : (
                <span className="rounded-full bg-primary/10 px-2 py-0.5 text-[11px] font-semibold text-primary">
                    Baru
                </span>
            )}
        </div>
    );
}
