<?php

namespace Database\Seeders;

use App\Models\InvitationTemplate;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        SubscriptionPlan::updateOrCreate(['code' => 'free'], [
            'name' => 'Gratis', 'duration_days' => 7, 'duration_months' => 0,
            'template_limit' => 3, 'price' => 0, 'premium_templates' => false,
            'features' => ['Editor visual', '3 template gratis', 'Masa aktif 7 hari'], 'is_active' => true,
        ]);
        SubscriptionPlan::updateOrCreate(['code' => 'premium'], [
            'name' => 'Premium', 'duration_days' => 7, 'duration_months' => 9,
            'template_limit' => 999, 'price' => 0, 'premium_templates' => true,
            'features' => ['Semua template premium', 'Editor visual', 'Masa aktif 9 bulan'], 'is_active' => true,
        ]);
        $samples = [
            ['name' => 'Blush Romance', 'category' => 'floral', 'is_premium' => false],
            ['name' => 'Modern Minimal', 'category' => 'minimalist', 'is_premium' => false],
            ['name' => 'Classic Ivory', 'category' => 'classic', 'is_premium' => false],
            ['name' => 'Royal Burgundy', 'category' => 'luxury', 'is_premium' => true],
            ['name' => 'Golden Bloom', 'category' => 'floral', 'is_premium' => true],
            ['name' => 'Midnight Elegance', 'category' => 'modern', 'is_premium' => true],
        ];
        foreach ($samples as $sample) {
            $slug = Str::slug($sample['name']);
            InvitationTemplate::updateOrCreate(['slug' => $slug], [
                ...$sample, 'is_published' => true,
                'schema' => ['sections' => collect(['hero', 'couple', 'event', 'gallery', 'rsvp'])->map(fn ($type, $i) => ['id' => (string) ($i + 1), 'type' => $type, 'label' => ucfirst($type), 'visible' => true])->all()],
            ]);
        }
    }
}
