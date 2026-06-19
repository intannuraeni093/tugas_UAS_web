<header class="bg-white border-b border-slate-100 sticky top-0 z-30 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            <!-- Brand -->
            <div class="flex items-center gap-3">
                <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-indigo-600 text-white text-xl shadow-md shadow-indigo-600/20">
                    <i class="fas fa-envelope-open-text"></i>
                </div>
                <div>
                    <h1 class="text-lg font-bold text-slate-900 leading-tight">WebSurat</h1>
                    <p class="text-[10px] text-slate-500">Portal Administrasi Persuratan HIMATIF</p>
                </div>
            </div>

            <!-- User Profil Himpunan -->
            <div class="flex items-center gap-4">
                <div class="flex items-center gap-2.5 text-right">
                    <div class="hidden sm:block">
                        <p class="text-xs font-semibold text-slate-800" id="userDisplayName"><?php echo htmlspecialchars($_SESSION['user']); ?></p>
                        <p class="text-[10px] text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded-full font-medium inline-block"><?php echo htmlspecialchars($_SESSION['role']); ?></p>
                    </div>
                    <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-indigo-500 to-indigo-600 flex items-center justify-center text-white font-bold text-sm shadow">
                        SU
                    </div>
                </div>
                <!-- Pemicu konfirmasi logout -->
                <a href="index.php?action=logout" class="p-2.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-xl transition-colors" title="Keluar">
                    <i class="fas fa-power-off"></i>
                </a>
            </div>
        </div>
    </div>
</header>