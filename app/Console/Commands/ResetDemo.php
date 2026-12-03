<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

#[Signature('demo:reset {--force : Run even when APP_DEMO is off}')]
#[Description('Wipe the database and reseed the demo data (live demo only)')]
class ResetDemo extends Command
{
    public function handle(): int
    {
        if (! config('app.demo') && ! $this->option('force')) {
            $this->error('demo:reset only runs with APP_DEMO=true. Use --force to run it anyway.');

            return self::FAILURE;
        }

        // Files visitors uploaded (hall photos, logos) go with the data.
        foreach (['halls', 'branding'] as $dir) {
            Storage::disk('public')->deleteDirectory($dir);
        }

        $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
        Cache::flush();

        $this->info('Demo data reset.');

        return self::SUCCESS;
    }
}
