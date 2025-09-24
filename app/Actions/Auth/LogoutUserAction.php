<?php

namespace App\Actions\Auth;

use Illuminate\Http\Request;

class LogoutUserAction
{
    public function __invoke(Request $request): array
    {
        $request->user()->currentAccessToken()->delete();

        return [
            'message' => 'Logged out successfully',
        ];
    }
}
