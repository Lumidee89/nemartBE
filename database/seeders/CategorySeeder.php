<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** The ten required primary categories and their subcategories (PRD §5.1). */
class CategorySeeder extends Seeder
{
    public const CATEGORIES = [
        ['CCTV & Video Surveillance', 'cctv', 'STANDARD', 'Professional surveillance cameras, recorders and video management.', [
            'IP Cameras', 'Analog Cameras', 'PTZ Cameras', 'Thermal Cameras', 'NVR / DVR', 'Video Management Systems', 'Monitors', 'Storage Systems', 'PoE Switches', 'CCTV Accessories',
        ]],
        ['Drones & Unmanned Aerial Technology', 'drones', 'RESTRICTED', 'Enterprise, inspection and surveillance drones with payloads and ground control.', [
            'Commercial & Enterprise Drones', 'Surveillance Drones', 'Thermal Drones', 'Aerial Photography Drones', 'Payloads', 'Drone Batteries', 'Charging Systems', 'Ground Control Stations', 'Spare Parts', 'Drone Software',
        ]],
        ['Access Control & Intrusion Detection', 'access-control', 'STANDARD', 'Biometrics, smart locks, alarms and intercom systems.', [
            'Biometric Readers', 'Smart Locks', 'Electronic Access Control', 'Intruder Alarms', 'Motion Sensors', 'Intercoms', 'Access Accessories',
        ]],
        ['Perimeter & Physical Security', 'perimeter-security', 'STANDARD', 'Electric fences, barriers, gates and screening equipment.', [
            'Electric Fences', 'Perimeter Detection', 'Barriers & Bollards', 'Automated Gates', 'Walk-through Metal Detectors', 'Screening Equipment',
        ]],
        ['Tracking & Fleet Technology', 'tracking-fleet', 'STANDARD', 'GPS tracking, fleet monitoring and dash cameras.', [
            'GPS Vehicle Trackers', 'Fleet Monitoring', 'Dash Cameras', 'Asset Trackers', 'Vehicle Immobilizers', 'Tracking Accessories',
        ]],
        ['Networking & IT Infrastructure', 'networking', 'STANDARD', 'Routers, switches, servers, wireless and data centre equipment.', [
            'Routers', 'Switches', 'Servers', 'Storage', 'Wireless Access Points', 'Fiber Equipment', 'Data Centre', 'Cybersecurity Hardware',
        ]],
        ['Industrial Automation & Engineering', 'industrial-automation', 'STANDARD', 'PLCs, industrial sensors, robotics and control equipment.', [
            'PLCs & Controllers', 'Industrial Sensors', 'Robotics Components', 'Monitoring Instruments', 'Electrical & Control',
        ]],
        ['Power, Solar & Smart Technology', 'power-solar', 'STANDARD', 'Solar security, inverters, batteries, UPS and smart home.', [
            'Solar Security Systems', 'Inverters', 'Batteries', 'UPS', 'Smart Home Devices', 'Energy Monitoring',
        ]],
        ['Personal Protective & Ballistic Equipment', 'protective-ballistic', 'CONTROLLED', 'Ballistic protection and PPE — subject to licensing and End-User Certificate checks.', [
            'Ballistic Vests', 'Plates & Carriers', 'Ballistic Helmets', 'Shields', 'Protective Clothing', 'Gloves & Boots', 'Eye & Face Protection', 'Respiratory Protection', 'Hearing Protection',
        ]],
        ['Non-Lethal & Less-Lethal Equipment', 'non-lethal', 'CONTROLLED', 'Security support equipment — available to verified institutional buyers only.', [
            'Personal Defence & Restraint', 'Crowd Management', 'Threat Detection', 'Checkpoint Equipment', 'Communications', 'Search & Rescue', 'Specialist Support',
        ]],
    ];

    public const ICONS = [
        'cctv' => 'cctv', 'drones' => 'plane', 'access-control' => 'fingerprint', 'perimeter-security' => 'fence',
        'tracking-fleet' => 'map-pin', 'networking' => 'network', 'industrial-automation' => 'cpu',
        'power-solar' => 'sun', 'protective-ballistic' => 'shield', 'non-lethal' => 'siren',
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $i => [$name, $slug, $class, $description, $children]) {
            $parent = Category::query()->updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'description' => $description,
                'regulatory_class' => $class,
                'icon' => self::ICONS[$slug],
                'sort_order' => $i + 1,
                'is_active' => true,
            ]);

            foreach ($children as $j => $child) {
                Category::query()->updateOrCreate(['slug' => $slug.'-'.Str::slug($child)], [
                    'parent_id' => $parent->id,
                    'name' => $child,
                    'regulatory_class' => $class,
                    'sort_order' => $j + 1,
                    'is_active' => true,
                ]);
            }
        }
    }
}
