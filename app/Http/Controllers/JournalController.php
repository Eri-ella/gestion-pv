<?php

namespace App\Http\Controllers;

use App\Models\EvenementJournal;
use App\Models\User;

/** Journal en lecture seule : aucune route de modification ni de suppression. */
class JournalController extends Controller
{
    public function index()
    {
        $evenements = EvenementJournal::query()
            ->with('user')
            ->when(request('action'), fn ($q, $action) => $q->where('action', $action))
            ->when(request('user_id'), fn ($q, $id) => $q->where('user_id', $id))
            ->when(request('du'), fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when(request('au'), fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $actions = EvenementJournal::query()
            ->distinct()
            ->whereNotNull('action')
            ->orderBy('action')
            ->pluck('action');

        return view('journal.index', [
            'evenements' => $evenements,
            'actions' => $actions,
            'utilisateurs' => User::orderBy('name')->get(['id', 'name']),
            'action' => request('action'),
            'userId' => request('user_id'),
            'du' => request('du'),
            'au' => request('au'),
        ]);
    }
}
