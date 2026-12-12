<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Auth\IssueToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreTokenRequest;
use App\Http\Resources\V1\TokenResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class TokenController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return TokenResource::collection($request->user()->tokens()->latest('id')->get());
    }

    public function store(StoreTokenRequest $request, IssueToken $issueToken): JsonResponse
    {
        $token = $issueToken->handle(
            $request->user(),
            $request->validated('name'),
            $request->validated('abilities'),
            $request->validated('expires_in_days'),
        );

        // The plain token is only ever shown here; the database keeps a hash.
        return (new TokenResource($token->accessToken->refresh()))
            ->additional(['token' => $token->plainTextToken])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function destroy(Request $request, string $token): Response
    {
        // Looked up through the user, so other people's tokens are simply not found.
        $request->user()->tokens()->findOrFail($token)->delete();

        return response()->noContent();
    }
}
