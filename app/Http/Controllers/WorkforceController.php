<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class WorkforceController extends Controller
{
    private const ROLES = ['cashier', 'waiter', 'barista', 'chef', 'supervisor'];

    public function duty(Request $request, int $staffId)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate(['is_working' => ['required', 'boolean']]);
        return DB::transaction(function () use ($request, $staffId, $data) {
            $staff = DB::table('users')->where('id', $staffId)->whereIn('role', self::ROLES)->lockForUpdate()->first();
            abort_unless($staff, 404);
            $now = now('Asia/Jakarta');
            $session = DB::table('work_sessions')->where('user_id', $staffId)->whereNull('ended_at')->first();
            if ($data['is_working']) {
                if (!$session) DB::table('work_sessions')->insert(['user_id' => $staffId, 'assigned_by' => $request->user()->id, 'started_at' => $now]);
                DB::table('staff_shifts')->updateOrInsert(['user_id' => $staffId, 'shift_date' => $now->toDateString()], ['assigned_by' => $request->user()->id, 'created_at' => $now, 'updated_at' => $now]);
            } else {
                DB::table('work_sessions')->where('user_id', $staffId)->whereNull('ended_at')->update(['ended_at' => $now]);
                // Legacy table remains an active-duty marker for existing Android clients.
                DB::table('staff_shifts')->where('user_id', $staffId)->delete();
            }
            return response()->json(['success' => true, 'message' => $data['is_working'] ? 'Sesi kerja dimulai.' : 'Sesi kerja diakhiri. Riwayat jam kerja tersimpan.']);
        });
    }

    public function report(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate(['period' => ['nullable', 'in:daily,weekly,monthly'], 'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today']]);
        $now = now('Asia/Jakarta');
        $anchor = isset($data['date']) ? Carbon::parse($data['date'], 'Asia/Jakarta') : $now->copy();
        $period = $data['period'] ?? 'daily';
        $start = match ($period) { 'weekly' => $anchor->copy()->startOfWeek(), 'monthly' => $anchor->copy()->startOfMonth(), default => $anchor->copy()->startOfDay() };
        $end = match ($period) { 'weekly' => $start->copy()->addWeek(), 'monthly' => $start->copy()->addMonth(), default => $start->copy()->addDay() };
        $end = $end->min($now);
        $sessions = DB::table('work_sessions')->where('started_at', '<', $end)->where(fn ($q) => $q->whereNull('ended_at')->orWhere('ended_at', '>', $start))->get()->groupBy('user_id');
        $active = DB::table('work_sessions')->whereNull('ended_at')->get()->keyBy('user_id');
        $events = DB::table('staff_order_events')->where('occurred_at', '>=', $start)->where('occurred_at', '<=', $end)->get()->groupBy('user_id');
        $created = DB::table('orders')->whereNotNull('created_by')->where('created_at', '>=', $start)->where('created_at', '<=', $end)->where('order_status', '<>', 'cancelled')->get(['id', 'created_by', 'created_at'])->groupBy('created_by');
        $rows = DB::table('users')->whereIn('role', self::ROLES)->orderBy('name')->get(['id','name','email','phone','role'])->map(function ($staff) use ($sessions, $active, $events, $created, $start, $end) {
            $shifts = $sessions->get($staff->id, collect());
            $seconds = 0;
            foreach ($shifts as $shift) {
                $from = Carbon::parse($shift->started_at, 'Asia/Jakarta')->max($start);
                $to = $shift->ended_at ? Carbon::parse($shift->ended_at, 'Asia/Jakarta')->min($end) : $end;
                $seconds += max(0, $to->timestamp - $from->timestamp);
            }
            $duringShift = function ($timestamp) use ($shifts, $end) {
                $time = Carbon::parse($timestamp, 'Asia/Jakarta');
                if ($time->gte($end)) return false;
                return $shifts->contains(fn ($s) => $time->gte(Carbon::parse($s->started_at, 'Asia/Jakarta')) && $time->lt($s->ended_at ? Carbon::parse($s->ended_at, 'Asia/Jakarta') : $end));
            };
            $served = $events->get($staff->id, collect())->filter(fn ($e) => $duringShift($e->occurred_at))->pluck('order_id');
            $served = $served->merge($created->get($staff->id, collect())->filter(fn ($o) => $duringShift($o->created_at))->pluck('id'))->unique();
            return (array) $staff + ['hours' => round($seconds / 3600, 2), 'orders_served' => $served->count(), 'sessions_count' => $shifts->count(), 'is_on_duty' => $active->has($staff->id), 'started_at' => $active->get($staff->id)?->started_at];
        });
        return response()->json(['success' => true, 'data' => $rows, 'start' => $start->toDateString(), 'end' => $end->toDateString(), 'note' => 'Jam berdasarkan sesi tercatat. Pesanan unik yang dibuat, dibayar, atau diselesaikan oleh akun staf selama sesi. Riwayat sebelum pencatatan tidak direkonstruksi.']);
    }

    public function password(Request $request, int $staffId)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate(['password' => ['required', 'string', 'min:8', 'max:128', 'confirmed']]);
        DB::transaction(function () use ($staffId, $data) {
            $staff = User::whereIn('role', self::ROLES)->lockForUpdate()->findOrFail($staffId);
            $staff->update(['password_hash' => Hash::make($data['password'])]);
            $staff->tokens()->delete();
        });
        return response()->json(['success' => true, 'message' => 'Password diperbarui. Semua sesi pekerja tersebut telah dikeluarkan.']);
    }

    public function destroy(Request $request, int $staffId)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $staffName = DB::transaction(function () use ($staffId) {
            $staff = User::whereIn('role', self::ROLES)->lockForUpdate()->findOrFail($staffId);
            $now = now('Asia/Jakarta');
            DB::table('work_sessions')->where('user_id', $staff->id)->whereNull('ended_at')->update(['ended_at' => $now]);
            DB::table('staff_shifts')->where('user_id', $staff->id)->delete();
            $staff->tokens()->delete();
            // Soft-terminate: keeps historical FK integrity (orders/work_sessions/opname) while freeing email/phone.
            $staff->update([
                'role' => 'terminated',
                'email' => null,
                'phone' => null,
                'password_hash' => '!',
            ]);
            return $staff->name;
        });
        return response()->json(['success' => true, 'message' => "Akun pegawai {$staffName} berhasil diberhentikan. Semua sesi login telah dicabut dan riwayat kerja tetap tersimpan."]);
    }
}
