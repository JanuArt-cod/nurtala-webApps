<?php

namespace App\Providers;

use App\Domain\Quran\Contracts\QuranProvider;
use App\Domain\Quran\Validators\QuranDataValidator;
use App\Domain\Shared\Http\SafeExternalHttpClient;
use App\Domain\Worship\Contracts\DuaProvider;
use App\Domain\Worship\Contracts\PrayerScheduleProvider;
use App\Domain\Worship\Contracts\RamadanImsakiyahProvider;
use App\Domain\Worship\Validators\WorshipDataValidator;
use App\Infrastructure\Providers\EQuran\EQuranDoaAdapter;
use App\Infrastructure\Providers\EQuran\EQuranImsakiyahAdapter;
use App\Infrastructure\Providers\EQuran\EQuranPrayerAdapter;
use App\Infrastructure\Providers\EQuran\EQuranQuranV2Adapter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(QuranProvider::class, function ($app): QuranProvider {
            return new EQuranQuranV2Adapter(
                httpClient: $app->make(SafeExternalHttpClient::class),
                validator: $app->make(QuranDataValidator::class),
                config: (array) config('equran'),
            );
        });

        $this->app->singleton(DuaProvider::class, function ($app): DuaProvider {
            return new EQuranDoaAdapter(
                httpClient: $app->make(SafeExternalHttpClient::class),
                validator: $app->make(WorshipDataValidator::class),
                config: (array) config('equran'),
            );
        });

        $this->app->singleton(PrayerScheduleProvider::class, function ($app): PrayerScheduleProvider {
            return new EQuranPrayerAdapter(
                httpClient: $app->make(SafeExternalHttpClient::class),
                validator: $app->make(WorshipDataValidator::class),
                config: (array) config('equran'),
            );
        });

        $this->app->singleton(RamadanImsakiyahProvider::class, function ($app): RamadanImsakiyahProvider {
            return new EQuranImsakiyahAdapter(
                httpClient: $app->make(SafeExternalHttpClient::class),
                validator: $app->make(WorshipDataValidator::class),
                config: (array) config('equran'),
            );
        });
    }

    public function boot(): void
    {
        //
    }
}