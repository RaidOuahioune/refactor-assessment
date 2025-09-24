<?php

namespace App\Actions\Auth;

use Illuminate\Http\Request;

class LogoutAllUserAction
{
    public function __invoke(Request $request): array
    {
        $request->user()->tokens()->delete();

        return [
            'message' => 'Logged out from all devices successfully',
        ];
    }
}
