<section class="space-y-3">
    @if(!($hideTrigger ?? false))
    <div class="flex items-center justify-between">
        <span class="text-[11px] text-slate-400">Tùy chọn nâng cao</span>
        
        <!-- Nút Xóa tài khoản thu nhỏ tối đa (nhỏ gọn dạng text link viền mờ) -->
        <button
            type="button"
            x-data=""
            x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
            class="inline-flex items-center gap-1 px-2 py-1 text-[10px] text-slate-400 hover:text-rose-600 rounded-md hover:bg-rose-50 transition-colors"
            title="Xóa tài khoản khỏi hệ thống"
        >
            <i class="fa-regular fa-trash-can text-[9px]"></i>
            <span>Xóa tài khoản</span>
        </button>
    </div>
    @endif

    <!-- Modal xác nhận xóa -->
    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <div class="flex items-center gap-3 text-rose-600 mb-3">
                <div class="w-10 h-10 rounded-full bg-rose-100 flex items-center justify-center text-base">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <h2 class="text-base font-black text-slate-900">
                        Xác nhận xóa tài khoản vĩnh viễn?
                    </h2>
                    <p class="text-xs text-slate-500">
                        Hành động này không thể hoàn tác.
                    </p>
                </div>
            </div>

            <p class="text-xs text-slate-600 leading-relaxed bg-slate-50 p-3.5 rounded-xl border border-slate-200">
                Khi xóa tài khoản, toàn bộ dữ liệu và thông tin cá nhân của bạn sẽ bị hủy vĩnh viễn. Vui lòng nhập mật khẩu tài khoản để xác nhận thao tác này.
            </p>

            <div class="mt-4">
                <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                    Mật khẩu xác nhận
                </label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-transparent transition-all"
                    placeholder="Nhập mật khẩu hiện tại"
                />
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-1.5" />
            </div>

            <div class="mt-6 flex justify-end gap-2.5">
                <button type="button" x-on:click="$dispatch('close')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors">
                    Hủy bỏ
                </button>

                <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-md shadow-rose-500/20 transition-all flex items-center gap-1.5">
                    <i class="fa-solid fa-trash-can"></i>
                    <span>Xóa vĩnh viễn</span>
                </button>
            </div>
        </form>
    </x-modal>
</section>
