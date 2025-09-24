<?php

namespace App\Actions\Token;

use Illuminate\Http\Request;

class GetUserTokensAction
{
    public function __invoke(Request $request): array
    {
        return [
            'tokens' => $request->user()->tokens->map(function ($token) {
                return [
                    'id' => $token->id,
                    'name' => $token->name,
                    'last_used_at' => $token->last_used_at,
                    'created_at' => $token->created_at,
                ];
            }),
        ];
    }
}
