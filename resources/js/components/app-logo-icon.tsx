import type { ImgHTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

/** Logo resmi Kampung Inggris Batam (KIB). Sumber: public/images/kib-logo.png */
export default function AppLogoIcon({
    className,
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            src="/images/kib-logo-128.webp"
            alt="Logo KIB"
            width={128}
            height={128}
            decoding="async"
            {...props}
            className={cn('aspect-square shrink-0 object-contain', className)}
        />
    );
}
