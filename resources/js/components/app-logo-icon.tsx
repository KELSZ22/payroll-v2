import { ReceiptText } from 'lucide-react';
import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return <ReceiptText {...props} fill="none" strokeWidth={1.75} />;
}
