import { Cctv, Cpu, Fence, Fingerprint, LucideProps, MapPin, Network, Package, Plane, Shield, Siren, Sun } from 'lucide-react';

const ICONS: Record<string, React.ComponentType<LucideProps>> = {
    cctv: Cctv,
    plane: Plane,
    fingerprint: Fingerprint,
    fence: Fence,
    'map-pin': MapPin,
    network: Network,
    cpu: Cpu,
    sun: Sun,
    shield: Shield,
    siren: Siren,
};

/** Root-category slug → icon name, used when only a category slug is known. */
const SLUG_TO_ICON: Record<string, string> = {
    cctv: 'cctv',
    drones: 'plane',
    'access-control': 'fingerprint',
    'perimeter-security': 'fence',
    'tracking-fleet': 'map-pin',
    networking: 'network',
    'industrial-automation': 'cpu',
    'power-solar': 'sun',
    'protective-ballistic': 'shield',
    'non-lethal': 'siren',
};

export function iconForSlug(slug?: string | null): string | null {
    if (!slug) return null;
    const root = Object.keys(SLUG_TO_ICON).find((k) => slug === k || slug.startsWith(`${k}-`));
    return root ? SLUG_TO_ICON[root] : null;
}

export function CategoryIcon({ icon, ...props }: { icon?: string | null } & Omit<LucideProps, "name">) {
    const Icon = (icon && ICONS[icon]) || Package;
    return <Icon {...props} />;
}
