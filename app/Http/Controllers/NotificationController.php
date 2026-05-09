<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Inertia\Inertia;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return Notification::where('user_id',$request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function markAsRead(Notification $notification)
    {
    $notification->up $date(['read_at' => now()]);
        return back();
    }
}
