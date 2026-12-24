<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Kado Digital ✨</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style> body { font-family: 'Poppins', sans-serif; } </style>
</head>
<body class="bg-gradient-to-br from-gray-900 via-purple-950 to-gray-900 min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full bg-white/10 backdrop-blur-xl rounded-3xl shadow-2xl border border-white/10 p-8 text-left">
        
        <!-- Logo / Icon -->
        <div class="w-16 h-16 bg-pink-500/20 border border-pink-500/30 rounded-2xl flex items-center justify-center text-pink-400 text-3xl mb-6 shadow-inner">
            🛡️
        </div>

        <h1 class="text-2xl font-bold text-white">Admin Control Center</h1>
        <p class="text-xs text-gray-400 mt-1 mb-6">Silakan masuk menggunakan kredensial administrator Anda.</p>

        <!-- Pesan Error / Sukses -->
        @if($errors->any())
            <div class="mb-6 p-4 bg-red-500/20 border border-red-500/30 text-red-200 rounded-2xl text-xs font-medium">
                ⚠️ {{ $errors->first() }}
            </div>
        @endif
        @if(session('success'))
            <div class="mb-6 p-4 bg-emerald-500/20 border border-emerald-500/30 text-emerald-200 rounded-2xl text-xs font-medium">
                ✨ {{ session('success') }}
            </div>
        @endif

        <!-- Form Login -->
        <form action="{{ route('admin.login.submit') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-300 mb-1">Email Administrator</label>
                <input type="email" name="email" required value="{{ old('email') }}" 
                       placeholder="admin@gift.com" 
                       class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-xs text-white placeholder-gray-500 focus:outline-none focus:border-pink-500 transition">
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-300 mb-1">Password</label>
                <input type="password" name="password" required 
                       placeholder="••••••••" 
                       class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-xs text-white placeholder-gray-500 focus:outline-none focus:border-pink-500 transition">
            </div>

            <div class="flex items-center justify-between text-xs text-gray-400 pt-2">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-white/10 bg-white/5 text-pink-500 focus:ring-0">
                    <span>Ingat Saya</span>
                </label>
            </div>

            <button type="submit" class="w-full bg-pink-500 hover:bg-pink-600 text-white text-xs font-bold py-3.5 rounded-xl transition shadow-lg shadow-pink-500/30 mt-2">
                Masuk ke Panel Admin 🚀
            </button>
        </form>

        <div class="mt-6 text-center">
            <a href="{{ route('home') }}" class="text-xs text-gray-400 hover:text-white transition">
                ← Kembali ke Beranda Utama
            </a>
        </div>

    </div>

</body>
</html>