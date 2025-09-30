<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;

class OtpController extends Controller
{
    public function sendActivation($id)
    {
        $user = User::findOrFail($id);
        // TODO: Implement activation code sending
        return back()->with('ok', 'Activation code sent to user');
    }

    public function sendReset($id) 
    {
        $user = User::findOrFail($id);
        // TODO: Implement reset code sending
        return back()->with('ok', 'Reset code sent to user');
    }
}