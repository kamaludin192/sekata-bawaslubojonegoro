<?php

namespace Database\Seeders;

use App\Actions\Auth\BootstrapMasterAction;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(BootstrapMasterAction::class)->execute();
    }
}
