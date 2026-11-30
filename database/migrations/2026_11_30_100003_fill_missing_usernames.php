<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Er wordt nu ingelogd met een gebruikersnaam. Bestaande accounts zonder
     * gebruikersnaam krijgen het deel van hun e-mailadres voor de @.
     */
    public function up(): void
    {
        DB::table('users')->whereNull('username')->orderBy('id')->each(function (object $user) {
            $base = Str::of($user->email)->before('@')->lower()->slug('')->limit(25, '')->toString() ?: 'gebruiker';
            $username = $base;
            $i = 1;

            while (DB::table('users')->where('username', $username)->exists()) {
                $username = $base.$i++;
            }

            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        });
    }

    public function down(): void
    {
        //
    }
};
