<?php

namespace App\Http\Controllers;

use App\Http\Requests\AuthorizedResetPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\SendOtpRequest;
use App\Http\Requests\VerifyLoginRequest;
use App\Http\Resources\UserResource;
use App\Support\Audit;
use App\Mail\OtpMail;
use App\Models\EmailVerificationCode;
use App\Models\User;
use App\Models\UserDevice;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $data = $request->validated();
        $data['role_id'] = $data['role_id'] ?? 2; 
        User::create($data);
        return response()->json(['message' => 'User created successfully'], 201);
    }

    public function login(LoginRequest $request)
    {
        $credentials = $request->validated();
        // Ответ такой же, как при неверном пароле
        if (!Auth::attempt($credentials + [fn ($query) => $query->whereNull('access_blocked_at')])) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }
        $user = $request->user();
        $token = $user->createToken('auth_token')->plainTextToken;
        return response()->json(['access_token' => $token]);
    }

    public function logout(Request $request)
    {
        // Сеансы на других устройствах остаются
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            UserDevice::ofToken($token)?->revoke();
            $token->delete();
        }
        Audit::write('logout');
        return response()->json(['message' => 'Logged out successfully']);
    }

    public function sendCode(SendOtpRequest $request)
    {
        $code = random_int(1000, 9999);
        $email = $request->email;
        EmailVerificationCode::updateOrCreate(
            ['email' => $email],
            [
                'code' => $code,
                'expires_at' => Carbon::now()->addMinutes(10),
            ]
        );
        if (User::where('email', $email)->whereNull('access_blocked_at')->exists()) {
            Mail::to($request->email)->queue(new OtpMail($code));
        }
        return response()->json(['message' => 'Код отправлен на вашу почту.']);
    }

    public function verifyCode(VerifyLoginRequest $request)
    {
        $verification = EmailVerificationCode::where('email', $request->email)
            ->where('code', $request->code)
            ->where('expires_at', '>', Carbon::now())
            ->first();
        if (!$verification) {
            Audit::write('login_failed', null, ['email' => $request->email, 'method' => 'email_code']);
            return response()->json(['message' => 'Неверный код или код истек.'], 400);
        }
        $verification->delete();
        $user = User::where('email', $request->email)->whereNull('access_blocked_at')->first();
        if (!$user) {
            return response()->json(['message' => 'NOT_FOUND'], 404);
        }
        $token = $user->createToken('auth_token')->plainTextToken;
        Audit::write('login', null, ['method' => 'email_code'], $user->id);
        return response()->json(['token' => $token]);
    }

    public function resetPassword(AuthorizedResetPasswordRequest $request)
    {
        $user = $request->user(); 
        $user->password = Hash::make($request->password);
        $user->save();
        return response()->json(['message' => 'CHANGED'], 200);
    }
}
