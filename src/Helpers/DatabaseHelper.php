<?php

namespace UksusoFF\WebtreesModules\Faces\Helpers;

use Fisharebest\Database\Query\QueryBuilder;
use Fisharebest\Webtrees\DB;
use stdClass;

class DatabaseHelper
{
    /**
     * @return array<stdClass>
     */
    public function getIndividualsDataByTreeAndPids(string $tree, array $pids): array
    {
        return DB::query()
            ->select('i_id AS xref', 'i_gedcom AS gedcom')
            ->from('individuals')
            ->whereEqual('i_file', $tree)
            ->whereIn('i_id', $pids)
            ->get();
    }

    public function getMediaMap(
        int $tree,
        string $media,
        int $order
    ): ?string {
        $value = $this->mediaMapQuery($tree, $media, $order)
            ->value('f_coordinates');

        return $value === null ? null : (string) $value;
    }

    public function setMediaMap(
        int $tree,
        string $media,
        int $order,
        ?string $filename = null,
        ?string $map = null
    ): ?int {
        $query = $this->mediaMapQuery($tree, $media, $order);

        if ($map === null) {
            return $query->delete();
        }

        // No unique key on (f_m_id, f_m_order, f_m_tree), so no insertOrUpdate().
        if ($query->select('f_id')->exists()) {
            $query->update([
                'f_coordinates' => $map,
                'f_m_filename' => $filename,
            ]);
        } else {
            DB::query()->from('media_faces')->insert([
                'f_m_id' => $media,
                'f_m_order' => $order,
                'f_m_tree' => $tree,
                'f_coordinates' => $map,
                'f_m_filename' => $filename,
            ]);
        }

        return null;
    }

    /**
     * @return array{0: array<stdClass>, 1: int}
     */
    public function getMediaList(
        ?int $tree,
        ?string $media,
        ?string $person,
        ?string $search,
        int $start,
        int $length
    ): array {
        $query = DB::query()->from('media_faces');

        if ($tree !== null) {
            $query = $query->whereEqual('f_m_tree', $tree);
        }

        if ($media !== null) {
            $query = $query->whereEqual('f_m_id', $media);
        }

        if ($person !== null) {
            $query = $query->whereLike('f_coordinates', '%"pid":"' . addcslashes($person, '\\%_') . '"%');
        }

        if ($search !== null) {
            $query = $query->whereLike('f_coordinates', '%' . addcslashes($search, '\\%_') . '%');
        }

        return [
            $this->joinMedia($query)
                ->select('f_coordinates', 'f_m_id', 'f_m_filename', 'f_m_order', 'm_file')
                ->skip($start)
                ->take($length)
                ->get(),
            $query->count(),
        ];
    }

    public function missedNotesRepair(): int
    {
        $count = 0;

        foreach ($this->missedNotesQuery()->select('f_id', 'f_m_filename')->get() as $row) {
            $file = DB::query()
                ->from('media_file')
                ->select('m_id')
                ->whereEqual('multimedia_file_refn', (string) $row->f_m_filename)
                ->first();

            if ($file !== null) {
                DB::query()
                    ->from('media_faces')
                    ->whereEqual('f_id', (int) $row->f_id)
                    ->update(['f_m_id' => $file->m_id]);

                $count++;
            }
        }

        return $count;
    }

    public function missedNotesDestroy(): int
    {
        $ids = array_map(
            static fn (stdClass $row): int => (int) $row->f_id,
            $this->missedNotesQuery()->select('f_id')->get()
        );

        if ($ids === []) {
            return 0;
        }

        return DB::query()
            ->from('media_faces')
            ->whereIn('f_id', $ids)
            ->delete();
    }

    private function mediaMapQuery(int $tree, string $media, int $order): QueryBuilder
    {
        return DB::query()
            ->from('media_faces')
            ->whereEqual('f_m_id', $media)
            ->whereEqual('f_m_order', $order)
            ->whereEqual('f_m_tree', $tree);
    }

    private function missedNotesQuery(): QueryBuilder
    {
        return $this->joinMedia(DB::query()->from('media_faces'))
            ->whereNull('m_id');
    }

    private function joinMedia(QueryBuilder $query): QueryBuilder
    {
        return $query->leftJoin('media', [
            'f_m_id' => 'm_id',
            'f_m_tree' => 'm_file',
        ]);
    }
}
