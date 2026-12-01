<?php

namespace Database\Seeders;

use App\Enums\AvailabilityStatus;
use App\Enums\ComplianceStatus;
use App\Enums\InventoryMovementType;
use App\Enums\PublicationStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Demo catalogue for development and UI work. Not for production.
 */
class CatalogueDemoSeeder extends Seeder
{
    private const BRANDS = ['Hikvision', 'Dahua', 'Axis', 'DJI', 'Autel Robotics', 'ZKTeco', 'Suprema', 'Nemtek', 'Teltonika', 'Cisco', 'Ubiquiti', 'MikroTik', 'Siemens', 'Schneider Electric', 'Victron Energy', 'APC', 'Point Blank', 'Motorola Solutions', 'Garrett'];

    /**
     * [name, subcategory slug, brand, model, price, opts]
     * opts: source, stock, lead, featured, badge, reg (STANDARD|RESTRICTED|CONTROLLED), compliance, desc, specs, warranty
     */
    private function products(): array
    {
        return [
            ['Falcon X7 Pro Enterprise Drone', 'drones-commercial-enterprise-drones', 'DJI', 'Mavic 3E', 2850000, ['stock' => 6, 'featured' => true, 'badge' => 'Most Popular', 'reg' => 'RESTRICTED', 'compliance' => 'APPROVED', 'warranty' => 12,
                'desc' => '45-minute flight time, 4/3 CMOS wide camera with mechanical shutter and 56× hybrid zoom for mapping and inspection.',
                'specs' => [['Flight', 'Max Flight Time', '45', 'min'], ['Camera', 'Sensor', '4/3 CMOS 20MP'], ['Flight', 'Max Range', '15', 'km'], ['Safety', 'Obstacle Sensing', 'Omnidirectional']]]],
            ['Falcon Mini SE Inspection Drone', 'drones-aerial-photography-drones', 'DJI', 'Mini 4 Pro', 1150000, ['stock' => 14, 'featured' => true, 'badge' => 'Beginner', 'reg' => 'RESTRICTED', 'compliance' => 'APPROVED', 'warranty' => 12,
                'desc' => 'Sub-250g drone with 4K/60fps HDR video and tri-directional obstacle sensing. Lightweight. Easy to fly.',
                'specs' => [['Flight', 'Max Flight Time', '34', 'min'], ['Camera', 'Video', '4K/60fps HDR'], ['Flight', 'Weight', '249', 'g']]]],
            ['Falcon Thermal 640T', 'drones-thermal-drones', 'Autel Robotics', 'EVO Max 4T', 6400000, ['source' => 'THIRD_PARTY_SOURCED', 'stock' => 0, 'lead' => 21, 'featured' => true, 'badge' => 'Professional', 'reg' => 'RESTRICTED', 'compliance' => 'APPROVED', 'warranty' => 12,
                'desc' => '640×512 radiometric thermal, 10× optical zoom and laser rangefinder for search and rescue and perimeter patrol.',
                'specs' => [['Thermal', 'Resolution', '640×512'], ['Camera', 'Zoom', '10× optical'], ['Flight', 'Max Flight Time', '42', 'min'], ['Rating', 'Ingress', 'IP43']]]],
            ['Falcon Cinema 4K Survey Kit', 'drones-commercial-enterprise-drones', 'DJI', 'Matrice 350 RTK', 9900000, ['source' => 'THIRD_PARTY_SOURCED', 'stock' => 0, 'lead' => 30, 'badge' => 'Advanced', 'reg' => 'RESTRICTED', 'compliance' => 'PENDING_REVIEW', 'warranty' => 12,
                'desc' => 'Heavy-lift enterprise platform with RTK positioning, 55-minute endurance and multi-payload support.',
                'specs' => [['Flight', 'Max Flight Time', '55', 'min'], ['Positioning', 'RTK', 'Yes'], ['Rating', 'Ingress', 'IP55']]]],
            ['TB60 Intelligent Flight Battery', 'drones-drone-batteries', 'DJI', 'TB60', 520000, ['stock' => 22, 'reg' => 'STANDARD', 'warranty' => 6,
                'desc' => '5880 mAh hot-swappable battery with self-heating for low-temperature operation.',
                'specs' => [['Power', 'Capacity', '5880', 'mAh'], ['Power', 'Voltage', '52.8', 'V']]]],

            ['4MP ColorVu Turret IP Camera', 'cctv-ip-cameras', 'Hikvision', 'DS-2CD2347G2-LU', 98500, ['stock' => 120, 'featured' => true, 'badge' => 'Best Seller', 'warranty' => 24,
                'desc' => '24/7 colour imaging with F1.0 aperture, built-in mic and AcuSense human/vehicle classification.',
                'specs' => [['Imaging', 'Resolution', '4', 'MP'], ['Imaging', 'Lens', '2.8', 'mm'], ['Rating', 'Ingress', 'IP67'], ['Power', 'PoE', '802.3af']]]],
            ['25× Starlight PTZ Network Camera', 'cctv-ptz-cameras', 'Dahua', 'SD49425XB-HNR', 685000, ['stock' => 9, 'warranty' => 24,
                'desc' => '4MP 25× optical zoom PTZ with 100m IR and auto-tracking.',
                'specs' => [['Imaging', 'Zoom', '25× optical'], ['Imaging', 'IR Range', '100', 'm'], ['Rating', 'Ingress', 'IP66']]]],
            ['Bi-Spectrum Thermal Bullet Camera', 'cctv-thermal-cameras', 'Hikvision', 'DS-2TD2637-10/QY', 1450000, ['stock' => 3, 'warranty' => 24,
                'desc' => 'Thermal + optical bi-spectrum with fire and temperature anomaly detection.',
                'specs' => [['Thermal', 'Resolution', '384×288'], ['Detection', 'Fire Detection', 'Yes']]]],
            ['32-Channel 4K Network Video Recorder', 'cctv-nvr-dvr', 'Hikvision', 'DS-7732NI-M4', 412000, ['stock' => 18, 'warranty' => 24,
                'desc' => 'Up to 32 IP cameras at 4K, 4 SATA bays and 256 Mbps incoming bandwidth.',
                'specs' => [['Recording', 'Channels', '32'], ['Storage', 'SATA Bays', '4'], ['Recording', 'Max Resolution', '12MP']]]],
            ['AXIS Q1656 Box Camera', 'cctv-ip-cameras', 'Axis', 'Q1656', 1180000, ['source' => 'THIRD_PARTY_SOURCED', 'stock' => 0, 'lead' => 14, 'warranty' => 36,
                'desc' => '4MP box camera with deep-learning analytics and Lightfinder 2.0.',
                'specs' => [['Imaging', 'Resolution', '4', 'MP'], ['Analytics', 'Deep Learning', 'Yes']]]],

            ['SpeedFace V5L Face & Palm Terminal', 'access-control-biometric-readers', 'ZKTeco', 'SpeedFace-V5L', 285000, ['stock' => 35, 'featured' => true, 'warranty' => 12,
                'desc' => 'Touchless visible-light facial and palm recognition with mask detection.',
                'specs' => [['Capacity', 'Faces', '6000'], ['Capacity', 'Palms', '3000'], ['Interface', 'Comms', 'TCP/IP, Wi-Fi']]]],
            ['BioStation 3 Access Terminal', 'access-control-biometric-readers', 'Suprema', 'BS3-DB', 540000, ['stock' => 4, 'warranty' => 36,
                'desc' => 'Compact face recognition terminal with mobile access and VoIP intercom.',
                'specs' => [['Capacity', 'Users', '50000'], ['Rating', 'Ingress', 'IP65']]]],
            ['Wireless Intruder Alarm Kit', 'access-control-intruder-alarms', 'Hikvision', 'AX PRO Kit', 215000, ['stock' => 40, 'warranty' => 24,
                'desc' => 'Hub, PIR, door contact, siren and keyfob with app-based arming.',
                'specs' => [['Wireless', 'Range', '1600', 'm'], ['Power', 'Battery Backup', '12', 'h']]]],

            ['Nemtek Druid 21 Energizer', 'perimeter-security-electric-fences', 'Nemtek', 'Druid 21LCD', 365000, ['stock' => 25, 'featured' => true, 'badge' => 'Local Favourite', 'warranty' => 24,
                'desc' => 'Dual-zone 10-joule energizer with LCD status and remote monitoring.',
                'specs' => [['Output', 'Energy', '10', 'J'], ['Zones', 'Zones', '2']]]],
            ['Garrett PD 6500i Walk-Through Detector', 'perimeter-security-walk-through-metal-detectors', 'Garrett', 'PD 6500i', 8900000, ['source' => 'THIRD_PARTY_SOURCED', 'stock' => 0, 'lead' => 28, 'warranty' => 24,
                'desc' => '33 pinpoint zones with multi-dimensional coverage for high-throughput screening.',
                'specs' => [['Detection', 'Zones', '33'], ['Throughput', 'People / min', '60']]]],

            ['FMC130 4G Vehicle Tracker', 'tracking-fleet-gps-vehicle-trackers', 'Teltonika', 'FMC130', 68000, ['stock' => 200, 'warranty' => 12,
                'desc' => '4G LTE Cat 1 tracker with GNSS, Bluetooth and CAN-bus data reading.',
                'specs' => [['Network', 'Connectivity', 'LTE Cat 1'], ['Inputs', 'Digital Inputs', '4']]]],
            ['Dual-Lens AI Dash Camera', 'tracking-fleet-dash-cameras', 'Hikvision', 'AE-DC8322', 145000, ['stock' => 3, 'warranty' => 12,
                'desc' => 'Road + cabin cameras with driver fatigue detection and 4G live view.',
                'specs' => [['Imaging', 'Resolution', '1080p'], ['AI', 'DMS', 'Yes']]]],

            ['Catalyst 9200 48-Port PoE+ Switch', 'networking-switches', 'Cisco', 'C9200-48P-4G', 3150000, ['source' => 'THIRD_PARTY_SOURCED', 'stock' => 0, 'lead' => 10, 'warranty' => 12,
                'desc' => 'Enterprise access switch with 740W PoE+ budget and 4× 1G uplinks.',
                'specs' => [['Ports', 'Ports', '48 × 1G PoE+'], ['Power', 'PoE Budget', '740', 'W']]]],
            ['UniFi U7 Pro Access Point', 'networking-wireless-access-points', 'Ubiquiti', 'U7-Pro', 295000, ['stock' => 60, 'featured' => true, 'badge' => 'New', 'warranty' => 12,
                'desc' => 'Wi-Fi 7 tri-band access point with 6 GHz support and 2.5 GbE uplink.',
                'specs' => [['Wireless', 'Standard', 'Wi-Fi 7'], ['Ports', 'Uplink', '2.5 GbE']]]],
            ['CCR2004 Cloud Core Router', 'networking-routers', 'MikroTik', 'CCR2004-16G-2S+', 520000, ['stock' => 12, 'warranty' => 12,
                'desc' => '16× Gigabit and 2× SFP+ router for ISP and enterprise edge.',
                'specs' => [['Ports', 'Ethernet', '16 × 1G'], ['Ports', 'SFP+', '2']]]],

            ['SIMATIC S7-1200 CPU 1214C', 'industrial-automation-plcs-controllers', 'Siemens', '6ES7214-1AG40-0XB0', 485000, ['stock' => 8, 'warranty' => 12,
                'desc' => 'Compact PLC with 14 DI / 10 DO / 2 AI and integrated PROFINET.',
                'specs' => [['I/O', 'Digital Inputs', '14'], ['I/O', 'Digital Outputs', '10'], ['Comms', 'Interface', 'PROFINET']]]],

            ['MultiPlus-II 48/5000 Inverter', 'power-solar-inverters', 'Victron Energy', 'MultiPlus-II 48/5000', 2350000, ['stock' => 7, 'featured' => true, 'warranty' => 60,
                'desc' => '5kVA inverter/charger with UPS function and grid-parallel capability.',
                'specs' => [['Power', 'Continuous', '4000', 'W'], ['Power', 'Battery', '48', 'V']]]],
            ['Smart-UPS 3000VA', 'power-solar-ups', 'APC', 'SMT3000IC', 1650000, ['stock' => 5, 'warranty' => 24,
                'desc' => 'Line-interactive UPS with pure sine wave output and SmartConnect cloud monitoring.',
                'specs' => [['Power', 'Capacity', '3000', 'VA'], ['Power', 'Output', 'Sine wave']]]],

            ['Level IIIA Concealable Vest', 'protective-ballistic-ballistic-vests', 'Point Blank', 'Alpha Elite', 1250000, ['stock' => 10, 'reg' => 'CONTROLLED', 'compliance' => 'APPROVED', 'warranty' => 60,
                'desc' => 'NIJ 0101.06 Level IIIA concealable carrier. Sold to verified institutional buyers with End-User Certificate.',
                'specs' => [['Protection', 'NIJ Level', 'IIIA'], ['Material', 'Panel', 'Aramid']]]],
            ['High-Cut Ballistic Helmet', 'protective-ballistic-ballistic-helmets', 'Point Blank', 'Paraclete HC', 980000, ['stock' => 0, 'lead' => 45, 'source' => 'THIRD_PARTY_SOURCED', 'reg' => 'CONTROLLED', 'compliance' => 'PENDING_REVIEW', 'warranty' => 60,
                'desc' => 'Level IIIA high-cut helmet with NVG shroud and side rails.',
                'specs' => [['Protection', 'NIJ Level', 'IIIA']]]],
            ['APX N70 Two-Way Radio', 'non-lethal-communications', 'Motorola Solutions', 'APX N70', 2100000, ['stock' => 6, 'reg' => 'RESTRICTED', 'compliance' => 'APPROVED', 'warranty' => 24,
                'desc' => 'P25 rugged portable radio with large display and Wi-Fi programming. Licensing required.',
                'specs' => [['Radio', 'Standard', 'P25'], ['Rating', 'Ingress', 'IP68']]]],
        ];
    }

    public function run(): void
    {
        $actor = User::query()->where('email', 'inventory.manager@nemart.test')->first();
        $inventory = app(InventoryService::class);

        foreach (self::BRANDS as $name) {
            Brand::query()->updateOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'is_active' => true]);
        }

        $supplier = Supplier::query()->updateOrCreate(['name' => 'West Africa Security Distribution Ltd'], [
            'contact_name' => 'Procurement Desk', 'email' => 'sales@wasd.example', 'phone' => '+2349000000000',
            'address' => 'Victoria Island, Lagos', 'is_verified' => true, 'verified_at' => now(),
        ]);

        foreach ($this->products() as $i => [$name, $catSlug, $brand, $model, $price, $o]) {
            $category = Category::query()->where('slug', $catSlug)->firstOrFail();
            $source = $o['source'] ?? 'NEMTEK_OWNED';

            $product = Product::query()->firstOrNew(['sku' => 'NM-'.str_pad((string) ($i + 1001), 5, '0', STR_PAD_LEFT)]);
            $product->fill([
                'name' => $name,
                'slug' => Str::slug($name),
                'short_description' => Str::limit($o['desc'], 140),
                'description' => $o['desc'],
                'category_id' => $category->id,
                'brand_id' => Brand::query()->where('slug', Str::slug($brand))->value('id'),
                'model' => $model,
                'source' => $source,
                'supplier_id' => $source === 'THIRD_PARTY_SOURCED' ? $supplier->id : null,
                'fulfillment_method' => $source === 'THIRD_PARTY_SOURCED' ? 'PROCURE_THEN_SHIP' : 'NEMTEK_WAREHOUSE',
                'cost_price' => round($price * 0.78, 2),
                'price' => $price,
                'compare_at_price' => ($i % 5 === 0) ? round($price * 1.12, -3) : null,
                'currency' => 'NGN',
                'low_stock_threshold' => 5,
                'availability' => AvailabilityStatus::OUT_OF_STOCK,
                'lead_time_days' => $o['lead'] ?? null,
                'warranty_months' => $o['warranty'] ?? null,
                'warranty_terms' => isset($o['warranty']) ? "{$o['warranty']}-month manufacturer warranty, serviced by NEMTEK." : null,
                'regulatory_class' => $o['reg'] ?? 'STANDARD',
                'is_featured' => $o['featured'] ?? false,
                'badge' => $o['badge'] ?? null,
            ]);
            $product->forceFill([
                'compliance_status' => isset($o['compliance']) ? $o['compliance'] : ComplianceStatus::NOT_REQUIRED->value,
                'publication_status' => PublicationStatus::PUBLISHED,
                'published_at' => now()->subDays(30 - $i),
                'rating_average' => [4.8, 4.5, 4.9, 4.2, 4.7][$i % 5],
                'rating_count' => 10 + ($i * 7) % 90,
                'created_by' => $actor?->id,
            ]);
            $product->save();

            if (isset($o['compliance']) && $o['compliance'] === 'PENDING_REVIEW') {
                $product->forceFill(['publication_status' => PublicationStatus::DRAFT])->save();
                $product->regulatoryDocuments()->firstOrCreate(['type' => 'IMPORT_PERMIT'], [
                    'title' => 'Import permit application', 'file_path' => 'compliance/demo-permit.pdf', 'status' => 'PENDING',
                ]);
            }

            if ($source === 'THIRD_PARTY_SOURCED') {
                $product->supplierProducts()->updateOrCreate(['supplier_id' => $supplier->id], [
                    'procurement_cost' => round($price * 0.78, 2), 'lead_time_days' => $o['lead'] ?? 14,
                    'image_use_authorized' => true, 'spec_use_authorized' => true, 'availability_verified_at' => now(),
                ]);
            }

            $product->specifications()->delete();
            foreach ($o['specs'] as $k => $spec) {
                $product->specifications()->create([
                    'group' => $spec[0], 'name' => $spec[1], 'value' => $spec[2], 'unit' => $spec[3] ?? null,
                    'is_filterable' => true, 'sort_order' => $k,
                ]);
            }

            if ($product->stock_quantity === 0 && ($o['stock'] ?? 0) > 0) {
                $inventory->record($product, InventoryMovementType::RECEIPT, $o['stock'], 'Opening stock', $actor);
            } else {
                $product->forceFill(['availability' => $product->deriveAvailability()])->save();
            }
        }
    }
}
