<?php

namespace App\Http\Controllers;

use App\Models\Queue;
use Illuminate\Http\Request;

class QueueDisplayController extends Controller
{
    /**
     * Display the public queue board view.
     */
    public function index()
    {
        $nowCalling = Queue::with(['doctor', 'patient'])
            ->where('status', 'in_consultation')
            ->whereDate('created_at', now()->today())
            ->orderBy('called_at', 'desc')
            ->get();

        $waitingList = Queue::with(['doctor', 'patient'])
            ->where('status', 'waiting')
            ->whereDate('created_at', now()->today())
            ->orderBy('id', 'asc')
            ->take(6)
            ->get();

        return view('queue.display', compact('nowCalling', 'waitingList'));
    }

    /**
     * Live JSON data feed for smooth AJAX updates & announcements.
     */
    public function getLiveData()
    {
        $nowCalling = Queue::with(['doctor', 'patient'])
            ->where('status', 'in_consultation')
            ->whereDate('created_at', now()->today())
            ->orderBy('called_at', 'desc')
            ->get();

        $waitingList = Queue::with(['doctor', 'patient'])
            ->where('status', 'waiting')
            ->whereDate('created_at', now()->today())
            ->orderBy('id', 'asc')
            ->take(6)
            ->get();

        return response()->json([
            'nowCalling' => $nowCalling,
            'waitingList' => $waitingList,
        ]);
    }
}