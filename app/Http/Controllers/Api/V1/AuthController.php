<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Auth\IssueToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\LoginRequest;
use App\Http\Resources\V1\CurrentUserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * A hash of nothing in particular, checked when the email is unknown. Without it,
     * a faster answer would reveal which email addresses have an account.
     */
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    public function login(LoginRequest $request, IssueToken $issueToken): JsonResponse
    {
        $user = User::query()->where('email', $request->validated('email'))->first();
        $passwordMatches = Hash::check($request->validated('password'), $user?->password ?? self::DUMMY_HASH);

        abort_if($user === null || ! $passwordMatches, Response::HTTP_UNAUTHORIZED, 'The email or password is incorrect.');
        abort_unless($user->is_active, Response::HTTP_FORBIDDEN, 'This account has been deactivated.');

        $token = $issueToken->handle($user, $request->validated('device_name'));

        return new JsonResponse(['data' => [
            'token' => $token->plainTextToken,
            'expires_at' => $token->accessToken->expires_at,
        ]]);
    }

    public function me(Request $request): CurrentUserResource
    {
        return new CurrentUserResource($request->user());
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
