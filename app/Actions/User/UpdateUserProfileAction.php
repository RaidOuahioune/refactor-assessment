<?php

namespace App\Actions\User;

use Illuminate\Http\Request;

class UpdateUserProfileAction
{
    public function __invoke(Request $request, array $data): array
    {
        $user = $request->user();
        $user->update($data);

        return [
            'message' => 'Profile updated successfully',
            'user' => $user,
        ];
    }
}
