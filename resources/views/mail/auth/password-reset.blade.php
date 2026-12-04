<x-mail::message>
# Reset Kata Sandi

Halo {{ $name }},

Kami menerima permintaan untuk mereset kata sandi akun Anda. Klik tombol di bawah untuk membuat kata sandi baru:

<x-mail::button :url="$resetUrl">
Reset Kata Sandi
</x-mail::button>

Tautan ini hanya berlaku satu kali selama **{{ $expiresInMinutes }} menit**. Jika sudah kedaluwarsa, silakan ajukan permintaan reset kata sandi ulang.

Jika Anda tidak meminta reset kata sandi, abaikan email ini.

Terima kasih,<br>
{{ config('app.name') }}
</x-mail::message>