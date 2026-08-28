<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-2xl font-bold text-slate-900">Notification Details</h2>
            <a href="{{ route('notifications.index') }}" class="text-sm font-semibold text-teal-700">Back to notifications</a>
        </div>
    </x-slot>

    <div class="bg-slate-50 py-10">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            @include('partials.flash-messages')
            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <span class="rounded-full bg-teal-50 px-3 py-1 text-xs font-bold text-teal-700">{{ ucwords(str_replace('_', ' ', $systemNotification->type)) }}</span>
                        <h1 class="mt-4 text-2xl font-black text-slate-900">{{ $systemNotification->title }}</h1>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">{{ ucfirst($systemNotification->status) }}</span>
                </div>
                <p class="mt-6 leading-7 text-slate-700">{{ $systemNotification->message }}</p>
                <dl class="mt-8 border-t border-slate-200 pt-5 text-sm text-slate-500">
                    <div class="flex justify-between gap-4"><dt>Created</dt><dd>{{ $systemNotification->created_at->format('d M Y, g:i A') }}</dd></div>
                    @if($systemNotification->read_at)<div class="mt-2 flex justify-between gap-4"><dt>Read</dt><dd>{{ $systemNotification->read_at->format('d M Y, g:i A') }}</dd></div>@endif
                </dl>
                <div class="mt-8 flex justify-end border-t border-slate-200 pt-6">
                    <form method="POST" action="{{ route('notifications.destroy', $systemNotification) }}" onsubmit="return confirm('Delete this notification?')">@csrf @method('DELETE')<button class="rounded-lg bg-rose-700 px-5 py-2.5 text-sm font-bold text-white">Delete notification</button></form>
                </div>
            </article>
        </div>
    </div>
</x-app-layout>
