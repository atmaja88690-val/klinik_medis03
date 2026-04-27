# BSI Clinic — Middleware

> Semua middleware berada di `app/Http/Middleware/`

---

## `JwtAuthenticate.php`

```php
<?php

namespace App\Http\Middleware;

use App\Models\Patient;
use Closure;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\SignatureInvalidException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class JwtAuthenticate
{
    /**
     * Verifikasi JWT token dari header Authorization.
     * Token di-decode dan patient di-inject ke request.
     */
    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Token tidak ditemukan. Silakan login terlebih dahulu.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        try {
            $secret  = config('jwt.secret');
            $decoded = JWT::decode($token, new Key($secret, 'HS256'));

            // Ambil data patient dari database
            $patient = Patient::find($decoded->sub);

            if (!$patient || !$patient->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun tidak aktif atau tidak ditemukan.',
                ], Response::HTTP_UNAUTHORIZED);
            }

            // Inject patient ke request agar bisa diakses di controller
            $request->merge(['_patient' => $patient]);
            $request->setUserResolver(fn() => $patient);

            // Update last_login_at
            $patient->update(['last_login_at' => now()]);

        } catch (ExpiredException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Token sudah kedaluwarsa. Silakan login ulang.',
                'code'    => 'TOKEN_EXPIRED',
            ], Response::HTTP_UNAUTHORIZED);

        } catch (SignatureInvalidException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Token tidak valid.',
            ], Response::HTTP_UNAUTHORIZED);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Autentikasi gagal: ' . $e->getMessage(),
            ], Response::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }
}
```

---

## `AdminAuthenticate.php`

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminAuthenticate
{
    /**
     * Middleware untuk admin panel.
     * Redirect ke login jika belum login via session.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::guard('web')->check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('admin.login')
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        $user = Auth::guard('web')->user();

        if (!$user->is_active) {
            Auth::guard('web')->logout();
            return redirect()->route('admin.login')
                ->with('error', 'Akun Anda tidak aktif. Hubungi administrator.');
        }

        return $next($request);
    }
}
```

---

## `RoleMiddleware.php`

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Cek role user admin panel.
     * Penggunaan: Route::middleware(['auth:web', 'role:superadmin,admin'])
     *
     * @param string $roles Role yang diizinkan, dipisahkan koma
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = Auth::guard('web')->user();

        if (!$user) {
            return redirect()->route('admin.login');
        }

        if (!in_array($user->role, $roles)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki izin untuk mengakses halaman ini.',
                ], Response::HTTP_FORBIDDEN);
            }

            abort(403, 'Akses ditolak. Role Anda tidak memiliki izin untuk halaman ini.');
        }

        return $next($request);
    }
}
```

---

## `BranchAccess.php`

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class BranchAccess
{
    /**
     * Pastikan user hanya bisa mengakses data cabangnya sendiri.
     * Superadmin dapat mengakses semua cabang.
     *
     * Middleware ini membaca branch_id dari query param atau route param.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        // Superadmin: akses semua cabang
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        // Ambil branch_id dari route, request body, atau query string
        $requestedBranchId = $request->route('branch')
            ?? $request->input('branch_id')
            ?? $request->query('branch_id');

        if ($requestedBranchId && (int) $requestedBranchId !== (int) $user->branch_id) {
            abort(403, 'Anda hanya dapat mengakses data cabang Anda sendiri.');
        }

        return $next($request);
    }
}
```

---

## `ApiLogger.php`

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class ApiLogger
{
    /**
     * Log semua request dan response API untuk debugging.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);

        $response = $next($request);

        $duration = round((microtime(true) - $startTime) * 1000, 2); // ms

        Log::channel('api')->info('API Request', [
            'method'      => $request->method(),
            'path'        => $request->path(),
            'ip'          => $request->ip(),
            'patient_id'  => $request->user()?->id,
            'status'      => $response->getStatusCode(),
            'duration_ms' => $duration,
        ]);

        return $response;
    }
}
```

---

## Registrasi Middleware di `bootstrap/app.php` (Laravel 11)

```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\JwtAuthenticate;
use App\Http\Middleware\AdminAuthenticate;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\BranchAccess;
use App\Http\Middleware\ApiLogger;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // API middleware group
        $middleware->appendToGroup('api', [
            ApiLogger::class,
        ]);

        // Alias middleware
        $middleware->alias([
            'jwt.auth'    => JwtAuthenticate::class,
            'admin.auth'  => AdminAuthenticate::class,
            'role'        => RoleMiddleware::class,
            'branch'      => BranchAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
```
