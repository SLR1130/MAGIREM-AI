<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [\App\Http\Middleware\RejectInactiveAccount::class, \App\Http\Middleware\PreventSensitiveCaching::class]);
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'secure.auth' => \App\Http\Middleware\SecureAuth::class,
            'check.pending' => \App\Http\Middleware\CheckPendingRegistration::class,
            'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
            'community.consent' => \App\Http\Middleware\EnsureCommunityConsent::class,
            'community.participant' => \App\Http\Middleware\EnsureCommunityParticipant::class,
            'account.approved' => \App\Http\Middleware\EnsureApprovedAccount::class,
            'account.verification.reviewer' => \App\Http\Middleware\EnsureAccountVerificationReviewer::class,
        ]);
    })
    ->withSchedule(function (\Illuminate\Console\Scheduling\Schedule $schedule): void {
        // Daily aggregation at 23:59
        $schedule->command('emotion:aggregate-daily')->dailyAt('23:59');
        
        // Pattern detection at 00:15 (after aggregation)
        $schedule->command('emotion:detect-patterns')->dailyAt('00:15');

        $schedule->command('account-verification:purge-expired-documents')
            ->dailyAt('02:15')
            ->withoutOverlapping();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(function (Request $request, \Throwable $e): bool {
            return $request->expectsJson() || $request->is('api/*');
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() === 503 && !$request->expectsJson()) {
                $returnUrl = route('home');
                $referer = (string) $request->headers->get('referer', '');
                $parts = $referer !== '' ? parse_url($referer) : false;
                if (is_array($parts)
                    && isset($parts['host'], $parts['path'])
                    && strcasecmp((string) $parts['host'], $request->getHost()) === 0
                    && in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
                    && str_starts_with((string) $parts['path'], '/')
                    && !str_starts_with((string) $parts['path'], '//')
                    && !str_contains((string) $parts['path'], '\\')) {
                    $returnUrl = (string) $parts['path'];
                }

                return response()->view('errors.503', [
                    'retrySafeGet' => strtoupper($request->method()) === 'GET',
                    'returnUrl' => $returnUrl,
                ], 503, [
                    'Cache-Control' => 'no-store, private',
                    'Retry-After' => '5',
                    'X-Magirem-Recovery' => 'branded',
                ]);
            }

            if ($e->getStatusCode() !== 419) {
                return null;
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'code' => 'CSRF_TOKEN_MISMATCH',
                    'error' => 'Your session expired. Refresh the page or sign in again to continue.',
                ], 419, ['Cache-Control' => 'no-store, private']);
            }

            $returnPath = null;
            $referer = (string) $request->headers->get('referer', '');
            $parts = $referer !== '' ? parse_url($referer) : false;
            if (is_array($parts)
                && isset($parts['host'], $parts['path'])
                && strcasecmp((string) $parts['host'], $request->getHost()) === 0
                && in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
                && str_starts_with((string) $parts['path'], '/')
                && !str_starts_with((string) $parts['path'], '//')
                && !str_contains((string) $parts['path'], '\\')
                && !in_array((string) $parts['path'], ['/login', '/logout'], true)) {
                $returnPath = (string) $parts['path'];
            }

            if (\Illuminate\Support\Facades\Auth::guard()->check()) {
                if ($returnPath !== null) {
                    $sanitize = static function (array $values) use (&$sanitize): array {
                        $safe = [];
                        foreach ($values as $key => $value) {
                            if (preg_match('/password|passwd|token|secret|csrf|otp|pin|(^|_)code($|_)|verification.?code|api.?key|authorization|^_method$/i', (string) $key)) {
                                continue;
                            }
                            if (is_array($value)) {
                                $safe[$key] = $sanitize($value);
                            } elseif (is_scalar($value) || $value === null) {
                                $safe[$key] = $value;
                            }
                        }
                        return $safe;
                    };
                    $safeInput = $sanitize($request->input());
                    $encodedInput = json_encode($safeInput, JSON_INVALID_UTF8_SUBSTITUTE);
                    if (!is_string($encodedInput) || strlen($encodedInput) > 32768) {
                        $safeInput = [];
                    }

                    return redirect()->to($returnPath, 303)
                        ->withInput($safeInput)
                        ->with('success', 'Refreshing your session securely. Your request was not repeated; review the restored form and submit it again.');
                }

                return response()->view('errors.419', [
                    'returnUrl' => route('home'),
                    'signInUrl' => route('login'),
                    'authenticated' => true,
                ], 419, ['Cache-Control' => 'no-store, private']);
            }

            if ($returnPath !== null) {
                $request->session()->put('url.intended', $returnPath);
            }

            return redirect()->route('login')->with('recovery_notice', 'Your session has expired. Please sign in again.');
        });
    })->create();
