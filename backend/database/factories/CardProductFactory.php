<?php

namespace Database\Factories;

use App\Models\CardNetwork;
use App\Models\CardProduct;
use App\Models\Issuer;
use App\Models\RewardProgramme;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<CardProduct> */
class CardProductFactory extends Factory
{
    protected $model = CardProduct::class;

    public function definition(): array
    {
        $name = 'Test Card '.Str::random(6);

        return [
            'issuer_id' => fn () => Issuer::firstOrCreate(['slug' => 'test-bank'], ['name' => 'Test Bank', 'is_demo' => true])->id,
            'card_network_id' => fn () => CardNetwork::firstOrCreate(['key' => 'visa'], ['name' => 'Visa'])->id,
            'reward_programme_id' => fn () => RewardProgramme::firstOrCreate(['slug' => 'test-points'], ['name' => 'Test Points', 'type' => 'card', 'reference_value_paise' => '25', 'is_demo' => true])->id,
            'name' => $name,
            'slug' => Str::slug($name),
            'status' => 'published',
            'annual_fee_paise' => 50000,
            'forex_markup_bps' => 350,
            'last_verified_at' => now()->subDays(5),
            'is_demo' => true,
        ];
    }
}
