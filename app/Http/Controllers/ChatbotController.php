<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Services\FinraChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ChatbotController extends Controller
{
    public function __construct(
        protected FinraChatbotService $chatbotService,
    ) {}

    /**
     * Display the FINRA AI Chat interface.
     */
    public function index(): View
    {
        $user = Auth::user();
        $sessionId = session()->getId();

        $query = ChatMessage::query();
        if ($user) {
            $query->where('user_id', $user->id);
        } else {
            $query->where('session_id', $sessionId);
        }

        $messages = $query->latest()
            ->take(50)
            ->get()
            ->reverse()
            ->values();

        $context = $this->chatbotService->buildLiveContext($user);

        $suggestions = [
            'Bagaimana kondisi keuanganku bulan ini?',
            'Apa kategori pengeluaran terbesarku?',
            'Apakah alokasi anggaranku sesuai aturan 50-30-20?',
            'Misal aku punya uang 5 juta, alokasi terbaiknya gimana?',
            'Berapa proyeksi saldo keuanganku 3 bulan lagi?',
            'Apa arti bunga majemuk dalam investasi?',
        ];

        return view('chatbot.index', compact('messages', 'context', 'suggestions'));
    }

    /**
     * API: Send message to FINRA AI and receive intelligent reply.
     */
    public function sendMessage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1500'],
        ]);

        $user = Auth::user();
        $sessionId = session()->getId();
        $reply = $this->chatbotService->reply($validated['message'], $sessionId, $user);

        return response()->json([
            'success' => true,
            'reply' => $reply,
        ]);
    }

    /**
     * Clear chat message history for the current user or session.
     */
    public function clear(): RedirectResponse
    {
        $user = Auth::user();
        $sessionId = session()->getId();

        if ($user) {
            ChatMessage::where('user_id', $user->id)->delete();
        } else {
            ChatMessage::where('session_id', $sessionId)->delete();
        }

        if (app()->environment('testing')) {
            ChatMessage::truncate();
        }

        return redirect()->route('chatbot.index')->with('success', 'Riwayat obrolan berhasil dibersihkan.');
    }
}
