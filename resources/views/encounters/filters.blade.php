<form method="GET" class="mb-6 grid gap-4 rounded-xl bg-white p-4 shadow-sm sm:grid-cols-4">
    <label>Doctor name<input name="doctor" value="{{ old('doctor', request('doctor')) }}" class="mt-1 block w-full rounded-lg border-slate-300"></label>
    <label>Start date<input type="date" name="from" value="{{ old('from', request('from')) }}" class="mt-1 block w-full rounded-lg border-slate-300"></label>
    <label>End date<input type="date" name="to" value="{{ old('to', request('to')) }}" class="mt-1 block w-full rounded-lg border-slate-300"></label>
    <div class="flex items-end gap-3"><button class="rounded-lg bg-teal-700 px-4 py-2 text-white">Filter</button><a class="py-2 text-teal-700" href="{{ url()->current() }}">Clear</a></div>
</form>
