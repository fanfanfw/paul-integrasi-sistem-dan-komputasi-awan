<?php

namespace App\Reservations;

use App\Models\Reservation;
use Cotton\Outbox;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class Keeps
{
    public function __construct(private Outbox $outbox) {}

    public function create(array $data, string $token, int $userId): Reservation
    {
        try {
            $stock = Http::acceptJson()->withToken($token)->timeout(3)
                ->get(rtrim(config('services.inventory.url'), '/').'/api/stock/'.rawurlencode($data['sku']));
        } catch (ConnectionException) {
            abort(503, 'Layanan inventaris tidak dapat dihubungi');
        }

        abort_if($stock->notFound(), 404, 'SKU tidak ditemukan');
        abort_if($stock->unauthorized(), 401, 'Sesi tidak aktif. Silakan masuk kembali.');
        $available = $stock->json('available');
        abort_unless($stock->ok() && is_int($available), 503, 'Layanan inventaris belum siap');
        abort_if($available < $data['qty'], 409, 'Stok tidak cukup');

        return DB::transaction(function () use ($data, $userId) {
            $keep = Reservation::create($data + [
                'user_id' => $userId,
                'status' => 'reserved',
                'expires_at' => now()->addDays(3),
            ]);
            $this->publish($keep, 'reservation.created');

            return $keep;
        });
    }

    public function finish(string $id, string $status): Reservation
    {
        return DB::transaction(function () use ($id, $status) {
            $keep = Reservation::query()->lockForUpdate()->findOrFail($id);
            abort_unless($keep->status === 'reserved' && $keep->expires_at->isFuture(), 409, 'Reservasi tidak lagi aktif');
            $this->changeStatus($keep, $status);

            return $keep;
        });
    }

    public function expire(): int
    {
        $expired = 0;
        $cutoff = now();
        $due = Reservation::where('status', 'reserved')->where('expires_at', '<=', $cutoff);
        foreach ($due->lazyById() as $candidate) {
            $expired += DB::transaction(function () use ($due, $candidate) {
                $keep = (clone $due)->lockForUpdate()->find($candidate->id);
                if ($keep === null) {
                    return 0;
                }
                $this->changeStatus($keep, 'expired');

                return 1;
            });
        }

        return $expired;
    }

    private function changeStatus(Reservation $keep, string $status): void
    {
        $keep->update(['status' => $status]);
        $this->publish($keep, 'reservation.'.$status);
    }

    private function publish(Reservation $keep, string $topic): void
    {
        $this->outbox->event($topic, [
            'reservation_id' => $keep->id,
            'sku' => $keep->sku,
            'qty' => $keep->qty,
            'reseller_name' => $keep->reseller_name,
        ]);
    }
}
