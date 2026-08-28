<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-teal-700">Updates and reminders</p>
                <h2 class="text-2xl font-bold text-slate-900">Notifications</h2>
            </div>
            @if ($notifications->contains('status', 'unread'))
                <form action="{{ route('notifications.read-all') }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Mark all as read</button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="bg-slate-50 py-10">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            @include('partials.flash-messages')

            <div class="mb-6 flex flex-wrap gap-2">
                <a href="{{ route('notifications.index') }}" class="rounded-full px-4 py-2 text-sm font-semibold {{ request('status') ? 'bg-white text-slate-600' : 'bg-teal-700 text-white' }}">All</a>
                <a href="{{ route('notifications.index', ['status' => 'unread']) }}" class="rounded-full px-4 py-2 text-sm font-semibold {{ request('status') === 'unread' ? 'bg-teal-700 text-white' : 'bg-white text-slate-600' }}">Unread</a>
                <a href="{{ route('notifications.index', ['status' => 'read']) }}" class="rounded-full px-4 py-2 text-sm font-semibold {{ request('status') === 'read' ? 'bg-teal-700 text-white' : 'bg-white text-slate-600' }}">Read</a>
            </div>

            <div class="space-y-3">
                @forelse ($notifications as $notification)
                    <article class="rounded-xl border p-5 shadow-sm {{ $notification->status === 'unread' ? 'border-teal-200 bg-white' : 'border-slate-200 bg-slate-50' }}">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <a href="{{ route('notifications.show', $notification) }}" class="flex min-w-0 flex-1 gap-4">
                                <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full {{ $notification->status === 'unread' ? 'bg-teal-600' : 'bg-slate-300' }}"></span>
                                <div>
                                    <h3 class="font-bold text-slate-900">{{ $notification->title }}</h3>
                                    <p class="mt-2 text-xs text-slate-400">{{ $notification->created_at->format('d M Y, g:i A') }} · {{ ucfirst($notification->status) }}</p>
                                </div>
                            </a>
                            <span class="shrink-0 text-sm font-semibold text-teal-700">Open →</span>
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
                        <h3 class="font-bold text-slate-800">No notifications yet</h3>
                        <p class="mt-2 text-sm text-slate-500">Package, wellness-target, reminder, and announcement updates will appear here.</p>
                    </div>
                @endforelse
            </div>

            @if ($notifications->hasPages())
                <div class="mt-6">{{ $notifications->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
