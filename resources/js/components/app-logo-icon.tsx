import type { ComponentPropsWithoutRef } from 'react';
import arkLogo from '@/../images/ark-logo.png';

export default function AppLogoIcon(props: ComponentPropsWithoutRef<'img'>) {
    return <img src={arkLogo} alt="" {...props} />;
}
