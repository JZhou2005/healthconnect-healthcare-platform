@include('partials.flash-messages')
@if($errors->any())
    <div role="alert" class="mb-5 rounded-lg border border-rose-200 bg-rose-50 p-4 text-rose-800">
        <p class="font-semibold">Please correct the following:</p>
        <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
