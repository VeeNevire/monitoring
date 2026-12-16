@use('App\Enums\ProduksiStatus')
<span @class([
    'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold',
    'bg-andon-hijau/10 text-andon-hijau' => $status === ProduksiStatus::Verified,
    'bg-andon-merah/10 text-andon-merah' => $status === ProduksiStatus::Rejected,
    'bg-sinyal/10 text-sinyal' => $status === ProduksiStatus::Pending,
])>
    <x-ikon :name="match ($status) { ProduksiStatus::Verified => 'check-circle-2', ProduksiStatus::Rejected => 'x-circle', default => 'clock' }" class="size-3" />
    {{ $status->value }}
</span>
