<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /** « Marquer comme lu » : tout ce qui date d'avant maintenant est considéré lu. */
    public function lues(Request $request)
    {
        $request->user()->forceFill(['notifications_lues_at' => now()])->save();

        return back();
    }
}
