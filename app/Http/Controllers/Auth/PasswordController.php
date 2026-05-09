<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Up $date the user's password.
     */
    public function up $date(Request $request): RedirectResponse
    {
    $vali $dated =$request->vali $date([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

    $request->user()->up $date([
            'password' => Hash::make($vali $dated['password']),
        ]);

        return back();
    }
}
