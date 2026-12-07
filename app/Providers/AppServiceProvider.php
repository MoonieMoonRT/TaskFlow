<?php

namespace App\Providers;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! app()->isProduction());

        RateLimiter::for('login', function (Request $request): Limit {
            $email = Str::lower($request->string('email')->toString());

            return Limit::perMinute(5)->by(Str::transliterate($email.'|'.$request->ip()));
        });

        RateLimiter::for('sensitive', function (Request $request): Limit {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });

        View::composer('layouts.app', function ($view): void {
            $user = Auth::user();

            if ($user === null) {
                $view->with([
                    'unreadNotificationsCount' => 0,
                    'pendingInvitationsCount' => 0,
                ]);

                return;
            }

            $unreadNotificationsCount = $user->unreadNotifications()->count();
            $pendingInvitationsCount = Invitation::query()
                ->where('invitee_id', $user->id)
                ->where('status', InvitationStatus::Pending->value)
                ->where(function ($q): void {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->count();

            $view->with([
                'unreadNotificationsCount' => $unreadNotificationsCount,
                'pendingInvitationsCount' => $pendingInvitationsCount,
            ]);
        });
    }
}
