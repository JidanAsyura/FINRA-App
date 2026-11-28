<?php

namespace App\Http\Controllers;

use App\Models\FinancialAlert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AlertController extends Controller
{
    /**
     * Display all alerts and anomalies.
     */
    public function index(): View
    {
        $userId = Auth::id();
        $query = FinancialAlert::latest();
        $unreadQuery = FinancialAlert::where('is_read', false);

        if ($userId) {
            $query->where('user_id', $userId);
            $unreadQuery->where('user_id', $userId);
        }

        $alerts = $query->paginate(20);
        $unreadCount = $unreadQuery->count();

        return view('alerts.index', compact('alerts', 'unreadCount'));
    }

    /**
     * Mark a single alert as read.
     */
    public function markAsRead(FinancialAlert $alert): RedirectResponse
    {
        if ($alert->user_id && $alert->user_id !== Auth::id()) {
            abort(403);
        }

        $alert->update(['is_read' => true]);

        if ($alert->action_url) {
            return redirect($alert->action_url);
        }

        return redirect()->back()->with('success', 'Pemberitahuan ditandai telah dibaca.');
    }

    /**
     * Mark all alerts as read.
     */
    public function markAllAsRead(): RedirectResponse
    {
        $userId = Auth::id();
        $query = FinancialAlert::where('is_read', false);

        if ($userId) {
            $query->where('user_id', $userId);
        }

        $query->update(['is_read' => true]);

        return redirect()->back()->with('success', 'Semua peringatan telah ditandai dibaca.');
    }
}
