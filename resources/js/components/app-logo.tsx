import AppLogoIcon from '@/components/app-logo-icon';
import { cn } from '@/lib/utils';

type AppLogoProperties = {
    nameClassName?: string;
};

export default function AppLogo({ nameClassName }: AppLogoProperties) {
    return (
        <>
            <AppLogoIcon className="size-8 shrink-0" width={32} height={32} />
            <div
                className={cn(
                    'grid flex-1 text-left text-base leading-6',
                    nameClassName,
                )}
            >
                <span className="truncate">
                    <span className="font-semibold">ARK</span>
                    <span className="font-medium">Lighthouse</span>
                </span>
            </div>
        </>
    );
}
