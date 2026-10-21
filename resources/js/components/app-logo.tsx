import arkLogoMark from '@/../images/ark-logo-mark.svg';
import { cn } from '@/lib/utils';

type AppLogoProperties = {
    nameClassName?: string;
};

export default function AppLogo({ nameClassName }: AppLogoProperties) {
    return (
        <>
            <div className="flex aspect-square size-8 shrink-0 items-center rounded-[7px] bg-red-400 pl-[7.36px]">
                <img src={arkLogoMark} alt="" width={18.6363} height={16} />
            </div>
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
