<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Sanitize contact_numbers and raw phone names in persons table
        DB::table('persons')->orderBy('id')->chunkById(200, function ($persons) {
            foreach ($persons as $person) {
                $numbers = json_decode($person->contact_numbers ?? '[]', true);
                $numbersModified = false;

                if (is_array($numbers)) {
                    foreach ($numbers as $idx => $num) {
                        $val = is_array($num) ? ($num['value'] ?? '') : (string) $num;
                        $clean = ltrim(preg_replace('/\D/', '', $val), '0');

                        // Match 10-digit Indian mobile number with one or more redundant 91 prefixes
                        if (preg_match('/^(?:91)+([6-9]\d{9})$/', $clean, $m)) {
                            $phone10 = $m[1];
                            if (is_array($num)) {
                                $numbers[$idx]['value'] = $phone10;
                            } else {
                                $numbers[$idx] = ['value' => $phone10, 'label' => 'whatsapp'];
                            }
                            $numbersModified = true;
                        }
                    }
                }

                $name = $person->name;
                $nameModified = false;
                $cleanName = ltrim(preg_replace('/\D/', '', (string) $name), '0');
                if (preg_match('/^(?:91)+([6-9]\d{9})$/', $cleanName, $nm) && strlen((string) $name) <= 15) {
                    $name = $nm[1];
                    $nameModified = true;
                }

                if ($numbersModified || $nameModified) {
                    $updates = [];
                    if ($numbersModified) {
                        $updates['contact_numbers'] = json_encode($numbers);
                    }
                    if ($nameModified) {
                        $updates['name'] = $name;
                    }
                    DB::table('persons')->where('id', $person->id)->update($updates);
                }
            }
        });

        // Clean any lead titles that had raw 91 phone numbers
        DB::table('leads')
            ->where('title', 'like', 'WhatsApp Lead - %')
            ->orderBy('id')
            ->chunkById(200, function ($leads) {
                foreach ($leads as $lead) {
                    if (preg_match('/^WhatsApp Lead - (?:91)+([6-9]\d{9})$/', $lead->title, $m)) {
                        DB::table('leads')->where('id', $lead->id)->update([
                            'title' => 'WhatsApp Lead - '.$m[1],
                        ]);
                    }
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // One-way data sanitization migration
    }
};
