<x-filament-panels::page>
    <div class="max-w-3xl">
        <form wire:submit="save" class="space-y-6">
            <div class="rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-5">
                <div class="border-b border-gray-100 dark:border-gray-800 pb-3">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Identitas Sekolah &amp; Guru Pendamping</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Perbarui nama sekolah, nama guru pendamping, nomor WhatsApp aktif, atau alamat email sekolah.
                    </p>
                </div>

                @if ($errors->any())
                    <div class="rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 p-4 text-xs sm:text-sm text-rose-700 dark:text-rose-300">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">ID Akun Sekolah</label>
                        <input type="text"
                               value="{{ $username }}"
                               disabled
                               class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800 px-3.5 py-2.5 text-sm font-mono text-gray-500 dark:text-gray-400 cursor-not-allowed">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Sekolah <span class="text-rose-500">*</span></label>
                        <input type="text"
                               wire:model="name"
                               required
                               class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-950 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Guru Pendamping <span class="text-rose-500">*</span></label>
                        <input type="text"
                               wire:model="pic_name"
                               required
                               placeholder="Contoh: Ibu Rina Marlina, S.Pd."
                               class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-950 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">No. WA / HP Pendamping <span class="text-rose-500">*</span></label>
                        <input type="text"
                               wire:model="pic_phone"
                               required
                               placeholder="08..."
                               class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-950 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Email Sekolah / Pendamping <span class="text-rose-500">*</span></label>
                        <input type="email"
                               wire:model="email"
                               required
                               class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-950 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                    </div>
                </div>
            </div>

            <div class="rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
                <div class="border-b border-gray-100 dark:border-gray-800 pb-3">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Ganti Password / PIN Sekolah (Opsional)</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Kosongkan jika tidak ingin mengubah password login sekolah.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Password / PIN Baru</label>
                        <input type="password"
                               wire:model="new_password"
                               placeholder="Minimal 4 karakter"
                               class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-950 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Ulangi Password Baru</label>
                        <input type="password"
                               wire:model="new_password_confirmation"
                               placeholder="Ketik ulang password baru"
                               class="w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-950 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <x-filament::button type="submit" icon="heroicon-o-check" size="lg">
                    Simpan Perubahan
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
