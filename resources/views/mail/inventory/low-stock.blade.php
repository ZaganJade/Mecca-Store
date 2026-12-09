<x-mail::message>
# Stok menipis

SKU berikut berada di bawah ambang stok. Segera jadwalkan restock.

<x-mail::table>
| SKU | Produk | Tersedia | Ambang |
|:----|:-------|--------:|------:|
@foreach ($items as $item)
| {{ $item['sku'] }} | {{ $item['product_name'] }} | {{ $item['available'] }} | {{ $item['threshold'] }} |
@endforeach
</x-mail::table>

<x-mail::button :url="$url">
Buka daftar stok menipis
</x-mail::button>

Salam,<br>
Danis Boutique
</x-mail::message>
