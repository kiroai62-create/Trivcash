<?php

namespace App\Console\Commands;

use App\Models\CardProduct;
use App\Models\Issuer;
use App\Models\Merchant;
use App\Models\Offer;
use App\Models\RewardProgramme;
use App\Models\TransferRule;
use Database\Seeders\DemoCatalogueSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DemoData extends Command
{
    protected $signature = 'trivcash:demo {--remove : Delete all records flagged is_demo}';

    protected $description = 'Seed or remove the fictional, clearly labelled demo catalogue';

    public function handle(): int
    {
        if (! $this->option('remove')) {
            if (app()->isProduction()) {
                $this->error('Refusing to seed demo data in production.');

                return self::FAILURE;
            }
            $this->call('db:seed', ['--class' => DemoCatalogueSeeder::class]);

            return self::SUCCESS;
        }

        if (! $this->confirm('Delete all demo catalogue records and anything that references them (user cards on demo products, demo offers)?')) {
            return self::SUCCESS;
        }
        DB::transaction(function () {
            $products = CardProduct::where('is_demo', true)->pluck('id');
            DB::table('user_cards')->whereIn('card_product_id', $products)->delete();
            Offer::where('is_demo', true)->delete();
            TransferRule::where('is_demo', true)->delete();
            CardProduct::whereIn('id', $products)->delete();
            $programmes = RewardProgramme::where('is_demo', true)->pluck('id');
            DB::table('loyalty_accounts')->whereIn('reward_programme_id', $programmes)->delete();
            RewardProgramme::whereIn('id', $programmes)->delete();
            Merchant::where('is_demo', true)->delete();
            Issuer::where('is_demo', true)->delete();
        });
        $this->info('Demo data removed.');

        return self::SUCCESS;
    }
}
