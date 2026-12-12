<x-mail::message>
# Status pengiriman diperbarui

Halo {{ $customerName }},

Status pengiriman order **{{ $orderNumber }}** sekarang **{{ $shipmentStatusLabel }}**.

@if ($shipmentReason)
{{ $shipmentReason }}
@endif

<x-mail::button :url="$url">
Lihat timeline pengiriman
</x-mail::button>

Salam,<br>
Mecca Store
</x-mail::message>
