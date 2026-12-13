<?php

namespace Cotton;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use JsonException;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Exception\AMQPTimeoutException;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;
use RuntimeException;

final class EventWorker
{
    private const TOPOLOGY = [
        'inventory.reservation' => ['reservation.events', [
            'reservation.created', 'reservation.paid', 'reservation.cancelled', 'reservation.expired',
        ]],
        'reservation.inventory' => ['inventory.events', ['stock.transferred', 'stock.below_minimum']],
    ];

    public function run(string $queue, Closure $receive, ?Closure $syncStock = null): void
    {
        while (! Schema::hasTable('integration_outbox')) {
            sleep(2);
        }

        $connection = new AMQPStreamConnection(
            config('rabbitmq.host'), 5672, config('rabbitmq.user'), config('rabbitmq.password'),
            read_write_timeout: 30, heartbeat: 10, channel_rpc_timeout: 5,
        );
        $publisher = $connection->channel();
        $publisher->confirm_select();
        $publisher->set_nack_handler(fn () => throw new RuntimeException('RabbitMQ menolak penerbitan pesan.'));
        $publisher->set_return_listener(fn () => throw new RuntimeException('RabbitMQ tidak dapat merutekan pesan.'));

        foreach (self::TOPOLOGY as $name => [$exchange, $topics]) {
            $publisher->exchange_declare($exchange, 'topic', false, true, false);
            $publisher->queue_declare($name, false, true, false, false, false, new AMQPTable([
                'x-single-active-consumer' => true,
            ]));
            foreach ($topics as $topic) {
                $publisher->queue_bind($name, $exchange, $topic);
            }
        }

        $consumer = $connection->channel();
        $consumer->basic_qos(0, 1, false);
        $consumer->basic_consume($queue, '', false, false, false, false, function (AMQPMessage $message) use ($receive) {
            try {
                $topic = $message->getRoutingKey();
                $payload = $this->validatedPayload($topic, $message->getBody());
            } catch (JsonException|ValidationException $error) {
                report($error);
                $message->reject(false);

                return;
            }

            $receive($topic, $payload);
            $message->ack();
        });

        while ($consumer->is_consuming()) {
            $sent = false;
            try {
                $sent = $this->deliverNext($publisher, $syncStock);
            } catch (RequestException|ConnectionException $error) {
                // Biarkan pembaruan di outbox, sambil tetap melayani pesan masuk.
                report($error);
            }

            try {
                $consumer->wait(null, false, $sent ? 0.05 : 1);
            } catch (AMQPTimeoutException) {
                // Tidak ada pesan masuk; periksa outbox lagi.
            }
        }

        $connection->close();
    }

    private function deliverNext(AMQPChannel $publisher, ?Closure $syncStock): bool
    {
        $item = DB::table('integration_outbox')->orderBy('id')->first();
        if ($item === null) {
            return false;
        }

        if ($item->topic === 'jubelio.sync') {
            $syncStock(json_decode($item->payload, true, 512, JSON_THROW_ON_ERROR));
        } else {
            $exchange = str_starts_with($item->topic, 'stock.') ? 'inventory.events' : 'reservation.events';
            $publisher->basic_publish(new AMQPMessage($item->payload, [
                'content_type' => 'application/json',
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
            ]), $exchange, $item->topic, true);
            $publisher->wait_for_pending_acks_returns(5);
        }

        DB::table('integration_outbox')->where('id', $item->id)->delete();

        return true;
    }

    private function validatedPayload(string $topic, string $body): array
    {
        $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        $reservation = str_starts_with($topic, 'reservation.');
        $link = $reservation ? 'required' : 'present|nullable';

        $extra = match ($topic) {
            'stock.transferred' => [
                'transfer_id' => 'required|integer:strict|min:1',
                'from' => 'required|in:A,B', 'to' => 'required|in:A,B|different:from',
            ],
            'stock.below_minimum' => [
                'stock_a' => 'required|integer:strict|min:0', 'min_stock_a' => 'required|integer:strict|min:0',
            ],
            default => [],
        };

        return Validator::validate(is_array($data) ? $data : [], [
            'event_id' => 'required|uuid',
            'occurred_at' => 'required|string|date',
            'reservation_id' => $link.'|integer:strict|min:1',
            'sku' => ['required', 'string', 'max:64', 'regex:/\A[A-Z0-9][A-Z0-9_-]*\z/'],
            'qty' => 'required|integer:strict|between:1,1000000',
            'reseller_name' => $link.'|string|max:120',
        ] + $extra);
    }
}
