<?php

use App\Models\Island;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Listings that name an area but no exact spot get a pin on that area, marked approximate.
 * Coordinates from OpenStreetMap (Nominatim), December 2026. A pin that is already set is never touched.
 */
return new class extends Migration
{
    /** [island id, title as a check that the id is the same listing, latitude, longitude] */
    private const PINS = [
        [23, 'Big Bullard Cay', 23.56541, -75.88045],
        [41, 'North Pimlico', 25.32651, -76.87087],
        [46, 'Sanctuary Cay', 24.6188, -76.81717],
        [62, 'Dorado Caye', 16.59237, -88.36092],
        [73, 'Progresso Lagoon Island', 18.2154, -88.41203],
        [144, 'Pieni Vuohisaari', 62.77788, 24.99852],
        [155, 'Motu Fara', -14.94197, -147.70615],
        [158, 'Motu Orama', -14.94197, -147.70615],
        [192, 'Bate Island', 3.15615, 106.24782],
        [195, 'Mengkian Pendek Island', 3.33611, 106.25909],
        [196, 'Mengkudu Island', 3.33611, 106.25909],
        [197, 'Peninting Island', 3.15615, 106.24782],
        [200, 'Ujung Kulon Island Resort', -6.75145, 105.3178],
        [246, 'Helleland Private Islet', 58.52286, 6.11411],
        [263, 'Isla Delfines', 9.24182, -82.25871],
        [269, 'Om Island', 9.24331, -82.28911],
        [271, 'Private Tiny Island, Tierra Oscura', 9.20129, -82.27502],
        [282, 'Isla Coron', 11.89731, 120.23823],
        [319, 'Angel Island', 46.31, -86.74],
    ];

    public function up(): void
    {
        Schema::table('islands', function (Blueprint $table) {
            $table->boolean('pin_approximate')->default(false);
        });

        self::place(self::PINS);
    }

    /** @param list<array{int, string, float, float}> $pins */
    public static function place(array $pins): void
    {
        foreach ($pins as [$id, $title, $lat, $lng]) {
            $island = Island::find($id);
            if (! $island || $island->getTranslation('title', 'en') !== $title || $island->lat !== null || $island->lng !== null) {
                continue;
            }
            $island->forceFill(['lat' => $lat, 'lng' => $lng, 'pin_approximate' => true])->save();
        }
    }

    public function down(): void
    {
        Island::where('pin_approximate', true)->update(['lat' => null, 'lng' => null]);

        Schema::table('islands', function (Blueprint $table) {
            $table->dropColumn('pin_approximate');
        });
    }
};
