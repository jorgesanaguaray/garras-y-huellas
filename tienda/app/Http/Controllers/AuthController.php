<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\User;
use App\Rules\PasswordByteLength;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public function loginForm() { return view('auth.login'); }
    public function registerForm() { return view('auth.register'); }
    public function forgotForm() { return view('auth.forgot'); }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email', 'max:254'], 'password' => ['required', 'string', 'max:72']]);
        $credentials['email'] = Str::lower(trim($credentials['email']));
        $credentials['is_active'] = true;
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Correo o contraseña incorrectos, o cuenta desactivada.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        $this->audit($request->user(), 'login', 'Inicio de sesión.');
        return redirect()->intended(route('catalog'));
    }

    public function register(Request $request)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'max:72', new PasswordByteLength, PasswordRule::min(10)->letters()->numbers()],
            'accept_terms' => ['accepted'],
        ], ['accept_terms.accepted' => 'Confirma que usarás únicamente tarjetas de prueba.']);
        $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'role' => 'customer', 'is_active' => true]);
        $this->audit($user, 'registration', 'Cuenta de cliente creada.');
        $user->sendEmailVerificationNotification();
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('catalog')->with('status', config('shop.mail_enabled') ? 'Cuenta creada. Revisa tu correo para verificarla.' : 'Tu cuenta está creada. El envío de correos está desactivado temporalmente.');
    }

    public function logout(Request $request)
    {
        $this->audit($request->user(), 'logout', 'Cierre de sesión.');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function forgot(Request $request)
    {
        $request->validate(['email' => ['required', 'email', 'max:254']]);
        if (! config('shop.mail_enabled')) {
            return back()->with('status', 'El envío de correos está desactivado temporalmente. Solicita al administrador de la tienda que restablezca tu contraseña.');
        }
        Password::sendResetLink(['email' => Str::lower(trim($request->email))]);
        return back()->with('status', 'Si el correo corresponde a una cuenta, recibirás las instrucciones para restablecer tu contraseña.');
    }

    public function resetForm(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email', '')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['token' => ['required', 'string'], 'email' => ['required', 'email'], 'password' => ['required', 'confirmed', 'max:72', new PasswordByteLength, PasswordRule::min(10)->letters()->numbers()]]);
        $status = Password::reset($data, function (User $user, string $password): void {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete();
            $this->audit($user, 'password_reset', 'Contraseña restablecida.');
            event(new PasswordReset($user));
        });
        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Contraseña actualizada. Ya puedes iniciar sesión.')
            : back()->withErrors(['email' => 'El enlace no es válido o ha caducado. Solicita uno nuevo.'])->onlyInput('email');
    }

    public function verificationNotice() { return view('auth.verify'); }

    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();
        $this->audit($request->user(), 'email_verified', 'Dirección de correo verificada mediante enlace.');
        return redirect()->route('catalog')->with('status', 'Correo verificado correctamente.');
    }

    public function resend(Request $request)
    {
        if (! config('shop.mail_enabled')) {
            return back()->with('status', 'El envío de correos está desactivado temporalmente.');
        }
        if (! $request->user()->hasVerifiedEmail()) $request->user()->sendEmailVerificationNotification();
        return back()->with('status', 'Se ha solicitado un nuevo correo de verificación.');
    }

    private function audit(?User $user, string $event, string $description): void
    {
        AuditEvent::create(['user_id' => $user?->id, 'event' => $event, 'subject_type' => 'user', 'subject_id' => $user?->id, 'description' => $description]);
    }
}
