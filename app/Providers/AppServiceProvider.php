<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\URL;
use App\Models\Service;
use App\Models\Review;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Routing\Route;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        
            // Autenticación Bearer (se registra ANTES de las APIs para que todas la compartan)
        Scramble::afterOpenApiGenerated(function (OpenApi $openApi) {
            $openApi->secure(SecurityScheme::http('bearer'));
        });

        // Una documentación por versión, cada una con su propia URL
        Scramble::registerApi('v1', [
            'api_path' => 'api/v1',
            'info' => ['version' => '1.0.0'],
        ])->expose(ui: 'docs/v1', document: 'docs/v1.json');

        Scramble::registerApi('v2', [
            'api_path' => 'api/v2',
            'info' => ['version' => '2.0.0'],
        ])->expose(ui: 'docs/v2', document: 'docs/v2.json');

        Scramble::ignoreDefaultRoutes();
        
        Gate::define('viewApiDocs', function (?User $user) {
            return true;
        });
        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            return (new MailMessage)
                ->subject('Restablece tu contraseña - HotelPro')
                ->view('emails.reset-password', [
                    'url' => $url,
                    'expire' => config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
                    'heroImage' => config('mail.hero_image'),
                ]);
        });

        Schema::defaultStringLength(191);

        // Compartir servicios y reseñas solo si las tablas ya existen en la base de datos
        if (Schema::hasTable('services')) {
            View::share('services', Service::take(4)->get());
        }

        if (Schema::hasTable('reviews')) {
            View::share('reviews', Review::where('is_approved', true)->latest()->take(3)->get());
        }

        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }
        RateLimiter::for('api', function (Request $request) {
        return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
    });

    // Límite estricto para el login: 5 intentos por minuto
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)
                ->by(strtolower((string) $request->input('email')) . '|' . $request->ip())
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'message' => 'Demasiados intentos de inicio de sesión. Intenta de nuevo en un minuto.',
                    ], 429, $headers);
                });
            });
        }


    
}
