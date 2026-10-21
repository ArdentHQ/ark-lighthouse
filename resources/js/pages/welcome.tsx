import { Head } from '@inertiajs/react';
import { ClaimDelegateSteps } from '@/components/home/claim-delegate-steps';
import { HomeHero } from '@/components/home/home-hero';

export default function Welcome() {
    return (
        <>
            <Head title="Delegates" />
            <div className="flex flex-col gap-6 md:gap-8">
                <HomeHero />
                <ClaimDelegateSteps />
            </div>
        </>
    );
}
