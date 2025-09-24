<?php

namespace App\Actions\Token;

use Illuminate\Http\Request;

class DeleteUserTokenAction
{
    public function __invoke(Request $request, string $tokenId): array
    {
        $token = $request->user()->tokens()->find($tokenId);

        if (! $token) {
            return [
                'message' => 'Token not found',
                'status' => 404,
            ];
        }

        $token->delete();

        return [
            'message' => 'Token revoked successfully',
        ];
    }
}
