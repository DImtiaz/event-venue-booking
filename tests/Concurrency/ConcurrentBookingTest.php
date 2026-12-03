<?php

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Customer;
use App\Models\Hall;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/*
 * Two real processes try to book the same hall, date and shift at the same
 * instant. Needs MySQL (separate connections, committed data) and pcntl.
 * Runs in CI against the MySQL service; skipped on SQLite.
 */
test('when two requests race for one slot, exactly one wins', function () {
    if (DB::getDriverName() !== 'mysql' || ! function_exists('pcntl_fork')) {
        $this->markTestSkipped('Needs MySQL and pcntl.');
    }

    $user = User::factory()->create();
    $hall = Hall::factory()->create(['capacity' => 500]);
    $customers = Customer::factory()->count(2)->create();
    $date = now()->addMonths(2)->toDateString();
    $startAt = microtime(true) + 1.0;

    DB::disconnect();

    $pids = [];
    foreach ($customers as $customer) {
        $pid = pcntl_fork();

        if ($pid === 0) {
            DB::purge();
            time_sleep_until($startAt);

            try {
                app(BookingService::class)->create([
                    'customer' => ['phone' => $customer->phone, 'name' => $customer->name],
                    'hall_id' => $hall->id,
                    'event_date' => $date,
                    'shift' => 'dinner',
                    'event_type' => 'wedding',
                    'package_id' => null,
                    'guest_count' => 100,
                    'addons' => [],
                    'discount' => 0,
                    'notes' => null,
                ], $user);
                $code = 0;
            } catch (ValidationException) {
                $code = 10;
            } catch (Throwable $e) {
                file_put_contents(sys_get_temp_dir().'/race-'.getmypid().'.log', get_class($e).': '.$e->getMessage());
                $code = 20;
            }

            // Skip shutdown handlers so the child cannot touch the parent's state.
            posix_kill(getmypid(), $code === 0 ? SIGUSR1 : ($code === 10 ? SIGUSR2 : SIGTERM));
        }

        $pids[] = $pid;
    }

    $results = [];
    foreach ($pids as $pid) {
        pcntl_waitpid($pid, $status);
        $results[] = pcntl_wifsignaled($status) ? pcntl_wtermsig($status) : -1;
    }

    DB::purge();
    sort($results);

    expect($results)->toBe([SIGUSR1, SIGUSR2])
        ->and(Booking::where('hall_id', $hall->id)->count())->toBe(1)
        ->and(BookingSlot::where('hall_id', $hall->id)->whereNotNull('active_key')->count())->toBe(1);
});
