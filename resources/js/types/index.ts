import { LucideIcon } from 'lucide-react';

export interface Auth {
    user: User | null;
    permissions: string[];
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavGroup {
    title: string;
    items: NavItem[];
}

export interface NavItem {
    title: string;
    url: string;
    icon?: LucideIcon | null;
    isActive?: boolean;
    permission?: string;
}

export interface NavCategory {
    name: string;
    slug: string;
    icon: string | null;
    regulatory_class: RegulatoryClass;
    children: { name: string; slug: string }[];
}

export interface SharedData {
    name: string;
    auth: Auth;
    cartCount: number;
    unreadNotifications: number;
    navCategories: NavCategory[];
    flash: { success?: string | null; error?: string | null };
    sidebarOpen: boolean;
    [key: string]: unknown;
}

export interface User {
    id: string;
    name: string;
    email: string;
    phone?: string | null;
    avatar?: string;
    is_staff: boolean;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
}

export type Availability = 'IN_STOCK' | 'LOW_STOCK' | 'AVAILABLE_ON_ORDER' | 'OUT_OF_STOCK' | 'UNVERIFIED' | 'DISCONTINUED';
export type RegulatoryClass = 'STANDARD' | 'RESTRICTED' | 'CONTROLLED';

export interface Option {
    value: string;
    label: string;
}

export interface Product {
    id: string;
    sku: string;
    name: string;
    slug: string;
    model: string | null;
    short_description: string | null;
    description?: string | null;
    price: string;
    compare_at_price: string | null;
    currency: string;
    availability: Availability;
    availability_label: string;
    stock_available: number | null;
    lead_time_days: number | null;
    source: 'NEMTEK_OWNED' | 'THIRD_PARTY_SOURCED';
    warranty_months: number | null;
    warranty_terms?: string | null;
    regulatory_class: RegulatoryClass;
    is_featured: boolean;
    badge: string | null;
    rating: { average: number; count: number };
    is_purchasable: boolean;
    purchase_blockers: string[];
    image?: string | null;
    images?: { url: string; alt: string | null; type: string }[];
    brand?: { id: string; name: string; slug: string } | null;
    category?: { id: string; name: string; slug: string } | null;
    specifications?: { group: string | null; name: string; value: string; unit: string | null }[];
}

export interface Paginated<T> {
    data: T[];
    links?: { first: string | null; last: string | null; prev: string | null; next: string | null };
    meta?: { current_page: number; last_page: number; total: number; from: number | null; to: number | null; links: PageLink[] };
    // Laravel paginator (non-resource) shape
    current_page?: number;
    last_page?: number;
    total?: number;
    from?: number | null;
    to?: number | null;
}

export interface PageLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface CartLine {
    id: string;
    quantity: number;
    unit_price: string;
    line_total: string;
    is_available: boolean;
    issues: string[];
    product: {
        id: string;
        name: string;
        slug: string;
        sku: string;
        brand: string | null;
        category: { name: string; slug: string } | null;
        image: string | null;
        availability: Availability;
        lead_time_days: number | null;
        max_quantity: number;
    };
}

export interface CartSummary {
    id: string;
    items: CartLine[];
    item_count: number;
    subtotal: string;
    currency: string;
    can_checkout: boolean;
}

export interface Address {
    id: string;
    label: string | null;
    recipient_name: string;
    phone: string;
    line1: string;
    line2: string | null;
    city: string;
    state: string;
    postal_code: string | null;
    country: string;
    is_default: boolean;
}

export interface OrderSummary {
    id: string;
    reference: string;
    status: string;
    status_label: string;
    payment_status: string;
    payment_status_label: string;
    currency: string;
    subtotal: string;
    delivery_fee: string;
    discount_total: string;
    promotion_code?: string | null;
    quotation_id?: string | null;
    total: string;
    refunded_total: string;
    item_count?: number;
    can_pay: boolean;
    can_cancel: boolean;
    reserved_until: string | null;
    requires_compliance_check: boolean;
    shipping_address: Partial<Address>;
    customer_notes: string | null;
    placed_at: string;
    paid_at: string | null;
    delivered_at: string | null;
    items?: {
        id: string;
        product_id: string;
        slug: string | null;
        image: string | null;
        category_slug: string | null;
        sku: string;
        name: string;
        unit_price: string;
        quantity: number;
        line_total: string;
        fulfillment_id: string | null;
    }[];
    shipments?: {
        id: string;
        reference: string;
        status: string;
        status_label: string;
        carrier: string | null;
        tracking_number: string | null;
        shipped_at: string | null;
        delivered_at: string | null;
    }[];
    timeline?: { status: string; label: string; at: string }[];
}
