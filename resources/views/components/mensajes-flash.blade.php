@if (session('success'))
    <div class="bg-green-700 p-4 rounded-md mb-4 text-white">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="bg-red-700 p-4 rounded-md mb-4 text-white">{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="bg-red-700 p-4 rounded-md mb-4 text-white">
        <ul class="list-disc pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
