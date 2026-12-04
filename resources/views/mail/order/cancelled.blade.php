<x-mail::message>
# Order dibatalkan

Halo {{ $customerName }}, order **{{ $orderNumber }}** sudah dibatalkan. Bila order ini sudah dibayar, dana akan dikembalikan lewat proses refund.

<x-mail::button :url="$url">
Lihat detail
</x-mail::button>

Salam,<br>
Danis Boutique
</x-mail::message>
