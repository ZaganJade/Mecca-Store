<x-mail::message>
# Terima kasih, {{ $customerName }}

Order **{{ $orderNumber }}** sudah kami terima dengan invoice **{{ $invoiceNumber }}**.

@foreach ($items as $item)
- {{ $item['name'] }}@if ($item['variant']) ({{ $item['variant'] }})@endif × {{ $item['quantity'] }}
@endforeach

**Total: {{ $total }}**

@if ($expiresAt)
Selesaikan pembayaran sebelum {{ $expiresAt }} WIB agar order tidak kedaluwarsa.
@endif

<x-mail::button :url="$url">
Lihat order
</x-mail::button>

Salam,<br>
Danis Boutique
</x-mail::message>
