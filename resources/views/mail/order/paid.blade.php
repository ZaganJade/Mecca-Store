<x-mail::message>
# Pembayaran diterima

Halo {{ $customerName }}, pembayaran untuk order **{{ $orderNumber }}** sebesar **{{ $total }}** sudah terverifikasi. Pesananmu segera kami proses.

<x-mail::button :url="$url">
Lacak order
</x-mail::button>

Salam,<br>
Danis Boutique
</x-mail::message>
