import { Eye } from 'lucide-react';
import type { ComponentPropsWithoutRef } from 'react';
import { useState } from 'react';
import ViewOffIcon from '@/../images/icons/view-off.svg?react';
import { cn } from '@/lib/utils';

type LoginPasswordInputProperties = Omit<
    ComponentPropsWithoutRef<'input'>,
    'type'
>;

export function LoginPasswordInput({
    className,
    ...props
}: LoginPasswordInputProperties) {
    const [isVisible, setIsVisible] = useState(false);

    return (
        <div className="group/password relative">
            <input
                type={isVisible ? 'text' : 'password'}
                className={cn(
                    'pr-11 group-hover/password:border-blue-400 group-hover/password:ring-3 group-hover/password:ring-gray-200',
                    className,
                )}
                {...props}
            />
            <button
                type="button"
                onClick={() => setIsVisible((visible) => !visible)}
                aria-label="Show password"
                aria-pressed={isVisible}
                className="absolute top-1/2 right-1.5 flex -translate-y-1/2 cursor-pointer rounded p-1 text-blue-gray-300 outline-none transition-default hover:bg-gray-300 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50 sm:right-2.5"
            >
                <span className="flex size-4 items-center justify-center">
                    {isVisible ? (
                        <Eye
                            aria-hidden="true"
                            className="size-4"
                            strokeWidth={1.6}
                        />
                    ) : (
                        <ViewOffIcon aria-hidden="true" />
                    )}
                </span>
            </button>
        </div>
    );
}
