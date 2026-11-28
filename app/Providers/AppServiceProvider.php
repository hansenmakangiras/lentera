<?php

declare(strict_types=1);

namespace App\Providers;

use App\Enums\UserRole;
use App\Http\Responses\LoginResponse;
use App\Models\User;
use App\Policies\ActivityPolicy;
use App\Policies\RolePolicy;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Filament\Forms\Components\Field;
use Filament\Infolists\Components\Entry;
use Filament\Support\Components\Component;
use Filament\Support\Concerns\Configurable;
use Filament\Support\Facades\FilamentView;
use Filament\Tables\Columns\Column;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
    }

    public function boot(): void
    {
        Carbon::setLocale('id');
        CarbonImmutable::setLocale('id');
        date_default_timezone_set('Asia/Makassar');

        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);

        Gate::before(function ($user, string $ability): ?bool {
            if ($user instanceof User && $user->hasRole(UserRole::Superadmin->value)) {
                return true;
            }

            return null;
        });

        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            static fn (): HtmlString => new HtmlString(
                '<link rel="preconnect" href="https://fonts.bunny.net">'."\n"
                .'<link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|plus-jakarta-sans:500,600,700,800&display=swap" rel="stylesheet">'."\n"
                .'<link rel="icon" type="image/png" href="'.e(asset('images/logo2-light-fav.png')).'" media="(prefers-color-scheme: light)">'."\n"
                .'<link rel="icon" type="image/png" href="'.e(asset('images/logo2-dark-fav.png')).'" media="(prefers-color-scheme: dark)">'
            ),
        );

        $this->configureTable();
        $this->translatableComponents();
    }

    private function translatableComponents(): void
    {
        foreach ([Field::class, BaseFilter::class, Column::class, Entry::class] as $component) {
            /* @var Configurable $component */
            $component::configureUsing(function (Component $translatable): void {
                /** @phpstan-ignore method.notFound */
                $translatable->translateLabel();
            });
        }
    }

    private function configureTable(): void
    {
        Table::configureUsing(function (Table $table): void {
            $table->striped()
                ->lazyLoaded();
        });
    }
}
