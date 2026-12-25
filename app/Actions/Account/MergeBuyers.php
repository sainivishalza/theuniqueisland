<?php

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Merges duplicate buyer accounts into one: favourites, saved searches, enquiries, reviews and chats move to the account that is kept,
 * then the other accounts are deleted. Refuses accounts that are hosts, partners or staff, so only plain buyer accounts are ever merged.
 */
class MergeBuyers
{
    /** @param Collection<int, User> $others the accounts to fold into $keep; returns how many were merged, or a reason when it refuses */
    public function __invoke(User $keep, Collection $others): int|string
    {
        $others = $others->reject(fn (User $u) => $u->is($keep))->values();
        foreach ($others as $user) {
            if ($user->roles()->whereIn('name', ['super_admin', 'admin', 'moderator', 'host', 'partner'])->exists() || DB::table('hosts')->where('user_id', $user->id)->exists()) {
                return $user->email.' is staff, a host or a partner. Only buyer accounts can be merged.';
            }
        }
        DB::transaction(function () use ($keep, $others) {
            foreach ($others as $user) {
                $have = DB::table('favourites')->where('user_id', $keep->id)->pluck('island_id')->all();
                DB::table('favourites')->where('user_id', $user->id)->whereNotIn('island_id', $have)->update(['user_id' => $keep->id]);
                $reviewed = DB::table('reviews')->where('user_id', $keep->id)->pluck('island_id')->all();
                DB::table('reviews')->where('user_id', $user->id)->whereNotIn('island_id', $reviewed)->update(['user_id' => $keep->id]);
                foreach (['saved_searches', 'enquiries', 'agent_chats'] as $table) {
                    DB::table($table)->where('user_id', $user->id)->update(['user_id' => $keep->id]);
                }
                if ($user->price_alerts && ! $keep->price_alerts) {
                    $keep->forceFill(['price_alerts' => true])->save();
                }
                $user->delete();
            }
        });

        return $others->count();
    }
}
