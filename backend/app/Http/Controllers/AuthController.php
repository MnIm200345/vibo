<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Profile;
use App\Models\VerificationCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Register a new user.
     * Details are stored in Cache until email code is verified.
     */
    public function register(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Check SMTP before writing anything
        $this->assertMailIsConfigured();

        // Save registration details in Cache for 15 minutes
        Cache::put('registration_' . $request->email, [
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => $request->password,
        ], now()->addMinutes(15));

        DB::transaction(function () use ($request, $code) {
            // Invalidate any leftover codes for this email (safety measure)
            VerificationCode::where('email', $request->email)
                ->where('type', 'email_verify')
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            VerificationCode::create([
                'email'      => $request->email,
                'code'       => $code,
                'type'       => 'email_verify',
                'expires_at' => now()->addMinutes(15),
            ]);
        });

        // Send email
        $mailSent = $this->sendHtmlEmail(
            email:   $request->email,
            subject: 'Vibo – Bestätige deine E-Mail-Adresse',
            view:    'emails.email_verify',
            data:    ['code' => $code, 'name' => $request->name],
        );

        return response()->json([
            'message'   => 'Registrierung erfolgreich. Bitte prüfe deine E-Mail für den Verifizierungscode.',
            'email'     => $request->email,
            'mail_sent' => $mailSent,
        ], 201);
    }

    /**
     * Verify email address with the 6-digit code.
     * Creates the user in the database on success.
     */
    public function verifyEmailCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code'  => 'required|string|size:6',
        ]);

        $verification = VerificationCode::where('email', $request->email)
            ->where('code', $request->code)
            ->where('type', 'email_verify')
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if (!$verification) {
            throw ValidationException::withMessages([
                'code' => ['Der Code ist ungültig oder abgelaufen.'],
            ]);
        }

        // Get registration details from cache
        $cached = Cache::get('registration_' . $request->email);

        if (!$cached) {
            throw ValidationException::withMessages([
                'code' => ['Die Registrierung ist abgelaufen oder ungültig. Bitte registriere dich erneut.'],
            ]);
        }

        // Create user and profile inside transaction
        $user = DB::transaction(function () use ($verification, $cached) {
            $verification->update(['used_at' => now()]);

            $user = User::create([
                'name'              => $cached['name'],
                'email'             => $cached['email'],
                'password'          => $cached['password'], // cast auto-hashes this
                'email_verified_at' => now(),
            ]);

            // Create empty profile
            Profile::create(['user_id' => $user->id, 'interests' => []]);

            return $user;
        });

        // Clean up cache
        Cache::forget('registration_' . $request->email);

        // Auto-login
        $token = $user->createToken('vibo')->plainTextToken;

        return response()->json([
            'message' => 'E-Mail erfolgreich verifiziert.',
            'token'   => $token,
            'user'    => $this->formatUser($user),
        ]);
    }

    /**
     * Login.
     * - Verified users: log in directly, never ask for email verification again.
     * - Unverified users: resend code, return needs_verification = true.
     * - Unknown email: show clear message (no code sent).
     */
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        // Unknown email — tell user explicitly
        if (!$user) {
            throw ValidationException::withMessages([
                'email' => ['Diese E-Mail ist nicht registriert.'],
            ]);
        }

        // Wrong password
        if (!Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Die Anmeldedaten sind ungültig.'],
            ]);
        }

        // Email not yet verified → resend code and prompt verification
        if (!$user->email_verified_at) {
            $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            // Invalidate old codes first to prevent confusion
            VerificationCode::where('email', $user->email)
                ->where('type', 'email_verify')
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            VerificationCode::create([
                'email'      => $user->email,
                'code'       => $code,
                'type'       => 'email_verify',
                'expires_at' => now()->addMinutes(15),
            ]);

            $mailSent = false;
            try {
                $mailSent = $this->sendHtmlEmail(
                    email:   $user->email,
                    subject: 'Vibo – Bestätige deine E-Mail-Adresse',
                    view:    'emails.email_verify',
                    data:    ['code' => $code, 'name' => $user->name],
                );
            } catch (\Throwable $e) {
                Log::warning('Konnte Verifikations-E-Mail beim Login nicht senden: ' . $e->getMessage());
            }

            return response()->json([
                'message'            => 'Bitte verifiziere zuerst deine E-Mail.',
                'needs_verification' => true,
                'email'              => $user->email,
                'mail_sent'          => $mailSent,
            ], 403);
        }

        // ✅ Verified user — log in directly
        $token = $user->createToken('vibo')->plainTextToken;

        return response()->json([
            'message' => 'Erfolgreich angemeldet.',
            'token'   => $token,
            'user'    => $this->formatUser($user),
        ]);
    }

    /**
     * Logout
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Erfolgreich abgemeldet.']);
    }

    /**
     * Get current user
     */
    public function me(Request $request)
    {
        return response()->json([
            'user' => $this->formatUser($request->user()),
        ]);
    }

    /**
     * Forgot password — send reset code.
     * Returns a clear "not registered" message if the email doesn't exist.
     */
    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => ['Diese E-Mail ist nicht registriert.'],
            ]);
        }

        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Invalidate previous reset codes
        VerificationCode::where('email', $user->email)
            ->where('type', 'password_reset')
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        VerificationCode::create([
            'email'      => $user->email,
            'code'       => $code,
            'type'       => 'password_reset',
            'expires_at' => now()->addMinutes(15),
        ]);

        $mailSent = $this->sendHtmlEmail(
            email:   $user->email,
            subject: 'Vibo – Passwort zurücksetzen',
            view:    'emails.password_reset',
            data:    ['code' => $code, 'name' => $user->name],
        );

        return response()->json([
            'message'   => 'Ein Reset-Code wurde an deine E-Mail-Adresse gesendet.',
            'mail_sent' => $mailSent,
        ]);
    }

    /**
     * Send a real test email.
     */
    public function testMail(Request $request)
    {
        abort_unless(app()->environment('local'), 404);

        $request->validate([
            'email' => 'required|email',
        ]);

        $this->assertMailIsConfigured();

        try {
            Mail::raw(
                "Das ist eine Test-E-Mail von Vibo.\n\nWenn du diese E-Mail siehst, funktioniert der E-Mail-Versand.",
                function ($message) use ($request) {
                    $message->to($request->email)->subject('Vibo - E-Mail-Test');
                }
            );
        } catch (\Throwable $e) {
            Log::error('Vibo Test-Mail fehlgeschlagen: ' . $e->getMessage());
            throw ValidationException::withMessages([
                'email' => ['Test-E-Mail konnte nicht gesendet werden. Bitte SMTP-Daten in backend/.env prüfen. Fehler: ' . $e->getMessage()],
            ]);
        }

        return response()->json([
            'message'   => 'Test-E-Mail wurde erfolgreich an den Mailserver übergeben.',
            'mail_sent' => true,
        ]);
    }

    /**
     * Verify password reset code (only checks, does not consume it)
     */
    public function verifyPasswordCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code'  => 'required|string|size:6',
        ]);

        $verification = VerificationCode::where('email', $request->email)
            ->where('code', $request->code)
            ->where('type', 'password_reset')
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if (!$verification) {
            throw ValidationException::withMessages([
                'code' => ['Der Code ist ungültig oder abgelaufen.'],
            ]);
        }

        return response()->json(['message' => 'Code gültig.', 'valid' => true]);
    }

    /**
     * Reset password with verified code.
     * Marks the code as used, updates the password, and logs the user in.
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'code'     => 'required|string|size:6',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $verification = VerificationCode::where('email', $request->email)
            ->where('code', $request->code)
            ->where('type', 'password_reset')
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if (!$verification) {
            throw ValidationException::withMessages([
                'code' => ['Der Code ist ungültig oder abgelaufen.'],
            ]);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => ['Kein Konto mit dieser E-Mail-Adresse gefunden.'],
            ]);
        }

        DB::transaction(function () use ($verification, $user, $request) {
            $verification->update(['used_at' => now()]);
            $user->update(['password' => $request->password]);
        });

        // Log user in directly after password reset
        $token = $user->createToken('vibo')->plainTextToken;

        return response()->json([
            'message' => 'Passwort erfolgreich geändert.',
            'token'   => $token,
            'user'    => $this->formatUser($user),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Private helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Send a styled HTML email via Blade view.
     *
     * @param  string  $email    Recipient address
     * @param  string  $subject  Subject line
     * @param  string  $view     Blade view name (e.g. 'emails.email_verify')
     * @param  array   $data     Variables passed to the view
     * @return bool
     */
    private function sendHtmlEmail(string $email, string $subject, string $view, array $data = []): bool
    {
        $this->assertMailIsConfigured();

        if ($this->shouldExposeDebugCode()) {
            Log::info("VIBO E-Mail [{$view}] für {$email} wird gesendet. Code: " . ($data['code'] ?? 'n/a'));
        } else {
            Log::info("VIBO E-Mail [{$view}] für {$email} wird gesendet.");
        }

        $mailSent = false;
        $error    = null;

        try {
            $html = view($view, $data)->render();

            Mail::html($html, function ($message) use ($email, $subject) {
                $message->to($email)->subject($subject);
            });

            $mailSent = true;
        } catch (\Throwable $e) {
            $error = $e->getMessage();
            Log::warning("Mail an {$email} konnte nicht gesendet werden: " . $error);
        }

        if (!$mailSent) {
            throw ValidationException::withMessages([
                'email' => ["E-Mail-Zustellung fehlgeschlagen. Bitte SMTP-Konfiguration prüfen. Fehler: {$error}"],
            ]);
        }

        return $mailSent;
    }

    private function assertMailIsConfigured(): void
    {
        $mailer   = config('mail.default');
        $host     = config('mail.mailers.smtp.host');
        $username = config('mail.mailers.smtp.username');
        $password = config('mail.mailers.smtp.password');
        $from     = config('mail.from.address');

        $invalidHosts      = [null, '', '127.0.0.1', 'localhost'];
        $placeholderValues = [
            'dein_smtp_username', 'dein_smtp_passwort',
            'hello@example.com', 'info@vibo-app.de',
            'deine_absender_email@example.com',
        ];

        if ($mailer !== 'smtp') {
            throw ValidationException::withMessages([
                'email' => ['E-Mail-Versand ist nicht auf SMTP gestellt. Setze in backend/.env: MAIL_MAILER=smtp.'],
            ]);
        }

        if (
            in_array($host, $invalidHosts, true)
            || !$username
            || !$password
            || in_array($username, $placeholderValues, true)
            || in_array($password, $placeholderValues, true)
            || in_array($from, $placeholderValues, true)
        ) {
            throw ValidationException::withMessages([
                'email' => ['SMTP ist noch nicht richtig konfiguriert. Bitte MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS und MAIL_FROM_NAME in backend/.env setzen.'],
            ]);
        }
    }

    private function shouldExposeDebugCode(): bool
    {
        return filter_var(env('VIBO_SHOW_DEBUG_CODE', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Format user for API response
     */
    private function formatUser(User $user): array
    {
        $user->load('profile');
        $participationCount = $user->participations()->count();

        return [
            'id'                => $user->id,
            'name'              => $user->name,
            'email'             => $user->email,
            'email_verified_at' => $user->email_verified_at,
            'created_at'        => $user->created_at,
            'profile'           => $user->profile ? [
                'bio'        => $user->profile->bio,
                'avatar_url' => $user->profile->avatar_url,
                'interests'  => $user->profile->interests ?? [],
            ] : null,
            'stats' => [
                'events_joined'  => $participationCount,
                'events_created' => $user->createdEvents()->count(),
            ],
        ];
    }
}
