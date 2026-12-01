@if(session('status'))
    <div role="status" class="mb-5 rounded-[6px] border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 text-sm text-[#166534] flex items-start justify-between gap-3" x-data="{ show: true }" x-show="show">
        <p><strong class="font-semibold">Berhasil:</strong> {{ session('status') }}</p>
        <button type="button" @click="show = false" class="text-xs font-medium text-[#166534] underline shrink-0" aria-label="Tutup pemberitahuan">Tutup</button>
    </div>
@endif

@if($errors->any())
    <div role="alert" class="mb-5 rounded-[6px] border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm text-[#991B1B]">
        <p class="font-semibold">Terdapat kesalahan pada data yang dikirim:</p>
        <ul class="mt-1.5 list-disc list-inside space-y-0.5">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
