@use('App\Enums\ProduksiStatus')
<span @class([
    'badge',
    'text-bg-success' => $status === ProduksiStatus::Verified,
    'text-bg-danger' => $status === ProduksiStatus::Rejected,
    'text-bg-primary' => $status === ProduksiStatus::Pending,
])>{{ $status->value }}</span>
