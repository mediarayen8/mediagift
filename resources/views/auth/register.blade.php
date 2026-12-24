<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun &bull; GiftSaaS</title>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'], display: ['Fraunces', 'serif'] },
                    colors: { ink: '#2D2640', muted: '#6F6884', canvas: '#FBF9FE', blush: { 500: '#E4678A', 600: '#D14D74' }, lilac: { 100: '#EAE2FF' } },
                    boxShadow: { soft: '0 10px 30px -12px rgba(120, 90, 170, 0.22)' }
                }
            }
        }
    </script>
</head>
<body class="bg-canvas text-ink antialiased min-h-screen flex items-center justify-center p-5">

    <div class="w-full max-w-md rounded-[32px] bg-white p-8 shadow-soft ring-1 ring-lilac-100 space-y-6">
        <div class="text-center">
            <span class="grid h-12 w-12 mx-auto place-items-center rounded-2xl bg-blush-500/10 text-2xl mb-3">🎁</span>
            <h1 class="font-display text-2xl font-semibold">Buat Akun Baru</h1>
            <p class="text-xs text-muted mt-1">Mulai buat dan kelola kado digital impian Anda.</p>
        </div>

        @if($errors->any())
            <div class="rounded-2xl bg-rose-50 p-3 text-xs text-rose-600 text-center font-medium">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('register') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-ink mb-1">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       class="w-full rounded-2xl bg-canvas px-4 py-3 text-sm text-ink ring-1 ring-lilac-100 focus:outline-none focus:ring-2 focus:ring-blush-500 transition"
                       placeholder="Nama Anda...">
            </div>

            <div>
                <label class="block text-xs font-semibold text-ink mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       class="w-full rounded-2xl bg-canvas px-4 py-3 text-sm text-ink ring-1 ring-lilac-100 focus:outline-none focus:ring-2 focus:ring-blush-500 transition"
                       placeholder="email@domain.com">
            </div>

            <div>
                <label class="block text-xs font-semibold text-ink mb-1">Password</label>
                <input type="password" name="password" required
                       class="w-full rounded-2xl bg-canvas px-4 py-3 text-sm text-ink ring-1 ring-lilac-100 focus:outline-none focus:ring-2 focus:ring-blush-500 transition"
                       placeholder="Minimal 6 karakter">
            </div>

            <div>
                <label class="block text-xs font-semibold text-ink mb-1">Konfirmasi Password</label>
                <input type="password" name="password_confirmation" required
                       class="w-full rounded-2xl bg-canvas px-4 py-3 text-sm text-ink ring-1 ring-lilac-100 focus:outline-none focus:ring-2 focus:ring-blush-500 transition"
                       placeholder="Ulangi password...">
            </div>

            <button type="submit" class="w-full rounded-2xl bg-blush-500 py-3.5 text-center text-sm font-bold text-white shadow-lg transition hover:bg-blush-600">
                Daftar Sekarang ✨
            </button>
        </form>

        <p class="text-center text-xs text-muted">
            Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-blush-600 hover:underline">Masuk di sini</a>
        </p>
    </div>

</body>
</html>