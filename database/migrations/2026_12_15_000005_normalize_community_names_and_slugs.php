<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const VALID_NAME_REGEX = '/^[A-Za-z0-9][A-Za-z0-9_]*$/';

    public function up(): void
    {
        $rows = DB::table('communities')
            ->select(['id', 'name', 'slug'])
            ->orderBy('id')
            ->get();

        if ($rows->isNotEmpty()) {
            $validRows = [];
            $invalidRows = [];

            foreach ($rows as $row) {
                $name = (string) $row->name;
                $len = strlen($name);
                if ($len >= 3 && $len <= 50 && preg_match(self::VALID_NAME_REGEX, $name) === 1) {
                    $validRows[] = $row;
                } else {
                    $invalidRows[] = $row;
                }
            }

            $usedLower = [];
            $updates = [];

            $allocate = function (string $base) use (&$usedLower): string {
                $base = substr($base, 0, 50);
                $candidate = $base;
                $suffix = 2;

                while (isset($usedLower[strtolower($candidate)])) {
                    $suffixStr = (string) $suffix;
                    $candidate = substr($base, 0, 50 - strlen($suffixStr)).$suffixStr;
                    $suffix++;
                }

                $usedLower[strtolower($candidate)] = true;

                return $candidate;
            };

            foreach ($validRows as $row) {
                $final = $allocate((string) $row->name);
                if ($row->name !== $final || $row->slug !== $final) {
                    $updates[] = [
                        'id' => $row->id,
                        'name' => $final,
                        'slug' => $final,
                    ];
                }
            }

            foreach ($invalidRows as $row) {
                $normalized = $this->normalizeName((string) $row->name, (int) $row->id);
                $final = $allocate($normalized);
                if ($row->name !== $final || $row->slug !== $final) {
                    $updates[] = [
                        'id' => $row->id,
                        'name' => $final,
                        'slug' => $final,
                    ];
                }
            }

            if ($updates !== []) {
                DB::transaction(function () use ($updates): void {
                    foreach ($updates as $u) {
                        $temp = '__norm_'.$u['id'];
                        DB::table('communities')
                            ->where('id', $u['id'])
                            ->update([
                                'name' => $temp,
                                'slug' => $temp,
                            ]);
                    }

                    foreach ($updates as $u) {
                        DB::table('communities')
                            ->where('id', $u['id'])
                            ->update([
                                'name' => $u['name'],
                                'slug' => $u['slug'],
                            ]);
                    }
                });
            }
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS communities_name_lower_unique ON communities (LOWER(name))');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS communities_slug_lower_unique ON communities (LOWER(slug))');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS communities_name_lower_unique');
            DB::statement('DROP INDEX IF EXISTS communities_slug_lower_unique');
        }
    }

    private function normalizeName(string $raw, int $id): string
    {
        $parts = preg_split('/[^A-Za-z0-9_]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $joined = implode('', array_map(fn (string $part): string => ucfirst($part), $parts));
        $joined = ltrim($joined, '_');

        if (strlen($joined) < 3) {
            $joined = 'Community'.$id;
        }

        return substr($joined, 0, 50);
    }
};
